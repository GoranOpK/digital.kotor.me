<?php

namespace App\Services\CulturalEventDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\User;
use App\Services\CulturalManifestationDomain\ManifestationPeriodConsistency;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final class DraftEventEditPersister
{
    public function __construct(
        private readonly EventCoverBinder $coverBinder,
        private readonly EventWriter $eventWriter,
        private readonly EventLifecycle $eventLifecycle,
        private readonly DraftEventEditFormGuard $formGuard,
        private readonly DraftEventEditFormStash $stash,
        private readonly ManifestationPeriodConsistency $periodConsistency,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{entry: CulturalEventEntry, submitted: bool, published: bool, replayed: bool}
     */
    public function persist(
        CulturalEventEntry $entry,
        User $actor,
        string $scope,
        array $payload,
        ?UploadedFile $file,
        bool $removeCover,
        bool $submit,
        bool $publish,
        bool $publishWithoutFeaturing,
        ?string $token,
    ): array {
        $previousCoverId = $entry->cover_media_id !== null ? (int) $entry->cover_media_id : null;
        $featuredBefore = (bool) $entry->featured;
        $approvalBefore = $entry->hasFeaturingApproval();
        $fromStatus = $entry->status;
        $isResubmit = $entry->first_submitted_at !== null;

        $run = function () use (
            $entry,
            $actor,
            $payload,
            $file,
            $removeCover,
            $submit,
            $publish,
            $publishWithoutFeaturing,
            $featuredBefore,
            $approvalBefore,
        ) {
            $updated = $this->coverBinder->persistDirectEvent(
                $payload,
                $actor,
                $file,
                $removeCover,
                $entry,
                function (array $writePayload) use ($entry, $actor, $submit, $publish, $publishWithoutFeaturing) {
                    return DB::transaction(function () use ($entry, $actor, $writePayload, $submit, $publish, $publishWithoutFeaturing) {
                        if ($publish) {
                            $peek = CulturalEventEntry::query()->whereKey($entry->id)->first();
                            if ($peek?->manifestation_id !== null) {
                                $this->periodConsistency->lockManifestationById((int) $peek->manifestation_id);
                            }
                        }

                        $updated = $this->eventWriter->updateContent($entry, $actor, $writePayload, false, false);

                        if ($submit) {
                            $updated = $this->eventLifecycle->submitForApproval($updated->fresh(), $actor, false);
                        }

                        if ($publish) {
                            $updated = $this->eventLifecycle->publishDirectly(
                                $updated->fresh(),
                                $actor,
                                false,
                                $publishWithoutFeaturing,
                            );
                        }

                        return $updated->fresh();
                    });
                },
            );

            if ($publish && ! $updated->isPublished()) {
                throw new CulturalEventDomainException('Objava događaja nije izvršena.');
            }

            if ($submit && ! $updated->isPendingApproval()) {
                throw new CulturalEventDomainException('Slanje na odobrenje nije izvršeno.');
            }

            return [
                'entry_id' => (int) $updated->id,
                'submitted' => $submit && $updated->isPendingApproval(),
                'published' => $publish && $updated->isPublished(),
                'featured_changed' => $featuredBefore !== (bool) $updated->featured,
                'approval_changed' => $approvalBefore !== $updated->hasFeaturingApproval(),
            ];
        };

        if ($token !== null && $token !== '') {
            $outcome = $this->formGuard->run($token, $actor, $scope, (int) $entry->id, $run);
            $updated = CulturalEventEntry::query()->findOrFail($outcome['entry_id']);
            $replayed = (bool) $outcome['replayed'];
            $submitted = (bool) $outcome['submitted'];
            $published = (bool) $outcome['published'];
            $featuredChanged = (bool) $outcome['featured_changed'];
            $approvalChanged = (bool) ($outcome['approval_changed'] ?? false);
        } else {
            $result = $run();
            $updated = CulturalEventEntry::query()->findOrFail($result['entry_id']);
            $replayed = false;
            $submitted = $submit;
            $published = $publish;
            $featuredChanged = (bool) $result['featured_changed'];
            $approvalChanged = (bool) $result['approval_changed'];
        }

        if (! $replayed) {
            $this->eventWriter->cleanupReplacedCover($previousCoverId, $updated);
            if ($approvalChanged && $updated->hasFeaturingApproval()) {
                $this->eventWriter->emitFeaturedChange(
                    $updated,
                    $actor,
                    true,
                    $updated->updated_at ?? now(),
                );
            } elseif (($featuredChanged || $approvalChanged) && ! $updated->hasFeaturingApproval() && ! $updated->isQueuedForFeaturing()) {
                $this->eventWriter->emitFeaturedChange(
                    $updated,
                    $actor,
                    false,
                    $updated->updated_at ?? now(),
                );
            }
            if ($submitted) {
                $this->eventLifecycle->emitSubmitted($updated, $actor, $isResubmit, $fromStatus, $updated->updated_at ?? now());
            }
            if ($published) {
                $this->eventLifecycle->emitPublished($updated, $actor);
            }
            $this->stash->forget($actor, $entry, $scope);
        }

        return [
            'entry' => $updated,
            'submitted' => $submitted,
            'published' => $published,
            'replayed' => $replayed,
        ];
    }
}
