<?php

namespace Tests\Feature;

use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalMedia;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalActivity\CulturalActivityCatalog;
use App\Services\CulturalActivity\CulturalActivityEventId;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalEditorPendingInbox;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCulturalMediaFixtures;
use Tests\TestCase;

class Cr016ModeratorDirectSubmitHttpTest extends TestCase
{
    use CreatesCulturalMediaFixtures;
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $regularUser;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->assertSame(
            'opstinakotor_digital_testing',
            DB::connection()->getDatabaseName(),
            'CR-016 tests must run only against the isolated local testing database.'
        );
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        Storage::fake('public');

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->category = CulturalCategory::create([
            'naziv' => 'CR016 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('CR016 org');
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $this->moderator->id,
            'organizer_id' => $this->organizer->id,
            'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
        ]);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_moderator_create_form_shows_three_actions_in_order(): void
    {
        $html = $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Otkaži', false)
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Pošalji na odobrenje', false)
            ->assertDontSee('Objavi događaj', false)
            ->assertSee('name="create_form_token"', false)
            ->assertSee('data-kk-moderator-action', false)
            ->assertSee('event.submitter', false)
            ->assertSee('removeAttribute(\'name\')', false)
            ->assertSee('kk-occ-btn kk-occ-btn-primary', false)
            ->getContent();

        $cancel = strpos($html, '>Otkaži</a>');
        $draft = strpos($html, 'Sačuvaj nacrt');
        $submit = strpos($html, 'Pošalji na odobrenje');
        $this->assertNotFalse($cancel);
        $this->assertNotFalse($draft);
        $this->assertNotFalse($submit);
        $this->assertLessThan($draft, $cancel);
        $this->assertLessThan($submit, $draft);
    }

    public function test_save_draft_keeps_existing_create_flow(): void
    {
        $response = $this->actingAs($this->moderator)->post(
            route('cultural-moderator-events.store'),
            $this->moderatorEventCreatePayload([
                'naslov' => 'CR016 nacrt',
                'category_id' => $this->category->id,
            ], $this->moderator)
        );

        $entry = CulturalEventEntry::query()->firstOrFail();
        $response->assertRedirect(route('cultural-moderator-events.edit', $entry));
        $response->assertSessionHas('status', 'Nacrt događaja je kreiran.');
        $this->assertTrue($entry->isDraft());
        $this->assertSame(0, $entry->occurrences()->count());
        $this->assertSame($this->organizer->id, $entry->organizer_id);
    }

