<?php

namespace App\Services\CulturalManifestationDomain;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEmitter;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalEventDomain\EventCoverService;
use Illuminate\Support\Facades\DB;

final class ManifestationWriter
{
    /**
     * PO-6B-07 — statusi Događaja dozvoljeni za NEW LINK / move u MF.
     * Event „vraćen na doradu“ je u kanonskom modelu draft (nema zasebnog returned statusa).
     *
     * @var list<string>
     */
    public const NEW_LINK_ELIGIBLE_EVENT_STATUSES = [
        CulturalEventEntry::STATUS_DRAFT,
        CulturalEventEntry::STATUS_PENDING_APPROVAL,
        CulturalEventEntry::STATUS_PUBLISHED,
    ];

    /**
     * KK-SEC-002 — statusi Manifestacije iz koje Moderator smije premjestiti Događaj.
     *
     * @var list<string>
     */
    public const MODERATOR_MOVE_SOURCE_STATUSES = [
        CulturalManifestation::STATUS_DRAFT,
        CulturalManifestation::STATUS_RETURNED_FOR_REVISION,
        CulturalManifestation::STATUS_PUBLISHED,
    ];

    public function __construct(
        private readonly ManifestationCatalogGuard $catalogGuard,
        private readonly CulturalActivityEmitter $activityEmitter,
        private readonly EventCoverService $coverService,
        private readonly ManifestationPeriodConsistency $periodConsistency,
    ) {}

    /**
     * @param  array{
     *     naziv: string,
     *     opis?: ?string,
     *     organizer_id?: ?int,
     *     cover_media_id?: ?int,
     *     web_stranica?: ?string,
     *     event_entry_ids?: list<int>
     * }  $data
     */
    public function createDraft(User $creator, array $data): CulturalManifestation
    {
        return $this->createDraftInternal($creator, $data, null);
    }

    /**
     * KK-SEC-002 — kreiranje nacrta u ime aktivnog Organizatora Moderatora.
     *
     * @param  array<string, mixed>  $data
     */
    public function createDraftAsModerator(User $creator, array $data, int $organizerId): CulturalManifestation
    {
        $scope = new ModeratorManifestationLinkScope($creator, $organizerId);
        $scope->assertOrganizer($data['organizer_id'] ?? null);
        $scope->assertGrant();
        $scope->assertCoversEventIds($data['event_entry_ids'] ?? []);

        return $this->createDraftInternal($creator, $data, $scope);
    }

