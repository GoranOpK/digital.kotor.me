<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalActivityRecord;
use App\Models\CulturalCategory;
use App\Models\CulturalEventEntry;
use App\Models\CulturalModeratorAuthorization;
use App\Models\CulturalOccurrence;
use App\Models\CulturalOrganizer;
use App\Models\CulturalOrganizerCreationRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CulturalEventDomain\EventLifecycle;
use App\Services\CulturalEventDomain\EventWriter;
use App\Services\CulturalEventDomain\OccurrenceWriter;
use App\Support\CulturalOrganizerContext;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KkAuthEditorSubmitAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private User $moderator;

    private User $otherModerator;

    private User $inactiveModerator;

    private User $regularUser;

    private CulturalCategory $category;

    private CulturalOrganizer $organizer;

    private CulturalOrganizer $otherOrganizer;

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
        $this->otherModerator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->inactiveModerator = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);
        $this->regularUser = User::factory()->create([
            'role_id' => $korisnikId,
            'activation_status' => 'active',
        ]);

        $this->category = CulturalCategory::create([
            'naziv' => 'KK-AUTH kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('KK-AUTH org');
        $this->otherOrganizer = $this->makeOrganizer('KK-AUTH drugi org');
        $this->grant($this->moderator, $this->organizer, CulturalModeratorAuthorization::STATUS_ACTIVE);
        $this->grant($this->otherModerator, $this->otherOrganizer, CulturalModeratorAuthorization::STATUS_ACTIVE);
        $this->grant($this->inactiveModerator, $this->organizer, CulturalModeratorAuthorization::STATUS_REMOVED);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        CulturalOrganizerContext::set($this->otherModerator, $this->otherOrganizer->id);
    }

    public function test_editor_does_not_see_submit_action_on_list_or_edit(): void
    {
        $entry = $this->readyModeratorDraft('Urednik ne vidi slanje');

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.index'))
            ->assertOk()
            ->assertSee($entry->naslov, false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee(route('cultural-event-entries.submit', $entry), false);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $entry))
            ->assertOk()
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee(route('cultural-event-entries.submit', $entry), false);
    }

    public function test_direct_editor_http_cannot_submit_moderator_draft(): void
    {
        $entry = $this->readyModeratorDraft('Direktan urednicki HTTP');
        $before = $this->snapshot($entry);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.submit', $entry))
            ->assertForbidden();

        $this->assertUnchanged($entry, $before);
    }

    public function test_authorized_moderator_can_submit_own_organizer_draft(): void
    {
        $entry = $this->readyModeratorDraft('Ovlasceni moderator');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertRedirect(route('cultural-moderator-events.edit', $entry));

        $entry->refresh();
        $this->assertSame(CulturalEventEntry::STATUS_PENDING_APPROVAL, $entry->status);
        $this->assertNotNull($entry->first_submitted_at);
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'event.submit')->where('target_id', $entry->id)->count());
    }

    public function test_other_moderator_inactive_moderator_and_regular_user_cannot_submit(): void
    {
        $entry = $this->readyModeratorDraft('Tudji nacrt');
        $before = $this->snapshot($entry);

        $this->actingAs($this->otherModerator)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertForbidden();
        $this->assertUnchanged($entry, $before);

        $this->actingAs($this->inactiveModerator)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertForbidden();
        $this->assertUnchanged($entry, $before);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-moderator-events.submit', $entry))
            ->assertForbidden();
        $this->assertUnchanged($entry, $before);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-event-entries.submit', $entry))
            ->assertForbidden();
        $this->assertUnchanged($entry, $before);
    }

    public function test_domain_rejects_editor_and_unauthorized_actors_without_writes(): void
    {
        $entry = $this->readyModeratorDraft('Domenska zastita');
        $before = $this->snapshot($entry);
        $lifecycle = app(EventLifecycle::class);

        foreach ([$this->editor, $this->otherModerator, $this->inactiveModerator, $this->regularUser] as $actor) {
            try {
                $lifecycle->submitForApproval($entry->fresh(), $actor);
                $this->fail('Expected unauthorized submit to be rejected.');
            } catch (CulturalEventDomainException $e) {
                $this->assertSame(
                    'Samo Moderator sa aktivnim ovlašćenjem za organizatora može poslati događaj na odobrenje.',
                    $e->getMessage()
                );
            }
            $this->assertUnchanged($entry, $before);
        }
    }

    public function test_editor_direct_publish_and_pending_decisions_remain_available(): void
    {
        $direct = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Direktna objava',
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($direct, [
            'datum' => now()->addDays(6)->toDateString(),
            'cjelodnevno' => true,
        ]);

        $this->actingAs($this->editor)
            ->get(route('cultural-event-entries.edit', $direct))
            ->assertOk()
            ->assertSee('Objavi', false)
            ->assertDontSee('Pošalji na odobrenje', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.publish', $direct))
            ->assertRedirect();
        $this->assertTrue($direct->fresh()->isPublished());

        $pending = $this->readyModeratorDraft('Odluka urednika');
        app(EventLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);

        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.return', $pending), [
                'return_reason' => 'Doradi opis',
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $pending->fresh()->status);

        app(EventLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.approve', $pending))
            ->assertRedirect(route('cultural-event-entries.index'));
        $this->assertSame(CulturalEventEntry::STATUS_PUBLISHED, $pending->fresh()->status);

        $rejectable = $this->readyModeratorDraft('Odbijanje');
        app(EventLifecycle::class)->submitForApproval($rejectable->fresh(), $this->moderator);
        $rejectable->occurrences()->firstOrFail()->update([
            'datum' => now()->subDays(3)->toDateString(),
        ]);
        $this->actingAs($this->editor)
            ->post(route('cultural-event-entries.reject', $rejectable), [
                'rejection_reason' => 'Vrijeme održavanja događaja je isteklo.',
            ])
            ->assertRedirect();
        $this->assertSame(CulturalEventEntry::STATUS_REJECTED, $rejectable->fresh()->status);
    }

    public function test_cr013_expiry_bans_remain_in_force(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', config('app.timezone')));

        $expired = $this->moderatorDraft('Istekli termin');
        $expiredOcc = app(OccurrenceWriter::class)->create($expired, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $expiredOcc->update(['datum' => '2026-12-20']);

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-events.edit', $expired))
            ->post(route('cultural-moderator-events.submit', $expired))
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $expired->fresh()->status);

        $directExpired = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => 'Objava istekli',
            'category_id' => $this->category->id,
        ]);
        $directExpiredOcc = app(OccurrenceWriter::class)->create($directExpired, [
            'datum' => '2026-12-28',
            'cjelodnevno' => true,
        ]);
        $directExpiredOcc->update(['datum' => '2026-12-20']);
        $this->actingAs($this->editor)
            ->from(route('cultural-event-entries.edit', $directExpired))
            ->post(route('cultural-event-entries.publish', $directExpired))
            ->assertRedirect()
            ->assertSessionHasErrors('domain');
        $this->assertTrue($directExpired->fresh()->isDraft());
    }

    /**
     * @return array{status: string, naslov: string, first_submitted_at: mixed, activity: int}
     */
    private function snapshot(CulturalEventEntry $entry): array
    {
        $fresh = $entry->fresh();

        return [
            'status' => $fresh->status,
            'naslov' => (string) $fresh->naslov,
            'first_submitted_at' => $fresh->first_submitted_at,
            'activity' => CulturalActivityRecord::query()->count(),
        ];
    }

    /**
     * @param  array{status: string, naslov: string, first_submitted_at: mixed, activity: int}  $before
     */
    private function assertUnchanged(CulturalEventEntry $entry, array $before): void
    {
        $fresh = $entry->fresh();
        $this->assertSame($before['status'], $fresh->status);
        $this->assertSame($before['naslov'], $fresh->naslov);
        $this->assertEquals($before['first_submitted_at'], $fresh->first_submitted_at);
        $this->assertSame($before['activity'], CulturalActivityRecord::query()->count());
        $this->assertSame(CulturalEventEntry::STATUS_DRAFT, $fresh->status);
    }

    private function readyModeratorDraft(string $naslov): CulturalEventEntry
    {
        $entry = $this->moderatorDraft($naslov);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(8)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }

    private function moderatorDraft(string $naslov): CulturalEventEntry
    {
        return app(EventWriter::class)->createDraft($this->moderator, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
    }

    private function grant(User $user, CulturalOrganizer $organizer, string $status): void
    {
        CulturalModeratorAuthorization::query()->create([
            'user_id' => $user->id,
            'organizer_id' => $organizer->id,
            'status' => $status,
            'source' => CulturalModeratorAuthorization::SOURCE_INITIAL,
            'activated_at' => now(),
            'removed_at' => $status === CulturalModeratorAuthorization::STATUS_REMOVED ? now() : null,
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
