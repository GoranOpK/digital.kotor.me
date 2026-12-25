<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use Illuminate\Support\Facades\DB;

/**
 * CR-008 — moderatorski predlog isticanja i urednička odluka.
 * featured ostaje jedini izvor stvarnog isticanja.
 */
final class FeaturedProposalService
{
    public function __construct(
        private readonly CulturalActivityEmitter $activityEmitter,
        private readonly FeaturedLimitGuard $limitGuard,
        private readonly EventWriter $eventWriter,
    ) {}

    public function propose(CulturalEventEntry $entry, User $moderator, bool $desiredFeatured, bool $emitActivity = true): CulturalEventEntry
    {
        $updated = DB::transaction(function () use ($entry, $moderator, $desiredFeatured) {
            $locked = $this->lockDraft($entry);
            $this->assertModeratorMayPropose($locked, $desiredFeatured);

            if ($locked->featuredProposalIsPending()) {
                throw new CulturalEventDomainException(
                    'Predlog isticanja već čeka odluku Urednika.'
                );
            }

            $locked->featured_proposal_status = CulturalEventEntry::FEATURED_PROPOSAL_PENDING;
            $locked->featured_proposal_desired = $desiredFeatured;
            $locked->featured_proposed_by = $moderator->id;
            $locked->featured_proposed_at = now();
            $locked->featured_decision_by = null;
            $locked->featured_decision_at = null;
            $locked->last_modified_by = $moderator->id;
            $locked->save();

            return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
        });

        if ($emitActivity) {
            $this->emitProposed($updated, $moderator, $desiredFeatured);
        }

        return $updated;
    }

    public function emitProposed(CulturalEventEntry $updated, User $moderator, bool $desiredFeatured): void
    {
        $this->emit(
            CulturalActivityCatalog::EV_22,
            $updated,
            $moderator,
            [
                'entry_id' => (int) $updated->id,
                'desired' => $desiredFeatured ? 1 : 0,
            ]
        );
    }

    public function withdraw(CulturalEventEntry $entry, User $moderator): CulturalEventEntry
    {
        $updated = DB::transaction(function () use ($entry, $moderator) {
            $locked = $this->lockDraft($entry);

            if (! $locked->featuredProposalIsPending()) {
                throw new CulturalEventDomainException(
                    'Povući se može samo predlog koji čeka odluku.'
                );
            }

            $locked->featured_proposal_status = null;
            $locked->featured_proposal_desired = null;
            $locked->featured_proposed_by = null;
            $locked->featured_proposed_at = null;
            $locked->featured_decision_by = null;
            $locked->featured_decision_at = null;
            $locked->last_modified_by = $moderator->id;
            $locked->save();

            return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
        });

        $this->emit(
            CulturalActivityCatalog::EV_23,
            $updated,
            $moderator,
            ['entry_id' => (int) $updated->id]
        );

        return $updated;
    }

    public function accept(CulturalEventEntry $entry, User $editor): CulturalEventEntry
    {
        $desired = null;
        $featuredChanged = false;
        $persistAt = now();

        $updated = $this->limitGuard->synchronized(function () use ($entry, $editor, &$desired, &$featuredChanged, &$persistAt) {
            return DB::transaction(function () use ($entry, $editor, &$desired, &$featuredChanged, &$persistAt) {
                /** @var CulturalEventEntry $locked */
                $locked = CulturalEventEntry::query()
                    ->whereKey($entry->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $locked->featuredProposalIsPending()) {
                    throw new CulturalEventDomainException(
                        'Nema predloga isticanja koji čeka odluku.'
                    );
                }

                $this->assertFeaturedProposalDecisionAllowed($locked);

                $desired = (bool) $locked->featured_proposal_desired;
                $before = (bool) $locked->featured;

                if ($desired && ! $before) {
                    $this->eventWriter->assertEditorMayEnableFeatured($locked);
                }

                $locked->featured = $desired;
                $locked->featured_proposal_status = CulturalEventEntry::FEATURED_PROPOSAL_ACCEPTED;
                $locked->featured_decision_by = $editor->id;
                $locked->featured_decision_at = now();
                $locked->last_modified_by = $editor->id;
                $locked->save();
                $persistAt = $locked->updated_at?->copy() ?? now();
                $featuredChanged = $before !== $desired;

                return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
            });
        });

        $this->emit(
            CulturalActivityCatalog::EV_24,
            $updated,
            $editor,
            [
                'entry_id' => (int) $updated->id,
                'desired' => $desired ? 1 : 0,
            ]
        );

        if ($featuredChanged) {
            $this->eventWriter->emitFeaturedChange($updated, $editor, (bool) $updated->featured, $persistAt);
        }

        return $updated;
    }

