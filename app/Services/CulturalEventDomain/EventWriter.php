<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalOccurrence;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use Illuminate\Support\Facades\DB;

/**
 * Kreiranje / ažuriranje / trajno brisanje nikad objavljenog Događaja (TS-003 / PATCH-063 §4.12).
 */
final class EventWriter
{
    public function __construct(
        private readonly EventCatalogGuard $catalogGuard,
        private readonly CulturalActivityEmitter $activityEmitter,
        private readonly EventCoverService $coverService,
        private readonly FeaturedLimitGuard $featuredLimitGuard,
        private readonly FeaturedQueueService $featuredQueueService,
    ) {}

    /**
     * @param  array{
     *     naslov?: ?string,
     *     opis?: ?string,
     *     organizer_id?: ?int,
     *     organizer_manual_name?: ?string,
     *     category_id?: ?int,
     *     cover_media_id?: ?int,
     *     featured?: bool,
     *     tag_ids?: list<int>
     * }  $data
     */
    public function createDraft(User $creator, array $data, bool $emitActivity = true): CulturalEventEntry
    {
        $organizerId = $data['organizer_id'] ?? null;
        $organizerManualName = $this->normalizeManualOrganizerName($data['organizer_manual_name'] ?? null);
        $categoryId = $data['category_id'] ?? null;
        $coverMediaId = $data['cover_media_id'] ?? null;
        $tagIds = $data['tag_ids'] ?? [];
        $featured = (bool) ($data['featured'] ?? false);

        $this->assertOrganizerXor($organizerId, $organizerManualName);
        $this->catalogGuard->assertOrganizerAllowedForNewLink($organizerId);
        $this->catalogGuard->assertCategoryAllowedForNewLink($categoryId);
        $this->catalogGuard->assertCoverMediaAllowedForNewLink($coverMediaId);
        $this->catalogGuard->assertTagsAllowedForNewLinks($tagIds);

        $created = DB::transaction(function () use ($creator, $data, $organizerId, $organizerManualName, $categoryId, $coverMediaId, $tagIds, $featured) {
            $entry = CulturalEventEntry::create([
                'naslov' => $data['naslov'] ?? null,
                'opis' => $data['opis'] ?? null,
                'status' => CulturalEventEntry::STATUS_DRAFT,
                'organizer_id' => $organizerId,
                'organizer_manual_name' => $organizerManualName,
                'category_id' => $categoryId,
                'cover_media_id' => $coverMediaId,
                'featured' => $featured,
                'featured_approved_at' => $featured ? now() : null,
                'featured_approved_by' => $featured ? $creator->id : null,
                'created_by' => $creator->id,
                'last_modified_by' => $creator->id,
            ]);

            if ($tagIds !== []) {
                $entry->tags()->sync($tagIds);
            }

            return $entry->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
        });

        if ($emitActivity) {
            $this->emitCreated($created, $creator);
        }

        return $created;
    }