    public function test_direct_submit_opens_locked_pending_review(): void
    {
        $response = $this->actingAs($this->moderator)->post(
            route('cultural-moderator-events.store'),
            $this->moderatorEventCreatePayload($this->submitPayload('CR016 direktno slanje'), $this->moderator)
        );

        $entry = CulturalEventEntry::query()->where('naslov', 'CR016 direktno slanje')->firstOrFail();
        $response->assertRedirect(route('cultural-moderator-events.edit', $entry));
        $response->assertSessionHas('status', 'Događaj je poslat na odobrenje.');
        $this->assertTrue($entry->isPendingApproval());
        $this->assertNotNull($entry->first_submitted_at);
        $this->assertSame(1, $entry->occurrences()->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, $entry->id))->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_02, $entry->id))->count());

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Na odobrenju', false)
            ->assertSee('sadržaj je zaključan', false)
            ->assertSee('Događaj je poslat na odobrenje.', false);
    }

    public function test_direct_submit_saves_multiple_occurrences_and_featured_proposal(): void
    {
        $this->actingAs($this->moderator)->post(
            route('cultural-moderator-events.store'),
            $this->moderatorEventCreatePayload([
                'naslov' => 'CR016 vise termina',
                'category_id' => $this->category->id,
                'moderator_action' => 'submit',
                'propose_featured' => '1',
                'occurrences' => [
                    ['datum' => '2026-12-26', 'cjelodnevno' => '1'],
                    ['datum' => '2026-12-27', 'cjelodnevno' => '1'],
                ],
            ], $this->moderator)
        )->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'CR016 vise termina')->firstOrFail();
        $this->assertTrue($entry->isPendingApproval());
        $this->assertSame(2, $entry->occurrences()->count());
        $this->assertTrue($entry->featuredProposalIsPending());
        $this->assertTrue((bool) $entry->featured_proposal_desired);
        $this->assertFalse((bool) $entry->featured);
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'event.featured_proposal.submit')->where('target_id', $entry->id)->count());
    }

    public function test_failed_submit_leaves_no_partial_event_or_occurrence(): void
    {
        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'CR016 bez termina',
                'category_id' => $this->category->id,
                'moderator_action' => 'submit',
            ], $this->moderator))
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors('domain');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
        $this->assertSame(0, CulturalActivityRecord::query()->count());

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('CR016 bez termina', false);
    }

    public function test_failed_submit_cleans_uploaded_cover_after_rollback(): void
    {
        $mediaBefore = CulturalMedia::query()->count();

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'CR016 cover rollback',
                'category_id' => $this->category->id,
                'moderator_action' => 'submit',
                'cover_file' => $this->uploadJpeg('cr016.jpg'),
            ], $this->moderator))
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors('domain')
            ->assertSessionHas('cover_reselect');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame($mediaBefore, CulturalMedia::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('Naslovna fotografija nije sačuvana.', false);
    }

    public function test_repeated_same_form_token_does_not_create_second_event(): void
    {
        $payload = $this->moderatorEventCreatePayload($this->submitPayload('CR016 isti token'), $this->moderator);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $payload)
            ->assertRedirect();

        $entry = CulturalEventEntry::query()->firstOrFail();

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.store'), $payload)
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->assertSame(1, CulturalEventEntry::query()->count());
        $this->assertSame(1, CulturalOccurrence::query()->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_01, $entry->id))->count());
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_id', CulturalActivityEventId::once(CulturalActivityCatalog::EV_02, $entry->id))->count());
    }

    public function test_missing_invalid_and_duplicate_actions_are_rejected_without_saving(): void
    {
        $base = [
            'naslov' => 'CR016 akcija',
            'category_id' => $this->category->id,
            'occurrences' => [$this->occurrenceRow()],
        ];

        $missing = $this->moderatorEventCreatePayload($base, $this->moderator);
        unset($missing['moderator_action']);
        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $missing)
            ->assertSessionHasErrors('moderator_action');

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload($base + [
                'moderator_action' => 'publish',
            ], $this->moderator))
            ->assertSessionHasErrors('moderator_action');

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload($base + [
                'moderator_action' => ['draft', 'submit'],
            ], $this->moderator))
            ->assertSessionHasErrors('moderator_action');

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_unauthorized_users_cannot_store_moderator_event(): void
    {
        $payload = $this->moderatorEventCreatePayload($this->submitPayload('CR016 zabranjeno'), $this->moderator);

        $this->actingAs($this->editor)
            ->post(route('cultural-moderator-events.store'), $payload)
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->post(route('cultural-moderator-events.store'), $payload)
            ->assertForbidden();

        $this->assertSame(0, CulturalEventEntry::query()->count());
    }

    public function test_expired_occurrence_blocks_direct_submit_without_partial_write(): void
    {
        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'CR016 istekli termin',
                'category_id' => $this->category->id,
                'moderator_action' => 'submit',
                'occurrences' => [
                    ['datum' => '2026-12-24', 'cjelodnevno' => '1'],
                ],
            ], $this->moderator))
            ->assertRedirect(route('cultural-moderator-events.create'))
            ->assertSessionHasErrors();

        $this->assertSame(0, CulturalEventEntry::query()->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());
    }

    public function test_direct_submit_updates_editor_pending_inbox(): void
    {
        $before = app(CulturalEditorPendingInbox::class)->snapshot();

        $this->actingAs($this->moderator)->post(
            route('cultural-moderator-events.store'),
            $this->moderatorEventCreatePayload($this->submitPayload('CR016 indikator') + [
                'propose_featured' => '1',
            ], $this->moderator)
        )->assertRedirect();

        $after = app(CulturalEditorPendingInbox::class)->snapshot();
        $this->assertSame($before['total'] + 2, $after['total']);
        $this->assertSame(1, app(CulturalEditorPendingInbox::class)->countEventsPendingApproval());
        $this->assertSame(1, app(CulturalEditorPendingInbox::class)->countFeaturedProposals());

        $this->actingAs($this->editor)
            ->get(route('cultural-calendar.index'))
            ->assertOk()
            ->assertSee('data-kk-pending-total="2"', false);
    }

    public function test_saved_draft_can_still_be_submitted_from_edit(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => 'CR016 kasnije slanje',
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Pošalji na odobrenje', false);

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $this->assertTrue($entry->fresh()->isPendingApproval());
    }

    public function test_editor_direct_publish_flow_remains_available(): void
    {
        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('Sačuvaj nacrt', false)
            ->assertSee('Objavi događaj', false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->getContent();

        $this->assertStringContainsString('name="editor_action"', $html);

        $this->actingAs($this->editor)->post(
            route('cultural-event-entries.store'),
            $this->editorEventCreatePayload([
                'naslov' => 'CR016 urednicka objava',
                'category_id' => $this->category->id,
                'editor_action' => 'publish',
                'occurrences' => [$this->occurrenceRow()],
            ], $this->editor)
        )->assertRedirect();

        $entry = CulturalEventEntry::query()->where('naslov', 'CR016 urednicka objava')->firstOrFail();
        $this->assertTrue($entry->isPublished());
        $this->assertNull($entry->organizer_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function submitPayload(string $title): array
    {
        return [
            'naslov' => $title,
            'category_id' => $this->category->id,
            'moderator_action' => 'submit',
            'occurrences' => [$this->occurrenceRow()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function occurrenceRow(): array
    {
        return [
            'datum' => '2026-12-26',
            'cjelodnevno' => '1',
        ];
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
}
