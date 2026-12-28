<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventChangeProposal;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventChangeProposalApplicator;
use App\Services\CulturalEventDomain\EventChangeProposalLifecycle;
use App\Services\CulturalEventDomain\EventChangeProposalWriter;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceExpiryGuard;
use App\Services\CulturalEventDomain\OccurrenceGenerator;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalEventDomain\PendingEventRejectionEligibility;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr013OccurrenceExpiryGuardTest extends TestCase
{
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
        $this->assertSame('opstinakotor_digital_testing', DB::connection()->getDatabaseName());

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
            'naziv' => 'CR013 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('CR013 org');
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

    public function test_exact_expiry_instant_is_allowed_and_first_instant_after_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 18:00:00', config('app.timezone')));
        $entry = $this->editorDraft('Granica');

        $exact = app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-25',
            'vrijeme_od' => '16:00:00',
            'vrijeme_do' => '18:00:00',
        ]);
        $this->assertSame('18:00:00', $exact->vrijeme_do);

        $allDay = app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-25',
            'cjelodnevno' => true,
        ]);
        $this->assertTrue((bool) $allDay->cjelodnevno);

        $noEnd = app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-25',
            'vrijeme_od' => '10:00:00',
        ]);
        $this->assertNull($noEnd->vrijeme_do);

        Carbon::setTestNow(Carbon::parse('2026-12-25 18:00:01', config('app.timezone')));
        try {
            app(OccurrenceWriter::class)->create($entry->fresh(), [
                'datum' => '2026-12-25',
                'vrijeme_od' => '16:00:00',
                'vrijeme_do' => '18:00:00',
            ]);
            $this->fail('Istekli termin sa vremenom završetka mora biti odbijen.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }

        Carbon::setTestNow(Carbon::parse('2026-12-26 00:00:00', config('app.timezone')));
        foreach ([
            ['datum' => '2026-12-25', 'cjelodnevno' => true],
            ['datum' => '2026-12-25', 'vrijeme_od' => '10:00:00'],
        ] as $payload) {
            try {
                app(OccurrenceWriter::class)->create($entry->fresh(), $payload);
                $this->fail('Cjelodnevni termin i termin bez kraja ističu na kraju dana.');
            } catch (CulturalEventDomainException $e) {
                $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
            }
        }

        $this->assertSame(3, $entry->fresh()->occurrences()->count());
    }

    public function test_editor_and_moderator_http_reject_expired_create_and_allow_current_or_future(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $editorDraft = $this->editorDraft('HTTP urednik');
        $moderatorDraft = $this->moderatorDraft('HTTP moderator');

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $editorDraft))
            ->post(route('cultural-event-entries.occurrences.store', $editorDraft), [
                'datum' => '2026-12-24',
                'cjelodnevno' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('occurrence');
        $this->assertSame(0, $editorDraft->occurrences()->count());

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.edit', $moderatorDraft))
            ->post(route('cultural-moderator-events.occurrences.store', $moderatorDraft), [
                'datum' => '2026-12-25',
                'vrijeme_od' => '09:00',
                'vrijeme_do' => '11:00',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('occurrence');
        $this->assertSame(0, $moderatorDraft->occurrences()->count());

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.occurrences.store', $editorDraft), [
                'datum' => '2026-12-25',
                'vrijeme_od' => '12:00',
                'vrijeme_do' => '13:00',
            ])
            ->assertRedirect();
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.occurrences.store', $moderatorDraft), [
                'datum' => '2026-12-26',
                'cjelodnevno' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(1, $editorDraft->fresh()->occurrences()->count());
        $this->assertSame(1, $moderatorDraft->fresh()->occurrences()->count());
    }

    public function test_expired_occurrence_cannot_keep_expired_termin_but_draft_can_move_to_future(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $entry = $this->editorDraft('Pomjeranje');
        $occurrence = app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-26',
            'cjelodnevno' => true,
        ]);
        $occurrence->update(['datum' => '2026-12-20']);

        try {
            app(OccurrenceWriter::class)->update($occurrence->fresh(), [
                'datum' => '2026-12-20',
                'cjelodnevno' => true,
                'location_manual_name' => 'Nova sala',
            ]);
            $this->fail('Izmjena isteklog termina mora biti odbijena.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_KEEP_MESSAGE, $e->getMessage());
        }

        $moved = app(OccurrenceWriter::class)->update($occurrence->fresh(), [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $this->assertSame('2026-12-28', $moved->datum->toDateString());

        $future = app(OccurrenceWriter::class)->create($entry->fresh(), [
            'datum' => '2026-12-29',
            'cjelodnevno' => true,
        ]);
        try {
            app(OccurrenceWriter::class)->update($future, [
                'datum' => '2026-12-20',
                'cjelodnevno' => true,
            ]);
            $this->fail('Pomjeranje na istekli termin mora biti odbijeno.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::RESCHEDULE_EXPIRED_MESSAGE, $e->getMessage());
        }
        $this->assertSame('2026-12-29', $future->fresh()->datum->toDateString());
    }

    public function test_combined_form_and_generator_reject_whole_expired_set_without_partial_write(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.create'))
            ->post(route('cultural-event-entries.store'), $this->editorEventCreatePayload([
                'naslov' => 'Mjesoviti skup',
                'category_id' => $this->category->id,
                'occurrences' => [
                    ['datum' => '2026-12-26', 'cjelodnevno' => '1'],
                    ['datum' => '2026-12-24', 'cjelodnevno' => '1'],
                ],
            ], $this->editor))
            ->assertRedirect(route('cultural-event-entries.create'));
        $this->assertSame(0, CulturalEventEntry::query()->where('naslov', 'Mjesoviti skup')->count());
        $this->assertSame(0, CulturalOccurrence::query()->count());

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.create'))
            ->post(route('cultural-moderator-events.store'), $this->moderatorEventCreatePayload([
                'naslov' => 'Moderator mjesoviti',
                'category_id' => $this->category->id,
                'occurrences' => [
                    ['datum' => '2026-12-26', 'cjelodnevno' => '1'],
                    ['datum' => '2026-12-24', 'cjelodnevno' => '1'],
                ],
            ], $this->moderator))
            ->assertRedirect();
        $this->assertSame(0, CulturalEventEntry::query()->where('naslov', 'Moderator mjesoviti')->count());

        $entry = $this->editorDraft('Generator');
        try {
            app(OccurrenceGenerator::class)->preview([
                'recurrence_type' => 'daily',
                'start_date' => '2026-12-24',
                'count' => 3,
                'slots' => [['cjelodnevno' => true]],
            ], $entry);
            $this->fail('Generator preview sa isteklim terminom mora biti odbijen.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }

        $rows = app(OccurrenceGenerator::class)->preview([
            'recurrence_type' => 'daily',
            'start_date' => '2026-12-26',
            'count' => 2,
            'slots' => [['cjelodnevno' => true]],
        ], $entry);
        $rows[1]['datum'] = '2026-12-24';
        try {
            app(OccurrenceGenerator::class)->confirm($entry, $rows);
            $this->fail('Potvrda skupa sa isteklim redom mora odbiti cijelu operaciju.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }
        $this->assertSame(0, $entry->fresh()->occurrences()->count());
    }

    public function test_expiry_between_preview_and_confirm_or_form_view_and_write_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 17:59:00', config('app.timezone')));
        $entry = $this->editorDraft('Kasni upis');
        $rows = app(OccurrenceGenerator::class)->preview([
            'recurrence_type' => 'daily',
            'start_date' => '2026-12-25',
            'count' => 1,
            'slots' => [['vrijeme_od' => '17:00', 'vrijeme_do' => '18:00']],
        ], $entry);

        Carbon::setTestNow(Carbon::parse('2026-12-25 18:00:01', config('app.timezone')));
        try {
            app(OccurrenceGenerator::class)->confirm($entry, $rows);
            $this->fail('Istek između pregleda i potvrde mora odbiti upis.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }
        $this->assertSame(0, $entry->occurrences()->count());

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.occurrences.store', $entry), [
                'datum' => '2026-12-25',
                'vrijeme_od' => '17:00',
                'vrijeme_do' => '18:00',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('occurrence');
        $this->assertSame(0, $entry->fresh()->occurrences()->count());
    }

    public function test_submit_and_direct_publish_require_planned_current_or_upcoming_occurrence(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));

        $empty = $this->moderatorDraft('Bez termina');
        $this->assertSubmitRejected($empty, $this->moderator, 'cultural-moderator-events.submit');

        $expired = $this->moderatorDraft('Svi istekli');
        $this->insertHistorical($expired, ['datum' => '2026-12-20', 'cjelodnevno' => true]);
        $this->assertSubmitRejected($expired, $this->moderator, 'cultural-moderator-events.submit');

        $cancelled = $this->moderatorDraft('Svi otkazani');
        $cancelledOcc = app(OccurrenceWriter::class)->create($cancelled, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $cancelledOcc->update(['status' => CulturalOccurrence::STATUS_CANCELLED]);
        $this->assertSubmitRejected($cancelled, $this->moderator, 'cultural-moderator-events.submit');

        $postponed = $this->moderatorDraft('Samo odgodjeni');
        $postponedOcc = app(OccurrenceWriter::class)->create($postponed, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        app(OccurrenceLifecycle::class)->postpone($postponedOcc);
        $this->assertFalse($postponedOcc->fresh()->isExpiredAt(now()));
        $this->assertSubmitRejected($postponed, $this->moderator, 'cultural-moderator-events.submit');

        $mixed = $this->moderatorDraft('Istorija i buduci');
        $this->insertHistorical($mixed, ['datum' => '2026-12-20', 'cjelodnevno' => true]);
        app(OccurrenceWriter::class)->create($mixed, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.submit', $mixed))
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $mixed->fresh()->status);
        $this->assertSame(2, $mixed->fresh()->occurrences()->count());

        $directEmpty = $this->editorDraft('Objava prazan');
        $this->assertPublishRejected($directEmpty);

        $directExpired = $this->editorDraft('Objava istekli');
        $this->insertHistorical($directExpired, ['datum' => '2026-12-20', 'cjelodnevno' => true]);
        $this->assertPublishRejected($directExpired);

        $directCancelled = $this->editorDraft('Objava otkazani');
        $directCancelledOcc = app(OccurrenceWriter::class)->create($directCancelled, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $directCancelledOcc->update(['status' => CulturalOccurrence::STATUS_CANCELLED]);
        $this->assertPublishRejected($directCancelled);

        $directPostponed = $this->editorDraft('Objava odgodjeni');
        $directPostponedOcc = app(OccurrenceWriter::class)->create($directPostponed, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        app(OccurrenceLifecycle::class)->postpone($directPostponedOcc);
        $this->assertPublishRejected($directPostponed);

        $directMixed = $this->editorDraft('Objava mjesoviti');
        $historical = $this->insertHistorical($directMixed, ['datum' => '2026-12-20', 'cjelodnevno' => true]);
        app(OccurrenceWriter::class)->create($directMixed, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $directMixed))
            ->assertRedirect();
        $this->assertTrue($directMixed->fresh()->isPublished());
        $this->assertSame('2026-12-20', $historical->fresh()->datum->toDateString());
    }

    public function test_event_general_data_update_does_not_change_historical_occurrences(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $entry = $this->editorDraft('Opsti podaci');
        $historical = $this->insertHistorical($entry, [
            'datum' => '2026-12-20',
            'vrijeme_od' => '18:00:00',
            'vrijeme_do' => '20:00:00',
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->editor)
            ->put(route('cultural-event-entries.update', $entry), [
                'naslov' => 'Opsti podaci izmijenjeni',
                'category_id' => $this->category->id,
            ])
            ->assertRedirect();

        $this->assertSame('Opsti podaci izmijenjeni', $entry->fresh()->naslov);
        $this->assertSame('2026-12-20', $historical->fresh()->datum->toDateString());
        $this->assertSame('18:00:00', $historical->fresh()->vrijeme_od);
        $this->assertSame(2, $entry->fresh()->occurrences()->count());
    }

    public function test_reschedule_and_proposal_reject_expired_termin_and_recheck_on_approve(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $published = $this->publishedWithOrganizer('Objavljeni');
        $occurrence = $published->occurrences()->firstOrFail();

        try {
            app(OccurrenceLifecycle::class)->postponeWithNewTermin($occurrence, [
                'datum' => '2026-12-20',
                'cjelodnevno' => true,
            ], 'Kasni', $this->editor);
            $this->fail('Ponovno zakazivanje na istekli termin mora biti odbijeno.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::RESCHEDULE_EXPIRED_MESSAGE, $e->getMessage());
        }
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);

        $proposal = app(EventChangeProposalWriter::class)->createFromPublished($published, $this->moderator);
        try {
            app(EventChangeProposalWriter::class)->addOccurrenceOp($proposal, $this->moderator, [
                'datum' => '2026-12-20',
                'cjelodnevno' => true,
            ]);
            $this->fail('Predlog ne smije dodati istekli termin.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }

        $op = app(EventChangeProposalWriter::class)->addOccurrenceOp($proposal->fresh(), $this->moderator, [
            'datum' => '2026-12-26',
            'vrijeme_od' => '10:00:00',
            'vrijeme_do' => '12:00:00',
        ]);
        app(EventChangeProposalLifecycle::class)->submit($proposal->fresh(), $this->moderator);

        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:01', config('app.timezone')));
        app(EventChangeProposalLifecycle::class)->startReview($proposal->fresh(), $this->editor);
        try {
            app(EventChangeProposalApplicator::class)->approve($proposal->fresh(), $this->editor);
            $this->fail('Odobrenje predloga sa isteklim novim terminom mora biti odbijeno.');
        } catch (CulturalEventDomainException $e) {
            $this->assertSame(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, $e->getMessage());
        }
        $this->assertSame(CulturalEventChangeProposal::STATUS_PENDING_REVIEW, $proposal->fresh()->status);
        $this->assertSame(1, $published->fresh()->occurrences()->count());
        $this->assertNotNull($op->fresh());
    }

    public function test_cr012_pending_rules_remain_and_direct_http_cannot_bypass_guard(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $pending = $this->moderatorDraft('Pending CR012');
        app(OccurrenceWriter::class)->create($pending, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);
        $pending->occurrences()->firstOrFail()->update(['datum' => '2026-12-20']);
        $pending = $pending->fresh(['occurrences']);

        $this->assertTrue(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($pending));
        try {
            app(EventLifecycle::class)->approve($pending, $this->editor);
            $this->fail('CR-012 i dalje zabranjuje odobrenje isteklog pending događaja.');
        } catch (CulturalEventDomainException $e) {
            $this->assertNotSame('', $e->getMessage());
        }
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $pending->fresh()->status);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.occurrences.store', $this->editorDraft('Tudji')), [
                'datum' => '2026-12-28',
                'cjelodnevno' => '1',
            ])
            ->assertForbidden();

        $draft = $this->editorDraft('Direktni HTTP');
        $this->actingAs($this->editor)
            ->postJson(route('cultural-event-entries.occurrences.generate', $draft), [
                'recurrence_type' => 'daily',
                'start_date' => '2026-12-24',
                'count' => 1,
                'slots' => [['cjelodnevno' => true]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE);
    }

    public function test_ui_disables_past_dates_and_does_not_block_general_edit_for_historical_occurrences(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));
        $entry = $this->editorDraft('UI istorija');
        $this->insertHistorical($entry, ['datum' => '2026-12-20', 'cjelodnevno' => true]);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('data-kk-expiry-date', false)
            ->assertSee('Za objavu dodajte najmanje jedan termin koji je u toku ili predstoji.', false)
            ->assertDontSee(OccurrenceExpiryGuard::NO_PUBLISHABLE_MESSAGE, false)
            ->assertSee('Sačuvaj', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.create'))
            ->assertOk()
            ->assertSee('kkOccurrenceExpiry', false)
            ->assertSee(OccurrenceExpiryGuard::EXPIRED_TERMIN_MESSAGE, false);

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.create'))
            ->assertOk()
            ->assertSee('data-kk-expiry-date', false);
    }

    private function assertSubmitRejected(CulturalEventEntry $entry, User $actor, string $route): void
    {
        $this->actingAs($actor)
            ->from(route('cultural-moderator-events.edit', $entry))
            ->post(route($route, $entry))
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertTrue($entry->fresh()->isDraft());
    }

    private function assertPublishRejected(CulturalEventEntry $entry): void
    {
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.publish', $entry))
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertTrue($entry->fresh()->isDraft());
    }

    private function editorDraft(string $naslov): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
        ]);
    }

    private function moderatorDraft(string $naslov): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
    }

    private function publishedWithOrganizer(string $naslov): CulturalEventEntry
    {
        $entry = $this->moderatorDraft($naslov);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), $this->moderator);
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);

        return $entry->fresh(['occurrences']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertHistorical(CulturalEventEntry $entry, array $payload): CulturalOccurrence
    {
        return CulturalOccurrence::query()->create(array_merge([
            'event_entry_id' => $entry->id,
            'status' => CulturalOccurrence::STATUS_PLANNED,
            'cjelodnevno' => false,
        ], $payload));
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
}
