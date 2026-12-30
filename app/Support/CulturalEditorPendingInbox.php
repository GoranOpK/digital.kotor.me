<?php

namespace App\Support;

use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorRequest;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\User;
use App\Services\CulturalEventDomain\PendingEventRejectionEligibility;

/**
 * CR-011 — zajednički izvor brojeva predmeta koji čekaju postupanje Urednika.
 * Brojanje se izvršava pri učitavanju stranice; nema keš tabele ni pozadinskih provjera.
 */
final class CulturalEditorPendingInbox
{
    public const CATEGORY_EVENTS = 'events';

    public const CATEGORY_MANIFESTATIONS = 'manifestations';

    public const CATEGORY_ORGANIZER_REQUESTS = 'organizer_requests';

    public const CATEGORY_MODERATOR_REQUESTS = 'moderator_requests';

    public const CATEGORY_CHANGE_PROPOSALS = 'change_proposals';

    public const CATEGORY_FEATURED_PROPOSALS = 'featured_proposals';

    /** @var array{total: int, categories: list<array{id: string, title: string, count: int, url: string}>, visible: list<array{id: string, title: string, count: int, url: string}>}|null */
    private ?array $snapshot = null;

    public function shouldQueryFor(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (! $user->relationLoaded('role')) {
            $user->load('role');
        }

        return $user->role !== null && $user->role->name === 'kk_admin';
    }

    public function shouldQueryForCurrentRequest(?User $user): bool
    {
        // Urednik uvijek vidi KK navigaciju, pa se brojanje izvršava samo za tu ulogu.
        return $this->shouldQueryFor($user);
    }

    /**
     * @return array{total: int, categories: list<array{id: string, title: string, count: int, url: string}>, visible: list<array{id: string, title: string, count: int, url: string}>}
     */
    public function snapshot(): array
    {
        if ($this->snapshot !== null) {
            return $this->snapshot;
        }

        $categories = [
            $this->category(
                self::CATEGORY_EVENTS,
                'Događaji na odobrenju',
                $this->countEventsPendingApproval(),
                route('cultural-event-entries.index', [
                    'status' => CulturalEventEntry::STATUS_PENDING_APPROVAL,
                ]),
            ),
            $this->category(
                self::CATEGORY_MANIFESTATIONS,
                'Manifestacije na odobrenju',
                $this->countManifestationsPendingApproval(),
                route('cultural-manifestations.index', [
                    'status' => CulturalManifestation::STATUS_PENDING_APPROVAL,
                ]),
            ),
            $this->category(
                self::CATEGORY_ORGANIZER_REQUESTS,
                'Zahtjevi za organizatora',
                $this->countOrganizerRequests(),
                route('cultural-organizer-creation-requests.index', [
                    'status' => CulturalOrganizerCreationRequest::STATUS_SUBMITTED,
                ]),
            ),
            $this->category(
                self::CATEGORY_MODERATOR_REQUESTS,
                'Zahtjevi za moderatora',
                $this->countModeratorRequests(),
                route('cultural-moderator-requests.index', [
                    'status' => CulturalModeratorRequest::STATUS_SUBMITTED,
                ]),
            ),
            $this->category(
                self::CATEGORY_CHANGE_PROPOSALS,
                'Predlozi izmjena događaja',
                $this->countChangeProposals(),
                route('cultural-event-change-proposals.index', [
                    'proposal_status' => CulturalEventChangeProposal::STATUS_PENDING_REVIEW,
                ]),
            ),
            $this->category(
                self::CATEGORY_FEATURED_PROPOSALS,
                'Predlozi isticanja',
                $this->countFeaturedProposals(),
                route('cultural-event-entries.index', [
                    'featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING,
                ]),
            ),
        ];

        $total = 0;
        foreach ($categories as $category) {
            $total += $category['count'];
        }

        $visible = array_values(array_filter(
            $categories,
            static fn (array $category): bool => $category['count'] > 0,
        ));

        return $this->snapshot = [
            'total' => $total,
            'categories' => $categories,
            'visible' => $visible,
        ];
    }

