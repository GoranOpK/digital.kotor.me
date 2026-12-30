<?php

namespace Tests\Support;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalManifestationDomain\ManifestationWriter;

/**
 * Zajednički podaci za KK-SEC-002 testove veza Događaj–Manifestacija.
 */
trait CreatesManifestationLinkFixtures
{
    private User $editor;

    private User $modA;

    private User $modB;

    private CulturalOrganizer $orgA;

    private CulturalOrganizer $orgB;

    private CulturalCategory $category;

    private ManifestationWriter $writer;

    private function setUpLinkFixtures(): void
    {
        $this->editor = $this->makeUser('kk_admin');
        $this->modA = $this->makeUser();
        $this->modB = $this->makeUser();
        $this->orgA = $this->makeOrganizer('Alfa Organizator');
        $this->orgB = $this->makeOrganizer('Beta Organizator');
        $this->grant($this->modA, $this->orgA);
        $this->grant($this->modB, $this->orgB);
        $this->category = CulturalCategory::create([
            'naziv' => 'Kategorija SEC002',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->writer = app(ManifestationWriter::class);
    }

    private function makeUser(string $role = 'korisnik'): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function makeOrganizer(string $name): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $name,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $name,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }

    private function grant(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()->updateOrCreate(
            ['user_id' => $user->id, 'organizer_id' => $organizer->id],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }

    private function revoke(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()
            ->where('user_id', $user->id)
            ->where('organizer_id', $organizer->id)
            ->update(['status' => CulturalModeratorAuthorization::STATUS_REMOVED, 'removed_at' => now()]);
    }

    private function day(int $offset = 10): string
    {
        return now()->addDays($offset)->toDateString();
    }

    private function event(
        string $title,
        ?CulturalOrganizer $organizer,
        string $status = CulturalEventEntry::STATUS_DRAFT,
        int $offset = 10,
        ?User $creator = null,
    ): CulturalEventEntry {
        $lifecycle = app(EventLifecycle::class);
        $entry = app(EventWriter::class)->createDraft($creator ?? $this->editor, [
            'naslov' => $title,
            'opis' => 'Opis '.$title,
            'category_id' => $this->category->id,
            'organizer_id' => $organizer?->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, ['datum' => $this->day($offset), 'cjelodnevno' => true]);

        if ($status === CulturalEventEntry::STATUS_DRAFT) {
            return $entry->fresh();
        }

        if ($status === CulturalEventEntry::STATUS_PENDING_APPROVAL) {
            return $lifecycle->submitForApproval($entry->fresh(), CulturalEventSubmitActor::forEntry($entry))->fresh();
        }

        if ($status === CulturalEventEntry::STATUS_REJECTED) {
            $entry->forceFill(['status' => $status, 'rejection_reason' => 'Razlog', 'rejected_at' => now()])->save();

            return $entry->fresh();
        }

        if ($organizer === null) {
            $lifecycle->publishDirectly($entry->fresh(), $this->editor);
        } else {
            $lifecycle->submitForApproval($entry->fresh(), CulturalEventSubmitActor::forEntry($entry));
            $lifecycle->approve($entry->fresh(), $this->editor);
        }

        if ($status === CulturalEventEntry::STATUS_CANCELLED) {
            $lifecycle->cancel($entry->fresh(), $this->editor, 'Razlog');
        }
        if ($status === CulturalEventEntry::STATUS_ARCHIVED) {
            $entry->fresh()->forceFill([
                'status' => $status,
                'archived_from_status' => CulturalEventEntry::STATUS_PUBLISHED,
            ])->save();
        }

        return $entry->fresh();
    }

    /**
     * @param  list<CulturalEventEntry>  $events
     */
    private function manifestation(
        string $name,
        ?CulturalOrganizer $organizer,
        string $status = CulturalManifestation::STATUS_DRAFT,
        array $events = [],
        ?array $period = null,
        ?User $creator = null,
    ): CulturalManifestation {
        $manifestation = $this->writer->createDraft($creator ?? $this->editor, [
            'naziv' => $name,
            'organizer_id' => $organizer?->id,
            'event_entry_ids' => array_map(fn (CulturalEventEntry $e) => $e->id, $events),
            'period_start' => $period ? $this->day($period[0]) : null,
            'period_end' => $period ? $this->day($period[1]) : null,
        ]);

        if ($status !== CulturalManifestation::STATUS_DRAFT) {
            $manifestation->forceFill(['status' => $status])->save();
        }

        return $manifestation->fresh();
    }

    private function attach(CulturalEventEntry $event, CulturalManifestation $manifestation): CulturalEventEntry
    {
        $event->forceFill(['manifestation_id' => $manifestation->id])->save();

        return $event->fresh();
    }
}