    private function createDraftInternal(User $creator, array $data, ?ModeratorManifestationLinkScope $scope): CulturalManifestation
    {
        $naziv = trim((string) ($data['naziv'] ?? ''));
        if ($naziv === '') {
            throw new CulturalEventDomainException('Naziv Manifestacije je obavezan.');
        }

        $organizerId = $data['organizer_id'] ?? null;
        $coverMediaId = $data['cover_media_id'] ?? null;
        $eventIds = array_values(array_unique(array_map('intval', $data['event_entry_ids'] ?? [])));
        $pair = $this->periodConsistency->pairFromPayload($data) ?? [
            'period_start' => null,
            'period_end' => null,
        ];

        $this->catalogGuard->assertOrganizerAllowedForNewLink($organizerId);
        $this->catalogGuard->assertCoverMediaAllowedForNewLink($coverMediaId);

        $created = DB::transaction(function () use ($creator, $data, $naziv, $organizerId, $coverMediaId, $eventIds, $pair, $scope) {
            if ($scope !== null) {
                $this->lockScopedEvents($scope, $eventIds);
                $scope->lockGrant();
            }

            $manifestation = CulturalManifestation::create([
                'naziv' => $naziv,
                'opis' => $this->normalizeNullableText($data['opis'] ?? null),
                'status' => CulturalManifestation::STATUS_DRAFT,
                'organizer_id' => $organizerId,
                'cover_media_id' => $coverMediaId,
                'web_stranica' => $this->normalizeNullableText($data['web_stranica'] ?? null),
                'period_start' => $pair['period_start'],
                'period_end' => $pair['period_end'],
                'created_by' => $creator->id,
                'last_modified_by' => $creator->id,
            ]);

            if ($eventIds !== []) {
                $this->linkEventsInternal($manifestation, $eventIds, $creator->id);
            }

            return $manifestation->fresh(['events', 'organizer', 'coverMedia']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::MF_01,
            CulturalActivityEventId::once(CulturalActivityCatalog::MF_01, (int) $created->id),
            $creator,
            (int) $created->id,
            $created->created_at ?? now(),
            ['manifestation_id' => (int) $created->id],
            $created->organizer_id !== null ? (int) $created->organizer_id : null,
        );

        return $created;
    }

    /**
     * @param  array{
     *     naziv?: ?string,
     *     opis?: ?string,
     *     organizer_id?: ?int,
     *     cover_media_id?: ?int,
     *     web_stranica?: ?string
     * }  $data
     */
    public function updateContent(CulturalManifestation $manifestation, User $actor, array $data): CulturalManifestation
    {
        return $this->updateContentInternal($manifestation, $actor, $data, null);
    }

    /**
     * KK-SEC-002 — moderatorska izmjena sadržaja sa zaštitom perioda.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateContentAsModerator(
        CulturalManifestation $manifestation,
        User $actor,
        array $data,
        int $organizerId,
    ): CulturalManifestation {
        return $this->updateContentInternal(
            $manifestation,
            $actor,
            $data,
            new ModeratorManifestationPeriodGuard($organizerId)
        );
    }

    private function updateContentInternal(
        CulturalManifestation $manifestation,
        User $actor,
        array $data,
        ?ModeratorManifestationPeriodGuard $periodGuard,
    ): CulturalManifestation {
        $this->assertCanMutateContent($manifestation);

        $organizerChanging = array_key_exists('organizer_id', $data)
            && (int) ($data['organizer_id'] ?? 0) !== (int) ($manifestation->organizer_id ?? 0);
        $coverChanging = array_key_exists('cover_media_id', $data)
            && (int) ($data['cover_media_id'] ?? 0) !== (int) ($manifestation->cover_media_id ?? 0);

        $organizerId = array_key_exists('organizer_id', $data) ? $data['organizer_id'] : $manifestation->organizer_id;
        $coverMediaId = array_key_exists('cover_media_id', $data) ? $data['cover_media_id'] : $manifestation->cover_media_id;

        if ($organizerChanging) {
            $this->catalogGuard->assertOrganizerAllowedForNewLink($organizerId);
        }
        if ($coverChanging) {
            $this->catalogGuard->assertCoverMediaAllowedForNewLink($coverMediaId);
        }

        $webBefore = (string) ($manifestation->web_stranica ?? '');
        $organizerBefore = $manifestation->organizer_id !== null ? (int) $manifestation->organizer_id : null;
        $coverBefore = $manifestation->cover_media_id !== null ? (int) $manifestation->cover_media_id : null;
        $pair = $this->periodConsistency->pairFromPayload($data);

        $actionAt = now();
        $updated = DB::transaction(function () use ($manifestation, $actor, $data, $organizerId, $coverMediaId, $pair, $periodGuard) {
            /** @var CulturalManifestation $locked */
            $locked = CulturalManifestation::query()
                ->whereKey($manifestation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertCanMutateContent($locked);

            if ($pair !== null) {
                $periodGuard?->assertChangeAllowed($locked, $pair);
                $this->periodConsistency->lockLinkedGraph((int) $locked->id);
                $locked->period_start = $pair['period_start'];
                $locked->period_end = $pair['period_end'];
                if ($locked->isPublished()) {
                    $this->periodConsistency->assertPublishable($locked);
                }
            }

            if (array_key_exists('naziv', $data)) {
                $naziv = trim((string) $data['naziv']);
                if ($naziv === '') {
                    throw new CulturalEventDomainException('Naziv Manifestacije je obavezan.');
                }
                $locked->naziv = $naziv;
            }

            if (array_key_exists('opis', $data)) {
                $locked->opis = $this->normalizeNullableText($data['opis']);
            }

            if (array_key_exists('web_stranica', $data)) {
                $locked->web_stranica = $this->normalizeNullableText($data['web_stranica']);
            }

            if (array_key_exists('organizer_id', $data)) {
                $locked->organizer_id = $organizerId;
            }

            if (array_key_exists('cover_media_id', $data)) {
                $locked->cover_media_id = $coverMediaId;
            }

            $locked->last_modified_by = $actor->id;
            $locked->save();

            return $locked->fresh(['events', 'organizer', 'coverMedia']);
        });

        if ($organizerChanging) {
            $this->activityEmitter->emitUser(
                CulturalActivityCatalog::MF_10,
                CulturalActivityEventId::repeatable(
                    CulturalActivityCatalog::MF_10,
                    (int) $updated->id,
                    [
                        'from' => $organizerBefore,
                        'to' => $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
                    ],
                    $actionAt
                ),
                $actor,
                (int) $updated->id,
                $actionAt,
                [
                    'manifestation_id' => (int) $updated->id,
                    'organizer_id' => $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
                ],
                $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
            );
        }
        if ($coverChanging) {
            $this->activityEmitter->emitUser(
                CulturalActivityCatalog::MF_11,
                CulturalActivityEventId::repeatable(
                    CulturalActivityCatalog::MF_11,
                    (int) $updated->id,
                    [
                        'from' => $coverBefore,
                        'to' => $updated->cover_media_id !== null ? (int) $updated->cover_media_id : null,
                    ],
                    $actionAt
                ),
                $actor,
                (int) $updated->id,
                $actionAt,
                ['manifestation_id' => (int) $updated->id],
                $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
            );
        }
        if (array_key_exists('web_stranica', $data)
            && $webBefore !== (string) ($updated->web_stranica ?? '')
        ) {
            $this->activityEmitter->emitUser(
                CulturalActivityCatalog::MF_12,
                CulturalActivityEventId::repeatable(
                    CulturalActivityCatalog::MF_12,
                    (int) $updated->id,
                    [
                        'from' => $webBefore,
                        'to' => (string) ($updated->web_stranica ?? ''),
                    ],
                    $actionAt
                ),
                $actor,
                (int) $updated->id,
                $actionAt,
                ['manifestation_id' => (int) $updated->id],
                $updated->organizer_id !== null ? (int) $updated->organizer_id : null,
            );
        }

        $nextCoverId = $updated->cover_media_id !== null ? (int) $updated->cover_media_id : null;
        if ($coverBefore !== null && $coverBefore !== $nextCoverId) {
            $this->coverService->deleteUnreferenced($coverBefore);
        }

        return $updated;
    }

