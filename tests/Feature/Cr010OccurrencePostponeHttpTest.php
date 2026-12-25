<?php

namespace Tests\Feature;

use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalLocation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Cr010OccurrencePostponeHttpTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regular;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $adminId = Role::where('name', 'kk_admin')->firstOrFail()->id;
        $userId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create(['role_id' => $adminId, 'activation_status' => 'active']);
        $this->moderator = User::factory()->create(['role_id' => $userId, 'activation_status' => 'active']);
        $this->regular = User::factory()->create(['role_id' => $userId, 'activation_status' => 'active']);
        $this->category = CulturalCategory::create(['naziv' => 'CR010 HTTP', 'status' => CulturalCategory::STATUS_ACTIVE]);
        $this->organizer = $this->makeOrganizer('Org CR010');
        $this->grantModerator($this->moderator, $this->organizer);
    }

    public function test_editor_published_page_opens_shared_modal(): void
    {
        [$entry] = $this->publishedOrgNull();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odgodi održavanje', false)
            ->assertSee('Odredi novi termin', false)
            ->assertSee('Potvrdi odgađanje', false)
            ->assertSee('data-kk-postpone-open', false)
            ->assertSee('data-lifecycle-version="0"', false)
            ->assertSee('expected_lifecycle_version', false)
            ->assertSee('kk-published-action-postpone', false)
            ->assertSee('Razlog odgađanja (opciono)', false)
            ->assertSee('data-kk-reason-source', false)
            ->assertDontSee('Vrati u Planirano', false);
    }

    public function test_editor_published_with_organizer_opens_shared_modal(): void
    {
        [$entry] = $this->publishedWithOrganizer();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odgodi održavanje', false)
            ->assertSee('data-kk-postpone-open', false);
    }

    public function test_moderator_published_page_opens_shared_modal(): void
    {
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        [$entry] = $this->publishedWithOrganizer();

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Odgodi održavanje', false)
            ->assertSee('Odredi novi termin', false)
            ->assertSee('data-kk-postpone-open', false)
            ->assertSee('kk-published-action-postpone', false)
            ->assertSee('Razlog odgađanja (opciono)', false)
            ->assertSee('data-kk-reason-source', false)
            ->assertSee('grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)', false)
            ->assertSee('@media (max-width: 640px)', false);
    }

    public function test_editor_postpone_with_new_termin_keeps_same_id(): void
    {
        $location = CulturalLocation::create(['naziv' => 'Ljetnja pozornica', 'status' => CulturalLocation::STATUS_ACTIVE]);
        [$entry, $occurrence] = $this->publishedOrgNull([
            'datum' => now()->addDays(7)->toDateString(),
            'vrijeme_od' => '18:00',
            'vrijeme_do' => '20:00',
            'location_id' => $location->id,
            'cjelodnevno' => false,
        ]);
        $newDate = now()->addDays(21)->toDateString();

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $this->occurrenceActionPayload($occurrence, [
                'set_new_termin' => '1',
                'datum' => $newDate,
                'vrijeme_od' => '19:00',
                'vrijeme_do' => '21:00',
                'cjelodnevno' => '0',
                'location_id' => $location->id,
                'postponement_reason' => 'Kiša',
            ]))
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHas('status', 'Održavanje je odgođeno i zakazan je novi termin.');

        $fresh = $occurrence->fresh();
        $this->assertSame($occurrence->id, $fresh->id);
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $fresh->status);
        $this->assertSame($newDate, $fresh->datum->toDateString());
        $this->assertSame(1, (int) $fresh->lifecycle_version);
        $this->assertSame(1, CulturalOccurrence::query()->count());
    }

    public function test_editor_later_new_termin_uses_resume_without_reason(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull([
            'datum' => now()->addDays(7)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(OccurrenceLifecycle::class)->postpone($occurrence);
        $occurrence->refresh();
        $newDate = now()->addDays(14)->toDateString();

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Odredi novi termin', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.resume', [$entry, $occurrence]), $this->occurrenceActionPayload($occurrence, [
                'datum' => $newDate,
                'cjelodnevno' => '1',
                'postponement_reason' => 'ne smije',
            ]))
            ->assertSessionHasErrors('postponement_reason');

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.resume', [$entry, $occurrence]), $this->occurrenceActionPayload($occurrence, [
                'datum' => $newDate,
                'cjelodnevno' => '1',
            ]))
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
        $this->assertSame($newDate, $occurrence->fresh()->datum->toDateString());
    }

    public function test_moderator_can_postpone_with_new_termin(): void
    {
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        [$entry, $occurrence] = $this->publishedWithOrganizer();
        $newDate = now()->addDays(25)->toDateString();

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.occurrences.postpone', [$entry, $occurrence]), $this->occurrenceActionPayload($occurrence, [
                'set_new_termin' => '1',
                'datum' => $newDate,
                'cjelodnevno' => '1',
            ]))
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
        $this->assertSame($newDate, $occurrence->fresh()->datum->toDateString());
    }

    public function test_regular_user_cannot_use_postpone_modal_action(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull();

        $this->actingAs($this->regular)
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $this->occurrenceActionPayload($occurrence))
            ->assertForbidden();
    }

    public function test_missing_fingerprint_is_rejected(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull();

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), [
                'postponement_reason' => 'bez otiska',
            ])
            ->assertSessionHasErrors('expected_status');

        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);
    }

    public function test_stale_lifecycle_version_is_rejected_over_http(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull();
        $payload = $this->occurrenceActionPayload($occurrence);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $payload)
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $payload)
            ->assertSessionHasErrors('occurrence');

        $fresh = $occurrence->fresh();
        $this->assertSame(CulturalOccurrence::STATUS_POSTPONED, $fresh->status);
        $this->assertSame(1, (int) $fresh->lifecycle_version);
    }

    public function test_identical_same_second_http_requests_from_two_tabs_accept_only_one(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull([
            'datum' => now()->addDays(11)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $payload = $this->occurrenceActionPayload($occurrence, [
            'set_new_termin' => '1',
            'datum' => $occurrence->datum->toDateString(),
            'cjelodnevno' => '1',
        ]);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $payload)
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]), $payload)
            ->assertSessionHasErrors('occurrence');

        $fresh = $occurrence->fresh();
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $fresh->status);
        $this->assertSame(1, (int) $fresh->lifecycle_version);
        $this->assertSame(1, CulturalOccurrence::query()->where('event_entry_id', $entry->id)->count());
    }

    public function test_cancel_action_remains_available(): void
    {
        [$entry, $occurrence] = $this->publishedOrgNull();

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.cancel', [$entry, $occurrence]), [
                'cancellation_reason' => 'Otkazano',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->assertSame(CulturalOccurrence::STATUS_CANCELLED, $occurrence->fresh()->status);
        $this->assertSame(1, (int) $occurrence->fresh()->lifecycle_version);
    }

    /**
     * @param  array<string, mixed>  $occurrenceData
     * @return array{0: CulturalEventEntry, 1: CulturalOccurrence}
     */
    private function publishedOrgNull(array $occurrenceData = []): array
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'CR010 urednik',
            'category_id' => $this->category->id,
        ]);
        $occurrence = app(OccurrenceWriter::class)->create($entry, array_merge([
            'datum' => now()->addDays(10)->toDateString(),
            'cjelodnevno' => true,
        ], $occurrenceData));
        app(EventLifecycle::class)->publishDirectly($entry->fresh(), $this->editor);

        return [$entry->fresh(['occurrences']), $occurrence->fresh()];
    }

    /**
     * @return array{0: CulturalEventEntry, 1: CulturalOccurrence}
     */
    private function publishedWithOrganizer(): array
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'CR010 moderator',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        $occurrence = app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(10)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), \Tests\Support\CulturalEventSubmitActor::forEntry($entry->fresh()));
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);

        return [$entry->fresh(['occurrences']), $occurrence->fresh()];
    }

    private function makeOrganizer(string $naziv): CulturalOrganizer
    {
        $request = CulturalOrganizerCreationRequest::create([
            'submitter_user_id' => $this->editor->id,
            'proposed_moderator_user_id' => $this->editor->id,
            'proposed_moderator_is_submitter' => true,
            'proposed_naziv' => $naziv,
            'status' => CulturalOrganizerCreationRequest::STATUS_APPROVED,
            'decision_user_id' => $this->editor->id,
            'decision_at' => now(),
        ]);

        return CulturalOrganizer::create([
            'naziv' => $naziv,
            'status' => CulturalOrganizer::STATUS_ACTIVE,
            'approved_creation_request_id' => $request->id,
        ]);
    }

    private function grantModerator(User $user, CulturalOrganizer $organizer): void
    {
        CulturalModeratorAuthorization::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'organizer_id' => $organizer->id,
            ],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }
}
