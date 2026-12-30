<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalManifestation;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventLifecycleMaintenance;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\FeaturedProposalService;
use App\Services\CulturalEventDomain\OccurrenceLifecycle;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Services\CulturalEventDomain\PendingEventRejectionEligibility;
use App\Services\CulturalManifestationDomain\ManifestationPeriodCalculator;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Support\CulturalEditorPendingInbox;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Cr012RejectExpiredPendingEventTest extends TestCase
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

        $this->assertSame(
            'opstinakotor_digital_testing',
            DB::connection()->getDatabaseName(),
            'CR-012 tests must run only against the isolated local testing database.'
        );

        $korisnikId = Role::where('name', 'korisnik')->firstOrFail()->id;
        $this->editor = User::factory()->create([
            'role_id' => Role::where('name', 'kk_admin')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->moderator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);

        $this->category = CulturalCategory::create([
            'naziv' => 'CR012 kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('CR012 Org');
        CulturalModeratorAuthorization::query()->updateOrCreate(
            ['user_id' => $this->moderator->id, 'organizer_id' => $this->organizer->id],
            [
                'status' => CulturalModeratorAuthorization::STATUS_ACTIVE,
                'source' => CulturalModeratorAuthorization::SOURCE_SUBSEQUENT,
                'activated_at' => now(),
                'removed_at' => null,
            ]
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_expired_pending_event_can_be_rejected_and_history_is_preserved(): void
    {
        $entry = $this->makeExpiredPending('Istekli');
        $occurrenceId = $entry->occurrences()->firstOrFail()->id;
        $reason = PendingEventRejectionEligibility::DEFAULT_EXPIRED_REASON;

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => $reason,
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry));

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Istorijski zapis – samo pregled', false)
            ->assertDontSee('istorijski zapis (read-only)', false);

        $entry->refresh();
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $entry->status);
        $this->assertSame($reason, $entry->rejection_reason);
        $this->assertSame($this->editor->id, (int) $entry->rejected_by);
        $this->assertNotNull($entry->rejected_at);
        $this->assertDatabaseHas('cultural_occurrences', ['id' => $occurrenceId, 'event_entry_id' => $entry->id]);
        $this->assertDatabaseHas('cultural_activity_records', [
            'event_type' => 'event.rejected',
            'target_id' => $entry->id,
        ]);
    }

    public function test_reject_requires_valid_reason(): void
    {
        $entry = $this->makeExpiredPending('Bez razloga');

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $entry))
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => '  ',
            ])
            ->assertRedirect(route('cultural-event-entries.edit', $entry))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $entry->fresh()->status);
    }

    public function test_expired_pending_hides_approve_and_return_and_shows_reject_form(): void
    {
        $entry = $this->makeExpiredPending('Pregled isteka');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', ['status' => CulturalEventEntry::STATUS_PENDING_APPROVAL]))
            ->assertOk()
            ->assertSee('Istekli termini', false)
            ->assertSee('Pregled', false)
            ->assertDontSee(route('cultural-event-entries.approve', $entry), false);

        $html = $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Održavanja su istekla. Objava više nije moguća.', false)
            ->assertSee('Razlog odbijanja', false)
            ->assertSee(PendingEventRejectionEligibility::DEFAULT_EXPIRED_REASON, false)
            ->assertSee('Odbij događaj', false)
            ->assertDontSee('Vrati na doradu', false)
            ->getContent();

        $this->assertStringNotContainsString('>Odobri<', $html);
        $this->assertStringNotContainsString('Istakni događaj', $html);
    }

    public function test_direct_http_cannot_approve_or_return_eligible_event_or_reject_ineligible(): void
    {
        $expired = $this->makeExpiredPending('HTTP istekli');
        $future = $this->makeFuturePending('HTTP buduci');

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $expired))
            ->post(route('cultural-event-entries.approve', $expired))
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $expired->fresh()->status);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $expired))
            ->post(route('cultural-event-entries.return', $expired), [
                'return_reason' => 'Ne smije vratiti',
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $expired->fresh()->status);

        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $future))
            ->post(route('cultural-event-entries.reject', $future), [
                'rejection_reason' => PendingEventRejectionEligibility::DEFAULT_EXPIRED_REASON,
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $future->fresh()->status);
    }

    public function test_future_or_in_progress_or_postponed_keeps_existing_actions(): void
    {
        $future = $this->makeFuturePending('Buduci');
        $inProgress = $this->makePendingWithOccurrence('U toku', [
            'datum' => now()->toDateString(),
            'vrijeme_od' => '00:00:00',
            'vrijeme_do' => '23:59:00',
            'cjelodnevno' => false,
        ]);
        $postponed = $this->makeExpiredPending('Odgodjen');
        $postponed->occurrences()->firstOrFail()->update(['status' => CulturalOccurrence::STATUS_POSTPONED]);

        foreach ([$future, $inProgress, $postponed->fresh(['occurrences'])] as $entry) {
            $this->assertFalse(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($entry->fresh(['occurrences'])));
            $this->actingAs($this->editor)
                ->get(route('cultural-event-entries.edit', $entry))
                ->assertOk()
                ->assertSee('Odobri', false)
                ->assertSee('Vrati na doradu', false)
                ->assertDontSee('Odbij događaj', false);
        }
    }

    public function test_all_cancelled_occurrences_are_eligible_with_adapted_copy(): void
    {
        $entry = $this->makeFuturePending('Svi otkazani');
        $entry->occurrences()->firstOrFail()->update(['status' => CulturalOccurrence::STATUS_CANCELLED]);
        $entry->load('occurrences');

        $this->assertTrue(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($entry));

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index'))
            ->assertOk()
            ->assertSee('Otkazani termini', false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Sva održavanja su otkazana. Objava više nije moguća.', false)
            ->assertSee(PendingEventRejectionEligibility::DEFAULT_ALL_CANCELLED_REASON, false)
            ->assertSee('Odbij događaj', false)
            ->assertDontSee('Vrati na doradu', false);
    }

    public function test_pending_event_without_occurrences_allows_return_but_not_approve_or_reject(): void
    {
        $entry = $this->makeFuturePending('Bez termina');
        $entry->occurrences()->delete();
        $entry->load('occurrences');

        $eligibility = app(PendingEventRejectionEligibility::class);
        $this->assertFalse($eligibility->isEligibleForRejection($entry));
        $this->assertFalse($eligibility->canApprove($entry));
        $this->assertTrue($eligibility->canReturnToDraft($entry));

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertSee('Vrati na doradu', false)
            ->assertDontSee('Odbij događaj', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry))
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $entry->fresh()->status);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => PendingEventRejectionEligibility::DEFAULT_EXPIRED_REASON,
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $entry->fresh()->status);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.return', $entry), [
                'return_reason' => 'Dodajte održavanje',
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $entry->fresh()->status);
    }

    public function test_expiry_uses_po_auto_02_without_waiting_for_cron(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 17:00:00', config('app.timezone')));

        $dateOnly = $this->makePendingWithOccurrence('Samo datum', [
            'datum' => '2026-12-25',
            'cjelodnevno' => true,
        ]);
        $ended = $this->makePendingWithOccurrence('Zavrseno vrijeme', [
            'datum' => '2026-12-25',
            'vrijeme_od' => '16:00:00',
            'vrijeme_do' => '17:59:59',
            'cjelodnevno' => false,
        ]);
        $exactEnd = $this->makePendingWithOccurrence('Tacan kraj', [
            'datum' => '2026-12-25',
            'vrijeme_od' => '16:00:00',
            'vrijeme_do' => '18:00:00',
            'cjelodnevno' => false,
        ]);
        $startWithoutEnd = $this->makePendingWithOccurrence('Pocetak bez kraja', [
            'datum' => '2026-12-25',
            'vrijeme_od' => '10:00:00',
            'cjelodnevno' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-25 18:00:00', config('app.timezone')));
        $this->assertFalse(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($dateOnly->fresh(['occurrences'])));
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $ended->occurrences()->firstOrFail()->status);
        $this->assertTrue(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($ended->fresh(['occurrences'])));
        $this->assertFalse(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($exactEnd->fresh(['occurrences'])));
        $this->assertFalse(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($startWithoutEnd->fresh(['occurrences'])));

        Carbon::setTestNow(Carbon::parse('2026-12-26 00:00:01', config('app.timezone')));
        $this->assertTrue(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($dateOnly->fresh(['occurrences'])));
        $this->assertTrue(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($startWithoutEnd->fresh(['occurrences'])));
    }

    public function test_mixed_past_and_future_occurrences_keep_existing_actions(): void
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Mjesoviti',
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(2)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(3)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), \Tests\Support\CulturalEventSubmitActor::forEntry($entry->fresh()));
        $entry->occurrences()->orderBy('id')->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
        ]);
        $entry = $entry->fresh(['occurrences']);

        $this->assertFalse(app(PendingEventRejectionEligibility::class)->isEligibleForRejection($entry->fresh(['occurrences'])));
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $entry))
            ->assertRedirect(route('cultural-event-entries.index'));
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $entry->fresh()->status);
    }

    public function test_moderator_sees_rejected_status_and_reason_but_cannot_reject(): void
    {
        $entry = $this->makeExpiredPending('Moderator pregled');
        app(EventLifecycle::class)->reject($entry, $this->editor, 'Istekao termin');

        $this->actingAs($this->moderator)
            ->get(route('cultural-moderator-events.edit', $entry))
            ->assertOk()
            ->assertSee('Odbijen', false)
            ->assertSee('Istekao termin', false)
            ->assertDontSee('Odbij događaj', false);

        $this->actingAs($this->moderator)
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => 'Moderator ne smije',
            ])
            ->assertForbidden();
    }

    public function test_rejected_event_is_terminal_and_hidden_from_public_portal_and_inbox(): void
    {
        $entry = $this->makeExpiredPending('Javno skriven');
        app(EventLifecycle::class)->reject($entry, $this->editor, 'Istekao');

        $this->assertSame(0, app(CulturalEditorPendingInbox::class)->countEventsPendingApproval());

        $this->actingAs($this->regularUser)
            ->get(route('cultural-calendar.show', $entry))
            ->assertNotFound();
        $this->get(route('cultural-calendar.archive'))
            ->assertOk()
            ->assertDontSee('Javno skriven', false);

        $this->expectException(CulturalEventDomainException::class);
        app(EventLifecycle::class)->approve($entry->fresh(), $this->editor);
    }

    public function test_rejected_event_cannot_be_changed_archived_or_reactivated(): void
    {
        $entry = $this->makeExpiredPending('Zakljucan');
        $occurrence = $entry->occurrences()->firstOrFail();
        app(EventLifecycle::class)->reject($entry, $this->editor, 'Istekao');

        try {
            app(EventWriter::class)->updateContent($entry->fresh(), $this->editor, ['naslov' => 'Novo']);
            $this->fail('Rejected content must stay frozen.');
        } catch (CulturalEventDomainException) {
        }

        try {
            app(OccurrenceLifecycle::class)->cancel($occurrence->fresh(), 'Ne', $this->editor);
            $this->fail('Rejected occurrence must stay frozen.');
        } catch (CulturalEventDomainException) {
        }

        $this->assertNull(app(OccurrenceLifecycle::class)->finishIfExpiredAt($occurrence->fresh(), now()->addDay()));
        $this->assertSame(CulturalOccurrence::STATUS_PLANNED, $occurrence->fresh()->status);

        try {
            app(EventLifecycle::class)->archiveIfEligible($entry->fresh());
            $this->fail('Rejected event must not auto-archive.');
        } catch (CulturalEventDomainException) {
        }

        app(EventLifecycleMaintenance::class)->process(now()->addDays(2));
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $entry->fresh()->status);

        $this->actingAs($this->editor)
            ->delete(route('cultural-event-entries.destroy', $entry))
            ->assertRedirect();
        $this->assertDatabaseHas('cultural_event_entries', ['id' => $entry->id, 'status' => CulturalEventEntry::STATUS_REJECTED]);
    }

    public function test_featuring_is_blocked_and_pending_proposal_is_not_counted(): void
    {
        $entry = $this->makeExpiredPending('CR012 featuring expired');
        $entry->update([
            'featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING,
            'featured_proposal_desired' => true,
            'featured_proposed_by' => $this->moderator->id,
            'featured_proposed_at' => now(),
        ]);

        $this->assertSame(0, app(CulturalEditorPendingInbox::class)->countFeaturedProposals());

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index', [
                'featured_proposal_status' => CulturalEventEntry::FEATURED_PROPOSAL_PENDING,
            ]))
            ->assertOk()
            ->assertDontSee('CR012 featuring expired', false);

        try {
            app(EventWriter::class)->updateContent($entry->fresh(), $this->editor, ['featured' => true]);
            $this->fail('Featuring must be blocked.');
        } catch (CulturalEventDomainException) {
        }

        try {
            app(FeaturedProposalService::class)->accept($entry->fresh(), $this->editor);
            $this->fail('Featured proposal decision must be blocked.');
        } catch (CulturalEventDomainException) {
        }

        $this->assertSame(CulturalEventEntry::FEATURED_PROPOSAL_PENDING, $entry->fresh()->featured_proposal_status);
        $this->assertFalse((bool) $entry->fresh()->featured);
    }

    public function test_rejected_event_keeps_manifestation_link_but_cannot_be_newly_linked(): void
    {
        $manifestation = CulturalManifestation::create([
            'naziv' => 'CR012 MF',
            'status' => CulturalManifestation::STATUS_DRAFT,
            'organizer_id' => $this->organizer->id,
            'created_by' => $this->editor->id,
            'last_modified_by' => $this->editor->id,
        ]);
        $entry = $this->makeExpiredPending('Vezani');
        $entry->update(['manifestation_id' => $manifestation->id]);

        app(EventLifecycle::class)->reject($entry->fresh(), $this->editor, 'Istekao');
        $this->assertSame($manifestation->id, (int) $entry->fresh()->manifestation_id);
        $this->assertSame(CulturalManifestation::STATUS_DRAFT, $manifestation->fresh()->status);

        $period = app(ManifestationPeriodCalculator::class)->calculate($manifestation->fresh());
        $this->assertNull($period);

        $other = $this->makeExpiredPending('Novi link');
        app(EventLifecycle::class)->reject($other, $this->editor, 'Istekao');

        $this->expectException(CulturalEventDomainException::class);
        app(ManifestationWriter::class)->linkEvent($manifestation->fresh(), $other->id, $this->editor);
    }

    public function test_moderator_and_regular_user_cannot_reject(): void
    {
        $entry = $this->makeExpiredPending('Zabrana');

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => 'Ne',
            ])
            ->assertForbidden();

        $this->actingAs($this->moderator)
            ->post(route('cultural-event-entries.reject', $entry), [
                'rejection_reason' => 'Ne',
            ])
            ->assertForbidden();
    }

    public function test_published_cancelled_and_archived_rules_remain_unchanged(): void
    {
        $published = $this->makeFuturePending('Objavljeni');
        app(EventLifecycle::class)->approve($published, $this->editor);
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $published->fresh()->status);

        app(EventLifecycle::class)->cancel($published->fresh(), $this->editor, 'Otkaz');
        $this->assertSame(CulturalEventEntry::STATUS_CANCELLED, $published->fresh()->status);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.reject', $published), [
                'rejection_reason' => 'Ne smije',
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_CANCELLED, $published->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $occurrence
     */
    private function makePendingWithOccurrence(string $naslov, array $occurrence): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, $occurrence);
        app(EventLifecycle::class)->submitForApproval($entry->fresh(), \Tests\Support\CulturalEventSubmitActor::forEntry($entry->fresh()));

        return $entry->fresh(['occurrences']);
    }

    private function makeExpiredPending(string $naslov): CulturalEventEntry
    {
        $entry = $this->makePendingWithOccurrence($naslov, [
            'datum' => now()->addDays(5)->toDateString(),
            'cjelodnevno' => true,
        ]);
        $entry->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(2)->toDateString(),
        ]);

        return $entry->fresh(['occurrences']);
    }

    private function makeFuturePending(string $naslov): CulturalEventEntry
    {
        return $this->makePendingWithOccurrence($naslov, [
            'datum' => now()->addDays(5)->toDateString(),
            'cjelodnevno' => true,
        ]);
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