    public function emitCreated(CulturalEventEntry $created, User $creator): void
    {
        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_01,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, (int) $created->id),
            $creator,
            (int) $created->id,
            $created->created_at ?? now(),
            ['entry_id' => (int) $created->id],
            $created->organizer_id !== null ? (int) $created->organizer_id : null,
        );
    }

    /**
     * Ažuriranje sadržaja Događaja (ne status). Otkazan = read-only osim razloga.
     *
     * @param  array{
     *     naslov?: ?string,
     *     opis?: ?string,
     *     organizer_id?: ?int,
     *     organizer_manual_name?: ?string,
     *     category_id?: ?int,
     *     cover_media_id?: ?int,
     *     featured?: bool,
     *     tag_ids?: list<int>|null,
     *     cancellation_reason?: ?string
     * }  $data
     */
    public function updateContent(
        CulturalEventEntry $entry,
        User $actor,
        array $data,
        bool $emitActivity = true,
        bool $cleanupReplacedCover = true,
    ): CulturalEventEntry
    {
        if (array_key_exists('featured', $data)
            && count($data) === 1
            && ($entry->isDraft() || $entry->isPendingApproval() || $entry->isPublished())
        ) {
            return $this->applyFeaturedOnly($entry, $actor, (bool) $data['featured']);
        }

        if ($entry->isPendingApproval()) {
            throw new CulturalEventDomainException(
                'Događaj na odobrenju je zaključan; sadržaj se ne može mijenjati.'
            );
        }

        if ($entry->isRejected()) {
            throw new CulturalEventDomainException(
                'Odbijen Događaj je istorijski zapis i ne može se mijenjati.'
            );
        }

        if ($entry->isCancelled()) {
            if (array_key_exists('cancellation_reason', $data) && count($data) === 1) {
                $previous = $entry->cancellation_reason;
                $entry->cancellation_reason = $data['cancellation_reason'];
                $entry->save();
                $fresh = $entry->fresh();
                if ($fresh !== null && (string) $previous !== (string) $fresh->cancellation_reason) {
                    $this->activityEmitter->emitUser(
                        CulturalActivityCatalog::EV_10,
                        CulturalActivityEventId::repeatable(
                            CulturalActivityCatalog::EV_10,
                            (int) $fresh->id,
                            ['reason_digest' => hash('sha256', (string) $fresh->cancellation_reason)],
                            $entry->updated_at ?? $fresh->updated_at ?? now()
                        ),
                        $actor,
                        (int) $fresh->id,
                        $fresh->updated_at ?? now(),
                        ['entry_id' => (int) $fresh->id],
                        $fresh->organizer_id !== null ? (int) $fresh->organizer_id : null,
                    );
                }

                return $fresh ?? $entry;
            }

            throw new CulturalEventDomainException(
                'Otkazan Događaj je read-only; dozvoljen je samo razlog otkazivanja.'
            );
        }

        if ($entry->status === CulturalEventEntry::STATUS_ARCHIVED) {
            throw new CulturalEventDomainException('Arhiviran Događaj se ne može uređivati.');
        }

        // PATCH-063 §4.13: ordinary content edit samo za published + organizer_id null.
        // Registered Org / Moderator published → i dalje read-only (Prijedlog izmjene).
        if ($entry->isPublished() && $entry->organizer_id !== null) {
            throw new CulturalEventDomainException(
                'Objavljen Događaj je sadržajno read-only; direktna izmjena nije dozvoljena.'
            );
        }

        if (! $entry->isDraft() && ! $entry->isDirectFlowPublishedContentEditable()) {
            throw new CulturalEventDomainException(
                'Sadržaj se može mijenjati samo u pripremi ili na Objavljenom događaju bez registrovanog Organizatora.'
            );
        }

        $organizerChanging = array_key_exists('organizer_id', $data)
            && (int) $data['organizer_id'] !== (int) $entry->organizer_id;
        $categoryChanging = array_key_exists('category_id', $data)
            && (int) $data['category_id'] !== (int) $entry->category_id;
        $coverChanging = array_key_exists('cover_media_id', $data)
            && (int) $data['cover_media_id'] !== (int) $entry->cover_media_id;

        if ($organizerChanging) {
            // PATCH-063: registered Org se ne postavlja kroz content update Objavljenog direct-flow Događaja.
            if ($entry->isPublished() && $entry->organizer_id === null) {
                throw new CulturalEventDomainException(
                    'Registrovani Organizator se ne može postaviti kroz uređivanje sadržaja.'
                );
            }
            $this->catalogGuard->assertOrganizerAllowedForNewLink($data['organizer_id']);
        }
        if ($categoryChanging) {
            $this->catalogGuard->assertCategoryAllowedForNewLink($data['category_id']);
        }
        if ($coverChanging) {
            $this->catalogGuard->assertCoverMediaAllowedForNewLink($data['cover_media_id']);
        }

        if (array_key_exists('tag_ids', $data) && is_array($data['tag_ids'])) {
            $currentIds = $entry->tags()->pluck('cultural_tags.id')->map(fn ($id) => (int) $id)->all();
            $newIds = array_values(array_unique(array_map('intval', $data['tag_ids'])));
            $added = array_values(array_diff($newIds, $currentIds));
            if ($added !== []) {
                $this->catalogGuard->assertTagsAllowedForNewLinks($added);
            }
        }

        $nextOrganizerId = array_key_exists('organizer_id', $data)
            ? $data['organizer_id']
            : $entry->organizer_id;
        $nextManualName = array_key_exists('organizer_manual_name', $data)
            ? $this->normalizeManualOrganizerName($data['organizer_manual_name'])
            : $entry->organizer_manual_name;
        $this->assertOrganizerXor(
            $nextOrganizerId !== null ? (int) $nextOrganizerId : null,
            $nextManualName
        );

        $featured = array_key_exists('featured', $data) ? (bool) $data['featured'] : $entry->featured;
        $enablingFeatured = $featured && ! $entry->featured;

        $wasPublishedDirect = $entry->isPublished() && $entry->organizer_id === null;
        $featuredBefore = (bool) $entry->featured;
        $contentBefore = $this->contentIdentity($entry);
        $previousCoverId = $entry->cover_media_id !== null ? (int) $entry->cover_media_id : null;

        $persistAt = now();
        $write = function () use ($entry, $actor, $data, $featured, $nextManualName, $enablingFeatured, &$persistAt) {
            if ($enablingFeatured) {
                $this->assertEditorMayEnableFeatured($entry);
            }

            return DB::transaction(function () use ($entry, $actor, $data, $featured, $nextManualName, &$persistAt) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isPendingApproval()) {
                throw new CulturalEventDomainException(
                    'Događaj na odobrenju je zaključan; sadržaj se ne može mijenjati.'
                );
            }

            if ($locked->isCancelled() || $locked->isRejected() || $locked->status === CulturalEventEntry::STATUS_ARCHIVED) {
                throw new CulturalEventDomainException(
                    'Sadržaj se ne može mijenjati na otkazanom, odbijenom ili arhiviranom događaju.'
                );
            }

            if ($locked->isPublished() && $locked->organizer_id !== null) {
                throw new CulturalEventDomainException(
                    'Objavljen Događaj je sadržajno read-only; direktna izmjena nije dozvoljena.'
                );
            }

            if (! $locked->isDraft() && ! $locked->isDirectFlowPublishedContentEditable()) {
                throw new CulturalEventDomainException(
                    'Sadržaj se može mijenjati samo u pripremi ili na Objavljenom događaju bez registrovanog Organizatora.'
                );
            }

            foreach (['naslov', 'opis', 'category_id', 'cover_media_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $locked->{$field} = $data[$field];
                }
            }

            if (array_key_exists('organizer_id', $data)
                && (int) $data['organizer_id'] !== (int) $locked->organizer_id
            ) {
                if ($locked->isPublished() && $locked->organizer_id === null) {
                    throw new CulturalEventDomainException(
                        'Registrovani Organizator se ne može postaviti kroz uređivanje sadržaja.'
                    );
                }
                $locked->organizer_id = $data['organizer_id'];
            }

            if (array_key_exists('organizer_manual_name', $data)) {
                $locked->organizer_manual_name = $nextManualName;
            }

            if (array_key_exists('featured', $data)) {
                $locked->featured = $featured;
                if ($featured) {
                    $this->featuredQueueService->stampApprovalLocked($locked, $actor);
                } else {
                    $this->featuredQueueService->clearApprovalLocked($locked);
                }
            }

            $locked->last_modified_by = $actor->id;
            $locked->save();
            $persistAt = $locked->updated_at?->copy() ?? now();

            if (array_key_exists('tag_ids', $data) && is_array($data['tag_ids'])) {
                $locked->tags()->sync(array_values(array_unique(array_map('intval', $data['tag_ids']))));
            }

            return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
            });
        };

        $updated = $enablingFeatured && $entry->isPublished()
            ? $this->featuredLimitGuard->synchronized($write)
            : $write();

        $nextCoverId = $updated->cover_media_id !== null ? (int) $updated->cover_media_id : null;
        if ($cleanupReplacedCover && $previousCoverId !== null && $previousCoverId !== $nextCoverId) {
            $this->coverService->deleteUnreferenced($previousCoverId);
        }

        if ($emitActivity && $wasPublishedDirect) {
            $this->activityEmitter->emitUser(
                CulturalActivityCatalog::EV_20,
                CulturalActivityEventId::repeatable(
                    CulturalActivityCatalog::EV_20,
                    (int) $updated->id,
                    ['from' => $contentBefore, 'to' => $this->contentIdentity($updated)],
                    $persistAt
                ),
                $actor,
                (int) $updated->id,
                $updated->updated_at ?? now(),
                ['entry_id' => (int) $updated->id],
            );
        }

        if ($emitActivity && array_key_exists('featured', $data) && $featuredBefore !== (bool) $updated->featured) {
            $this->emitFeaturedChange($updated, $actor, (bool) $updated->featured, $persistAt);
        }

        return $updated;
    }

    public function cleanupReplacedCover(?int $previousCoverId, CulturalEventEntry $updated): void
    {
        $nextCoverId = $updated->cover_media_id !== null ? (int) $updated->cover_media_id : null;
        if ($previousCoverId !== null && $previousCoverId !== $nextCoverId) {
            $this->coverService->deleteUnreferenced($previousCoverId);
        }
    }

    /**
     * BR-052 / PO-DG-08 / PO-DG-09 — jednokratno naknadno povezivanje Objavljenog Događaja bez Organizatora.
     * Lock order: Event only. Fail-fast van TX; konačne odluke unutar TX nad zaključanim redom.
     * Ne otvara opšti update Objavljenog sadržaja.
     */
    public function linkOrganizer(CulturalEventEntry $entry, User $actor, int $organizerId): CulturalEventEntry
    {
        $this->assertEligibleForOrganizerLink($entry);
        $this->catalogGuard->assertOrganizerAllowedForNewLink($organizerId);

        $linked = DB::transaction(function () use ($entry, $actor, $organizerId) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertEligibleForOrganizerLink($locked);
            $this->catalogGuard->assertOrganizerAllowedForNewLink($organizerId);

            $locked->organizer_id = $organizerId;
            $locked->organizer_manual_name = null;
            $locked->last_modified_by = $actor->id;
            $locked->save();

            return $locked->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::ORG_05,
            CulturalActivityEventId::of(
                CulturalActivityCatalog::ORG_05,
                (int) $linked->id,
                (int) $linked->organizer_id
            ),
            $actor,
            (int) $linked->id,
            $linked->updated_at ?? now(),
            [
                'entry_id' => (int) $linked->id,
                'organizer_id' => (int) $linked->organizer_id,
            ],
            (int) $linked->organizer_id,
        );

        return $linked;
    }

    /**
     * PATCH-063 / BR-290 — trajno brisanje nikad objavljenog Urednik direct-flow Događaja.
     * Gate: draft + organizer_id null. Cover (ako postoji) se čisti nakon uspješnog brisanja Event-a.
     */
    public function destroyNeverPublishedDraft(CulturalEventEntry $entry, User $actor): void
    {
        $entryId = (int) $entry->id;
        $obsoleteMediaIds = [];

        DB::transaction(function () use ($entry, &$obsoleteMediaIds) {
            /** @var CulturalEventEntry $locked */
            $locked = CulturalEventEntry::query()
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertEligibleForNeverPublishedDestroy($locked);

            if ($locked->cover_media_id !== null) {
                $obsoleteMediaIds[] = (int) $locked->cover_media_id;
            }

            $proposalMediaIds = CulturalEventChangeProposal::query()
                ->where('event_entry_id', $locked->id)
                ->whereNotNull('proposed_cover_media_id')
                ->pluck('proposed_cover_media_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $obsoleteMediaIds = array_values(array_unique(array_merge($obsoleteMediaIds, $proposalMediaIds)));

            // TS-003 §4.12: proposals na draftu nijesu očekivani; ako postoje, ukloni prije OCC (restrict FK).
            CulturalEventChangeProposal::query()
                ->where('event_entry_id', $locked->id)
                ->delete();

            CulturalOccurrence::query()
                ->where('event_entry_id', $locked->id)
                ->delete();

            $locked->tags()->detach();
            $locked->delete();
        });

        foreach ($obsoleteMediaIds as $mediaId) {
            $this->coverService->deleteUnreferenced($mediaId);
        }

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::EV_21,
            CulturalActivityEventId::once(CulturalActivityCatalog::EV_21, $entryId),
            $actor,
            $entryId,
            now(),
            ['entry_id' => $entryId],
        );
    }

    /**
     * PATCH-063 — registered organizer XOR manual name; both null allowed.
     */
    private function assertOrganizerXor(?int $organizerId, ?string $manualName): void
    {
        if ($organizerId !== null && $manualName !== null) {
            throw new CulturalEventDomainException(
                'Registrovani Organizator i ručni naziv Organizatora ne mogu biti istovremeno postavljeni.'
            );
        }
    }

    private function normalizeManualOrganizerName(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Trajno brisanje: samo Urednik direct-flow draft (PATCH-063 §4.12).
     */
    private function assertEligibleForNeverPublishedDestroy(CulturalEventEntry $entry): void
    {
        if (! $entry->isDraft()) {
            throw new CulturalEventDomainException(
                'Trajno brisanje dozvoljeno je samo događaju u pripremi.'
            );
        }

        if ($entry->organizer_id !== null) {
            throw new CulturalEventDomainException(
                'Trajno brisanje nije dozvoljeno za događaj sa registrovanim Organizatorom.'
            );
        }
    }

    /**
     * Polazno stanje BR-052: Objavljen + organizer_id null.
     */
    private function assertEligibleForOrganizerLink(CulturalEventEntry $entry): void
    {
        if (! $entry->isPublished()) {
            throw new CulturalEventDomainException(
                'Naknadno povezivanje dozvoljeno je samo Objavljenom Događaju bez Organizatora.'
            );
        }

        if ($entry->organizer_id !== null) {
            throw new CulturalEventDomainException(
                'Događaj je već povezan sa Organizatorom; ponovno povezivanje nije dozvoljeno.'
            );
        }
    }

    /**
     * Uredničko isticanje — nije sadržajna izmjena. Na nacrtu i na odobrenju ne zauzima javni slot.
     */
    private function applyFeaturedOnly(CulturalEventEntry $entry, User $actor, bool $featured): CulturalEventEntry
    {
        $previous = (bool) $entry->featured;
        $hadApproval = $entry->hasFeaturingApproval();
        $persistAt = now();
        $write = function () use ($entry, $actor, $featured, &$persistAt) {
            if ($featured && ! $entry->featured) {
                $this->assertEditorMayEnableFeatured($entry);
            }

            return DB::transaction(function () use ($entry, $actor, $featured, &$persistAt) {
                /** @var CulturalEventEntry $locked */
                $locked = CulturalEventEntry::query()
                    ->whereKey($entry->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->isCancelled()) {
                    throw new CulturalEventDomainException(
                        'Isticanje nije dostupno za otkazan događaj.'
                    );
                }

                $locked->load('occurrences');
                if (app(PendingEventRejectionEligibility::class)->blocksFeaturingDecisions($locked)) {
                    throw new CulturalEventDomainException(
                        'Isticanje nije dostupno za događaj podoban za odbijanje ili već odbijen.'
                    );
                }

                if ($featured && ! $locked->featured) {
                    $this->assertEditorMayEnableFeatured($locked);
                }

                $updated = $this->featuredQueueService->applyEditorFeaturingDecisionLocked($locked, $actor, $featured);
                $persistAt = $updated->updated_at?->copy() ?? now();

                return $updated->fresh(['organizer', 'category', 'coverMedia', 'tags', 'occurrences', 'featuredQueueEntry']);
            });
        };

        $updated = $this->featuredLimitGuard->synchronized($write);

        if (! $hadApproval && $updated->hasFeaturingApproval()) {
            $this->emitFeaturedChange($updated, $actor, true, $persistAt);
        } elseif ($previous && ! $updated->featured && ! $updated->isQueuedForFeaturing()) {
            $this->emitFeaturedChange($updated, $actor, false, $persistAt);
        } elseif ($hadApproval && ! $updated->hasFeaturingApproval() && ! $previous) {
            $this->emitFeaturedChange($updated, $actor, false, $persistAt);
        }

        return $updated;
    }

    public function emitFeaturedChange(
        CulturalEventEntry $entry,
        User $actor,
        bool $featured,
        \Carbon\CarbonInterface $persistAt,
    ): void {
        $catalogId = $featured ? CulturalActivityCatalog::EV_07 : CulturalActivityCatalog::EV_08;
        $this->activityEmitter->emitUser(
            $catalogId,
            CulturalActivityEventId::repeatable(
                $catalogId,
                (int) $entry->id,
                ['featured' => $featured ? 1 : 0],
                $persistAt
            ),
            $actor,
            (int) $entry->id,
            $persistAt,
            ['entry_id' => (int) $entry->id],
            $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
        );
    }

    /**
     * @return array<string, scalar|null|list<int>>
     */
    private function contentIdentity(CulturalEventEntry $entry): array
    {
        $tagIds = $entry->relationLoaded('tags')
            ? $entry->tags->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all()
            : $entry->tags()->pluck('cultural_tags.id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        return [
            'naslov' => (string) $entry->naslov,
            'opis' => (string) ($entry->opis ?? ''),
            'category_id' => $entry->category_id !== null ? (int) $entry->category_id : null,
            'cover_media_id' => $entry->cover_media_id !== null ? (int) $entry->cover_media_id : null,
            'featured' => (bool) $entry->featured ? 1 : 0,
            'organizer_id' => $entry->organizer_id !== null ? (int) $entry->organizer_id : null,
            'tag_ids' => $tagIds,
        ];
    }

    /**
     * CR-008: Urednik može označiti nacrt i događaj na odobrenju.
     * Javni slot i aktuelnost važe tek za objavljeni događaj.
     */
    public function assertEditorMayEnableFeatured(CulturalEventEntry $entry): void
    {
        if ($entry->isCancelled() || $entry->isRejected() || $entry->status === CulturalEventEntry::STATUS_ARCHIVED) {
            throw new CulturalEventDomainException(
                'Isticanje nije dostupno za otkazan, odbijen ili arhiviran događaj.'
            );
        }

        if ($entry->isPendingApproval()
            && app(PendingEventRejectionEligibility::class)->blocksFeaturingDecisions($entry)
        ) {
            throw new CulturalEventDomainException(
                'Isticanje nije dostupno za događaj podoban za odbijanje.'
            );
        }

        if ($entry->isDraft() || $entry->isPendingApproval()) {
            return;
        }

        if (! $entry->isPublished()) {
            throw new CulturalEventDomainException(
                'Istaknut može biti samo javno objavljen Događaj.'
            );
        }

        if (! $entry->isPubliclyFeatureEligible()) {
            throw new CulturalEventDomainException(
                'Istaknut može biti samo objavljen događaj sa neisteklim planiranim održavanjem.'
            );
        }
    }
}