    public function linkEvent(CulturalManifestation $manifestation, int $eventEntryId, User $actor): CulturalManifestation
    {
        return $this->linkEventInternal($manifestation, $eventEntryId, $actor, null);
    }

    public function linkEventAsModerator(
        CulturalManifestation $manifestation,
        int $eventEntryId,
        User $actor,
        int $organizerId,
    ): CulturalManifestation {
        return $this->linkEventInternal(
            $manifestation,
            $eventEntryId,
            $actor,
            new ModeratorManifestationLinkScope($actor, $organizerId)
        );
    }

    private function linkEventInternal(
        CulturalManifestation $manifestation,
        int $eventEntryId,
        User $actor,
        ?ModeratorManifestationLinkScope $scope,
    ): CulturalManifestation {
        $actionAt = now();
        $linked = DB::transaction(function () use ($manifestation, $eventEntryId, $actor, $scope) {
            /** @var CulturalManifestation $locked */
            $locked = CulturalManifestation::query()
                ->whereKey($manifestation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($scope !== null) {
                $this->authorizeLocked($scope, $locked, $eventEntryId);
            }

            $this->assertCanMutateLinks($locked);
            $this->linkEventsInternal($locked, [$eventEntryId], $actor->id);
            $locked->last_modified_by = $actor->id;
            $locked->save();

            return $locked->fresh(['events', 'events.organizer']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::MF_07,
            CulturalActivityEventId::repeatable(
                CulturalActivityCatalog::MF_07,
                (int) $linked->id,
                ['entry_id' => $eventEntryId],
                $actionAt
            ),
            $actor,
            (int) $linked->id,
            $actionAt,
            [
                'manifestation_id' => (int) $linked->id,
                'entry_id' => $eventEntryId,
            ],
            $linked->organizer_id !== null ? (int) $linked->organizer_id : null,
        );

        return $linked;
    }

    public function unlinkEvent(CulturalManifestation $manifestation, int $eventEntryId, User $actor): CulturalManifestation
    {
        return $this->unlinkEventInternal($manifestation, $eventEntryId, $actor, null);
    }

    /**
     * CR-021 — Urednik izdvaja neobjavljeni događaj iz arhivirane manifestacije.
     * Javni program se ne mijenja. Veza se ne prekida automatski.
     */
    public function detachUnpublishedFromArchived(
        CulturalManifestation $manifestation,
        int $eventEntryId,
        User $actor,
    ): CulturalManifestation {
        if (! \App\Support\CulturalPortalAccess::isKkEditor($actor)) {
            throw new CulturalEventDomainException('Samo Urednik može izdvojiti događaj iz arhivirane manifestacije.');
        }

        $actionAt = now();
        $detached = DB::transaction(function () use ($manifestation, $eventEntryId, $actor) {
            /** @var CulturalManifestation $locked */
            $locked = CulturalManifestation::query()
                ->whereKey($manifestation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isArchived()) {
                throw new CulturalEventDomainException(
                    'Izdvajanje je dozvoljeno samo iz arhivirane manifestacije.'
                );
            }

            $this->periodConsistency->lockLinkedGraph((int) $locked->id);

            /** @var CulturalEventEntry $entry */
            $entry = CulturalEventEntry::query()
                ->whereKey($eventEntryId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $entry->manifestation_id !== (int) $locked->id) {
                throw new CulturalEventDomainException('Događaj nije povezan sa traženom Manifestacijom.');
            }

            if (! in_array($entry->status, [
                CulturalEventEntry::STATUS_DRAFT,
                CulturalEventEntry::STATUS_PENDING_APPROVAL,
            ], true)) {
                throw new CulturalEventDomainException(
                    'Iz arhivirane manifestacije može se izdvojiti samo nacrt ili događaj na odobrenju.'
                );
            }

            $entry->manifestation_id = null;
            $entry->last_modified_by = $actor->id;
            $entry->save();

            $locked->last_modified_by = $actor->id;
            $locked->save();

            return $locked->fresh(['events', 'events.organizer']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::MF_08,
            CulturalActivityEventId::repeatable(
                CulturalActivityCatalog::MF_08,
                (int) $detached->id,
                ['entry_id' => $eventEntryId],
                $actionAt
            ),
            $actor,
            (int) $detached->id,
            $actionAt,
            [
                'manifestation_id' => (int) $detached->id,
                'entry_id' => $eventEntryId,
            ],
            $detached->organizer_id !== null ? (int) $detached->organizer_id : null,
        );

        return $detached;
    }

    public function unlinkEventAsModerator(
        CulturalManifestation $manifestation,
        int $eventEntryId,
        User $actor,
        int $organizerId,
    ): CulturalManifestation {
        return $this->unlinkEventInternal(
            $manifestation,
            $eventEntryId,
            $actor,
            new ModeratorManifestationLinkScope($actor, $organizerId)
        );
    }

    private function unlinkEventInternal(
        CulturalManifestation $manifestation,
        int $eventEntryId,
        User $actor,
        ?ModeratorManifestationLinkScope $scope,
    ): CulturalManifestation {
        $actionAt = now();
        $unlinked = DB::transaction(function () use ($manifestation, $eventEntryId, $actor, $scope) {
            /** @var CulturalManifestation $locked */
            $locked = CulturalManifestation::query()
                ->whereKey($manifestation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($scope !== null) {
                $this->authorizeLocked($scope, $locked, $eventEntryId);
            }

            $this->assertCanMutateLinks($locked);

            /** @var CulturalEventEntry $entry */
            $entry = CulturalEventEntry::query()
                ->whereKey($eventEntryId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $entry->manifestation_id !== (int) $locked->id) {
                throw new CulturalEventDomainException('Događaj nije povezan sa traženom Manifestacijom.');
            }

            if ($entry->isRejected()) {
                throw new CulturalEventDomainException(
                    'Odbijen Događaj zadržava istorijsku vezu sa Manifestacijom.'
                );
            }

            $this->assertUnlinkKeepsPublishedInvariant($locked, $entry);

            $entry->manifestation_id = null;
            $entry->save();

            $locked->last_modified_by = $actor->id;
            $locked->save();

            return $locked->fresh(['events', 'events.organizer']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::MF_08,
            CulturalActivityEventId::repeatable(
                CulturalActivityCatalog::MF_08,
                (int) $unlinked->id,
                ['entry_id' => $eventEntryId],
                $actionAt
            ),
            $actor,
            (int) $unlinked->id,
            $actionAt,
            [
                'manifestation_id' => (int) $unlinked->id,
                'entry_id' => $eventEntryId,
            ],
            $unlinked->organizer_id !== null ? (int) $unlinked->organizer_id : null,
        );

        return $unlinked;
    }

    /**
     * BR-201 — atomsko premještanje Događaja iz MF A u MF B.
     */
    public function moveEvent(
        CulturalManifestation $targetManifestation,
        int $eventEntryId,
        User $actor,
    ): CulturalManifestation {
        return $this->moveEventInternal($targetManifestation, $eventEntryId, $actor, null);
    }

    public function moveEventAsModerator(
        CulturalManifestation $targetManifestation,
        int $eventEntryId,
        User $actor,
        int $organizerId,
    ): CulturalManifestation {
        return $this->moveEventInternal(
            $targetManifestation,
            $eventEntryId,
            $actor,
            new ModeratorManifestationLinkScope($actor, $organizerId)
        );
    }

    private function moveEventInternal(
        CulturalManifestation $targetManifestation,
        int $eventEntryId,
        User $actor,
        ?ModeratorManifestationLinkScope $scope,
    ): CulturalManifestation {
        $fromId = 0;
        $actionAt = now();
        $peek = CulturalEventEntry::query()->whereKey($eventEntryId)->first();
        $scope?->assertCovers($peek);
        $sourceId = $peek?->manifestation_id !== null ? (int) $peek->manifestation_id : null;
        $moved = DB::transaction(function () use ($targetManifestation, $eventEntryId, $actor, &$fromId, $sourceId, $scope) {
            $this->periodConsistency->lockManifestationsByIds([
                (int) $targetManifestation->id,
                $sourceId,
            ]);

            /** @var CulturalManifestation $target */
            $target = CulturalManifestation::query()
                ->whereKey($targetManifestation->id)
                ->firstOrFail();

            if ($scope !== null) {
                $scopedEntry = $this->authorizeLocked($scope, $target, $eventEntryId);
                if ($scopedEntry->manifestation_id !== null) {
                    // Ako se izvor promijenio poslije čitanja, ne uzima se nova brava mimo redosljeda.
                    $sourceQuery = CulturalManifestation::query()->whereKey($scopedEntry->manifestation_id);
                    if ((int) $scopedEntry->manifestation_id === $sourceId) {
                        $sourceQuery->lockForUpdate();
                    }
                    $scope->assertCovers($sourceQuery->first());
                }
            }

            $this->assertCanMutateLinks($target);

            /** @var CulturalEventEntry $entry */
            $entry = CulturalEventEntry::query()
                ->whereKey($eventEntryId)
                ->lockForUpdate()
                ->firstOrFail();

            $actualSource = $entry->manifestation_id !== null ? (int) $entry->manifestation_id : null;
            if ($actualSource !== $sourceId) {
                throw new CulturalEventDomainException(ManifestationPeriodConsistency::MEMBERSHIP_CHANGED);
            }

            $this->assertEventEligibleForNewLink($entry);

            if ($entry->manifestation_id === null) {
                throw new CulturalEventDomainException(
                    'Događaj nije povezan sa Manifestacijom; koristite povezivanje umjesto premještanja.'
                );
            }

            if ((int) $entry->manifestation_id === (int) $target->id) {
                throw new CulturalEventDomainException('Događaj je već povezan sa ovom Manifestacijom.');
            }

            $fromId = (int) $entry->manifestation_id;

            /** @var CulturalManifestation $source */
            $source = CulturalManifestation::query()
                ->whereKey($entry->manifestation_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($scope !== null) {
                $this->assertCanMutateLinks($source);
            }

            $this->periodConsistency->lockOccurrencesOfEvents([(int) $entry->id]);
            $this->periodConsistency->assertEventFits($target, $entry);
            $this->assertUnlinkKeepsPublishedInvariant($source, $entry);

            $entry->manifestation_id = $target->id;
            $entry->last_modified_by = $actor->id;
            $entry->save();

            $source->last_modified_by = $actor->id;
            $source->save();

            $target->last_modified_by = $actor->id;
            $target->save();

            return $target->fresh(['events', 'events.organizer']);
        });

        $this->activityEmitter->emitUser(
            CulturalActivityCatalog::MF_09,
            CulturalActivityEventId::repeatable(
                CulturalActivityCatalog::MF_09,
                (int) $moved->id,
                [
                    'from' => $fromId,
                    'to' => (int) $moved->id,
                    'entry_id' => $eventEntryId,
                ],
                $actionAt
            ),
            $actor,
            (int) $moved->id,
            $actionAt,
            [
                'from_id' => $fromId,
                'to_id' => (int) $moved->id,
                'entry_id' => $eventEntryId,
            ],
            $moved->organizer_id !== null ? (int) $moved->organizer_id : null,
        );

        return $moved;
    }

    public static function isEventEligibleForNewLink(CulturalEventEntry $entry): bool
    {
        return in_array($entry->status, self::NEW_LINK_ELIGIBLE_EVENT_STATUSES, true);
    }

    public function assertEventEligibleForNewLink(CulturalEventEntry $entry): void
    {
        if (! self::isEventEligibleForNewLink($entry)) {
            throw new CulturalEventDomainException(
                'Događaj u statusu '.$entry->statusLabel().' ne može biti novo povezan ili premješten u Manifestaciju.'
            );
        }
    }

    public function assertCanMutateContent(CulturalManifestation $manifestation): void
    {
        if ($manifestation->isPendingApproval()) {
            throw new CulturalEventDomainException(
                'Manifestacija na odobrenju je zaključana i ne može se uređivati.'
            );
        }

        if ($manifestation->isCancelled()) {
            throw new CulturalEventDomainException('Otkazana Manifestacija se ne može uređivati.');
        }

        if ($manifestation->isArchived()) {
            throw new CulturalEventDomainException('Arhivirana Manifestacija se ne može uređivati.');
        }
    }

    public function assertCanMutateLinks(CulturalManifestation $manifestation): void
    {
        if ($manifestation->isPendingApproval()) {
            throw new CulturalEventDomainException(
                'Manifestacija na odobrenju je zaključana; povezivanje Događaja nije dozvoljeno.'
            );
        }

        if ($manifestation->isCancelled()) {
            throw new CulturalEventDomainException(
                'Otkazana Manifestacija ne dozvoljava izmjenu povezanih Događaja.'
            );
        }

        if ($manifestation->isArchived()) {
            throw new CulturalEventDomainException(
                'Arhivirana Manifestacija ne dozvoljava izmjenu povezanih Događaja.'
            );
        }
    }

    /**
     * KK-SEC-002 — konačna autorizacija nad zaključanim zapisima, prije domenskih provjera.
     * Pozivalac već drži bravu nad Manifestacijom.
     */
    private function authorizeLocked(
        ModeratorManifestationLinkScope $scope,
        CulturalManifestation $locked,
        int $eventEntryId,
    ): CulturalEventEntry {
        $scope->assertCovers($locked);
        $entry = $this->lockScopedEvents($scope, [$eventEntryId])[0];
        $scope->lockGrant();

        return $entry;
    }

    /**
     * @param  list<int>  $eventIds
     * @return list<CulturalEventEntry>
     */
    private function lockScopedEvents(ModeratorManifestationLinkScope $scope, array $eventIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $eventIds)));
        if ($ids === []) {
            return [];
        }
        sort($ids, SORT_NUMERIC);

        $entries = CulturalEventEntry::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($ids as $id) {
            $scope->assertCovers($entries->get($id));
        }

        return $entries->values()->all();
    }

    /**
     * @param  list<int>  $eventIds
     */
    private function linkEventsInternal(CulturalManifestation $manifestation, array $eventIds, int $actorId): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $eventIds),
            static fn (int $id): bool => $id > 0,
        )));
        sort($ids, SORT_NUMERIC);
        if ($ids === []) {
            return;
        }

        $entries = CulturalEventEntry::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $this->periodConsistency->lockOccurrencesOfEvents($ids);

        foreach ($ids as $eventId) {
            /** @var CulturalEventEntry|null $entry */
            $entry = $entries->get($eventId);
            if (! $entry instanceof CulturalEventEntry) {
                throw new CulturalEventDomainException('Događaj za povezivanje ne postoji.');
            }

            if ($entry->manifestation_id !== null && (int) $entry->manifestation_id !== (int) $manifestation->id) {
                throw new CulturalEventDomainException(
                    'Događaj već pripada drugoj Manifestaciji. Koristite eksplicitno premještanje.'
                );
            }

            if ((int) $entry->manifestation_id === (int) $manifestation->id) {
                continue;
            }

            $this->assertEventEligibleForNewLink($entry);
            $this->periodConsistency->assertEventFits($manifestation, $entry);

            $entry->manifestation_id = $manifestation->id;
            $entry->last_modified_by = $actorId;
            $entry->save();
        }
    }

    private function assertUnlinkKeepsPublishedInvariant(
        CulturalManifestation $manifestation,
        CulturalEventEntry $entry,
    ): void {
        if (! $manifestation->isPublished()) {
            return;
        }

        if ($entry->status !== CulturalEventEntry::STATUS_PUBLISHED) {
            return;
        }

        $remainingPublished = CulturalEventEntry::query()
            ->where('manifestation_id', $manifestation->id)
            ->where('status', CulturalEventEntry::STATUS_PUBLISHED)
            ->where('id', '!=', $entry->id)
            ->count();

        if ($remainingPublished < 1) {
            throw new CulturalEventDomainException(
                'Objavljena Manifestacija mora zadržati najmanje jedan Objavljeni Događaj.'
            );
        }
    }

    private function normalizeNullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