    /**
     * Kontrolna tabla: postojeće kartice plus manifestacije i predlozi isticanja.
     * DU-03 ostaje van navigacionog zbira.
     *
     * @return list<array{id: string, title: string, description: string, count: int, url: string}>
     */
    public function dashboardCards(): array
    {
        $byId = [];
        foreach ($this->snapshot()['categories'] as $category) {
            $byId[$category['id']] = $category;
        }

        return [
            [
                'id' => 'DU-01',
                'title' => 'Čeka pregled',
                'description' => 'Događaji na odobrenju koji čekaju uredničku odluku.',
                'count' => $byId[self::CATEGORY_EVENTS]['count'],
                'url' => $byId[self::CATEGORY_EVENTS]['url'],
            ],
            [
                'id' => 'DU-02',
                'title' => 'Prijedlozi izmjena na pregledu',
                'description' => 'Prijedlozi izmjene objavljenih događaja koji čekaju uredničku odluku.',
                'count' => $byId[self::CATEGORY_CHANGE_PROPOSALS]['count'],
                'url' => $byId[self::CATEGORY_CHANGE_PROPOSALS]['url'],
            ],
            [
                'id' => 'DU-03',
                'title' => 'Događaji u pripremi',
                'description' => 'Događaji koje Urednik vodi prije objave.',
                'count' => CulturalEventEntry::query()
                    ->where('status', CulturalEventEntry::STATUS_DRAFT)
                    ->whereNull('organizer_id')
                    ->count(),
                'url' => route('cultural-event-entries.index', [
                    'status' => CulturalEventEntry::STATUS_DRAFT,
                    'organizer' => 'none',
                ]),
            ],
            [
                'id' => 'DU-04',
                'title' => 'Zahtjevi za Organizatora',
                'description' => 'Otvoreni zahtjevi za kreiranje Organizatora.',
                'count' => $byId[self::CATEGORY_ORGANIZER_REQUESTS]['count'],
                'url' => $byId[self::CATEGORY_ORGANIZER_REQUESTS]['url'],
            ],
            [
                'id' => 'DU-05',
                'title' => 'Zahtjevi za Moderatore',
                'description' => 'Otvoreni zahtjevi za dodjelu ili uklanjanje Moderatora.',
                'count' => $byId[self::CATEGORY_MODERATOR_REQUESTS]['count'],
                'url' => $byId[self::CATEGORY_MODERATOR_REQUESTS]['url'],
            ],
            [
                'id' => 'DU-06',
                'title' => 'Manifestacije na odobrenju',
                'description' => 'Manifestacije na odobrenju koje čekaju uredničku odluku.',
                'count' => $byId[self::CATEGORY_MANIFESTATIONS]['count'],
                'url' => $byId[self::CATEGORY_MANIFESTATIONS]['url'],
            ],
            [
                'id' => 'DU-07',
                'title' => 'Predlozi isticanja',
                'description' => 'Predlozi isticanja koji čekaju odluku Urednika.',
                'count' => $byId[self::CATEGORY_FEATURED_PROPOSALS]['count'],
                'url' => $byId[self::CATEGORY_FEATURED_PROPOSALS]['url'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function featuredProposalCountableStatuses(): array
    {
        return [
            CulturalEventEntry::STATUS_DRAFT,
            CulturalEventEntry::STATUS_PENDING_APPROVAL,
            CulturalEventEntry::STATUS_PUBLISHED,
        ];
    }

    public function countEventsPendingApproval(): int
    {
        return CulturalEventEntry::query()
            ->where('status', CulturalEventEntry::STATUS_PENDING_APPROVAL)
            ->count();
    }

    public function countManifestationsPendingApproval(): int
    {
        return CulturalManifestation::query()
            ->where('status', CulturalManifestation::STATUS_PENDING_APPROVAL)
            ->count();
    }

    public function countOrganizerRequests(): int
    {
        return CulturalOrganizerCreationRequest::query()
            ->where('status', CulturalOrganizerCreationRequest::STATUS_SUBMITTED)
            ->count();
    }

    public function countModeratorRequests(): int
    {
        return CulturalModeratorRequest::query()
            ->where('status', CulturalModeratorRequest::STATUS_SUBMITTED)
            ->count();
    }

    public function countChangeProposals(): int
    {
        return CulturalEventChangeProposal::query()
            ->where('status', CulturalEventChangeProposal::STATUS_PENDING_REVIEW)
            ->whereHas('eventEntry', function ($query) {
                $query->where('status', CulturalEventEntry::STATUS_PUBLISHED);
            })
            ->count();
    }

    public function countFeaturedProposals(): int
    {
        $query = CulturalEventEntry::query()
            ->where('featured_proposal_status', CulturalEventEntry::FEATURED_PROPOSAL_PENDING)
            ->whereIn('status', self::featuredProposalCountableStatuses());

        app(PendingEventRejectionEligibility::class)->excludePendingEventsEligibleForRejection($query);

        return $query->count();
    }

    /**
     * @return array{id: string, title: string, count: int, url: string}
     */
    private function category(string $id, string $title, int $count, string $url): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'count' => $count,
            'url' => $url,
        ];
    }
}
