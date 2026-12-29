<?php

namespace App\Services\CulturalEventDomain;

use Illuminate\Support\Facades\DB;

/**
 * CR-020 dopuna — očuvanje postojećih uredničkih odluka o isticanju.
 * Ne izmišlja istorijske uredničke akcije. Ako akter nije pouzdan, ostaje NULL.
 *
 * Rezervni kriterijum za nedostajuće vrijeme odluke, redom:
 * 1. queued_at člana reda;
 * 2. featured_decision_at prihvaćenog predloga isticanja;
 * 3. first_published_at objavljenog događaja;
 * 4. updated_at;
 * 5. created_at.
 */
final class FeaturedApprovalBackfill
{
    private const CANCEL_TYPES = [
        'event.unfeature',
        'event.featured_queue.remove',
        'event.featured_queue.ineligible',
    ];

    private const DECISION_TYPES = [
        'event.feature',
        'event.featured_proposal.accept',
        'event.featured_queue.enter',
    ];

    public function run(): void
    {
        $queued = DB::table('cultural_featured_queue_entries')
            ->get(['event_entry_id', 'queued_at', 'queued_by'])
            ->keyBy('event_entry_id');

        $entries = DB::table('cultural_event_entries')
            ->where(function ($query) use ($queued): void {
                $query->where(function ($inner): void {
                    $inner->whereIn('status', ['draft', 'pending_approval'])
                        ->where('featured', true);
                })->orWhere(function ($inner): void {
                    $inner->where('status', 'published')
                        ->where('featured', true);
                });

                if ($queued->isNotEmpty()) {
                    $query->orWhereIn('id', $queued->keys()->all());
                }
            })
            ->get([
                'id',
                'status',
                'featured',
                'featured_proposal_status',
                'featured_proposal_desired',
                'featured_decision_by',
                'featured_decision_at',
                'first_published_at',
                'updated_at',
                'created_at',
            ]);

        foreach ($entries as $entry) {
            $decision = $this->resolveDecision($entry, $queued->get($entry->id));
            DB::table('cultural_event_entries')
                ->where('id', $entry->id)
                ->update([
                    'featured_approved_at' => $decision['at'],
                    'featured_approved_by' => $decision['by'],
                ]);
        }
    }

    /**
     * @return array{at: mixed, by: int|null}
     */
    private function resolveDecision(object $entry, mixed $queueRow): array
    {
        $cancelAt = $this->lastCancelAt((int) $entry->id);
        $candidates = [];

        foreach ($this->decisionActivities((int) $entry->id, $cancelAt) as $activity) {
            $candidates[] = [
                'at' => $activity->occurred_at,
                'by' => $this->reliableActorId($activity),
                'source' => 'activity',
            ];
        }

        if ($queueRow !== null && $this->isAfterCancel($queueRow->queued_at, $cancelAt)) {
            $candidates[] = [
                'at' => $queueRow->queued_at,
                'by' => $queueRow->queued_by !== null ? (int) $queueRow->queued_by : null,
                'source' => 'queue',
            ];
        }

        if (
            $entry->featured_proposal_status === 'accepted'
            && (int) $entry->featured_proposal_desired === 1
            && $entry->featured_decision_at !== null
            && $this->isAfterCancel($entry->featured_decision_at, $cancelAt)
        ) {
            $candidates[] = [
                'at' => $entry->featured_decision_at,
                'by' => $entry->featured_decision_by !== null ? (int) $entry->featured_decision_by : null,
                'source' => 'proposal',
            ];
        }

        if ($candidates !== []) {
            usort($candidates, function (array $a, array $b): int {
                return strcmp((string) $a['at'], (string) $b['at']);
            });
            $chosen = $candidates[array_key_last($candidates)];

            return [
                'at' => $chosen['at'],
                'by' => $chosen['by'],
            ];
        }

        return [
            'at' => $this->fallbackTime($entry, $queueRow),
            'by' => null,
        ];
    }

    private function lastCancelAt(int $entryId): mixed
    {
        return DB::table('cultural_activity_records')
            ->where('target_type', 'event')
            ->where('target_id', $entryId)
            ->whereIn('event_type', self::CANCEL_TYPES)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->value('occurred_at');
    }

    /**
     * @return list<object>
     */
    private function decisionActivities(int $entryId, mixed $cancelAt): array
    {
        $rows = DB::table('cultural_activity_records')
            ->where('target_type', 'event')
            ->where('target_id', $entryId)
            ->whereIn('event_type', self::DECISION_TYPES)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get(['event_type', 'occurred_at', 'actor_type', 'actor_user_id', 'context']);

        $kept = [];
        foreach ($rows as $row) {
            if (! $this->isAfterCancel($row->occurred_at, $cancelAt)) {
                continue;
            }
            if ($row->event_type === 'event.featured_proposal.accept' && ! $this->acceptedFeaturing($row->context)) {
                continue;
            }
            $kept[] = $row;
        }

        return $kept;
    }

    private function acceptedFeaturing(mixed $context): bool
    {
        if (is_string($context)) {
            $decoded = json_decode($context, true);
            $context = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($context)) {
            return false;
        }

        return (int) ($context['desired'] ?? 0) === 1;
    }

    private function reliableActorId(object $activity): ?int
    {
        if (($activity->actor_type ?? null) !== 'user') {
            return null;
        }

        return $activity->actor_user_id !== null ? (int) $activity->actor_user_id : null;
    }

    private function isAfterCancel(mixed $at, mixed $cancelAt): bool
    {
        if ($at === null) {
            return false;
        }
        if ($cancelAt === null) {
            return true;
        }

        return strcmp((string) $at, (string) $cancelAt) > 0;
    }

    private function fallbackTime(object $entry, mixed $queueRow): mixed
    {
        if ($queueRow !== null && $queueRow->queued_at !== null) {
            return $queueRow->queued_at;
        }
        if (
            $entry->featured_proposal_status === 'accepted'
            && (int) $entry->featured_proposal_desired === 1
            && $entry->featured_decision_at !== null
        ) {
            return $entry->featured_decision_at;
        }
        if ($entry->status === 'published' && $entry->first_published_at !== null) {
            return $entry->first_published_at;
        }
        if ($entry->updated_at !== null) {
            return $entry->updated_at;
        }

        return $entry->created_at;
    }
}