    public function reject(CulturalEventEntry $entry, User $editor): CulturalEventEntry
    {
        $updated = DB::transaction(function () use ($entry, $editor) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->featuredProposalIsPending()) {
                throw new CulturalEventDomainException(
                    'Nema predloga isticanja koji čeka odluku.'
                );
            }

            $this->assertFeaturedProposalDecisionAllowed($locked);

            $locked->featured_proposal_status = CulturalEventEntry::FEATURED_PROPOSAL_REJECTED;
            $locked->featured_decision_by = $editor->id;
            $locked->featured_decision_at = now();
            $locked->last_modified_by = $editor->id;
            $locked->save();

            return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
        });

        $this->emit(
            CulturalActivityCatalog::EV_25,
            $updated,
            $editor,
            [
                'entry_id' => (int) $updated->id,
                'desired' => $updated->featured_proposal_desired ? 1 : 0,
            ]
        );

        return $updated;
    }

    /**
     * CR-008-NALAZ-OTKAZAN: otkazan događaj je istorijski zapis.
     * Provjera ide nad zaključanim redom unutar transakcije.
     */
    private function assertFeaturedProposalDecisionAllowed(CulturalEventEntry $locked): void
    {
        if ($locked->isCancelled()) {
            throw new CulturalEventDomainException(
                'Odluka o predlogu isticanja nije dostupna za otkazan događaj.'
            );
        }

        $locked->load('occurrences');
        if (app(PendingEventRejectionEligibility::class)->blocksFeaturingDecisions($locked)) {
            throw new CulturalEventDomainException(
                'Odluka o predlogu isticanja nije dostupna za događaj podoban za odbijanje ili već odbijen.'
            );
        }
    }

    private function lockDraft(CulturalEventEntry $entry): CulturalEventEntry
    {
        /** @var CulturalEventEntry $locked */
        $locked = CulturalEventEntry::query()
            ->whereKey($entry->id)
            ->lockForUpdate()
            ->firstOrFail();

        if (! $locked->isDraft()) {
            throw new CulturalEventDomainException(
                'Predlog isticanja može se mijenjati samo na nacrtu ili događaju vraćenom na doradu.'
            );
        }

        return $locked;
    }

    private function assertModeratorMayPropose(CulturalEventEntry $entry, bool $desiredFeatured): void
    {
        if ($desiredFeatured && (bool) $entry->featured) {
            throw new CulturalEventDomainException(
                'Događaj je već istaknut. Predložite uklanjanje isticanja.'
            );
        }

        if (! $desiredFeatured && ! (bool) $entry->featured) {
            throw new CulturalEventDomainException(
                'Događaj nije istaknut. Predložite isticanje.'
            );
        }
    }

    /**
     * @param  array<string, scalar|null>  $context
     */
    private function emit(string $catalogId, CulturalEventEntry $entry, User $actor, array $context): void
    {
        $this->activityEmitter->emitUser(
            $catalogId,
            CulturalActivityEventId::repeatable(
                $catalogId,
                (int) $entry->id,
                $context,
                $entry->updated_at ?? now()
            ),
            $actor,
            (int) $entry->id,
            $entry->updated_at ?? now(),
            $context,
            $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
        );
    }
}
