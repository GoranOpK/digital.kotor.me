<?php

namespace Tests\Feature;

use App\Exceptions\CulturalEventDomainException;
use App\Models\CulturalActivityRecord;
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
use App\Services\CulturalManifestationDomain\ManifestationLifecycle;
use App\Services\CulturalManifestationDomain\ManifestationWriter;
use App\Support\CulturalOrganizerContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KkAuthMfSubmitAuthorizationTest extends TestCase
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
            'naziv' => 'KK-AUTH-MF kategorija',
            'status' => CulturalCategory::STATUS_ACTIVE,
        ]);
        $this->organizer = $this->makeOrganizer('KK-AUTH-MF org');
        $this->otherOrganizer = $this->makeOrganizer('KK-AUTH-MF drugi org');
        $this->grant($this->moderator, $this->organizer, CulturalModeratorAuthorization::STATUS_ACTIVE);
        $this->grant($this->otherModerator, $this->otherOrganizer, CulturalModeratorAuthorization::STATUS_ACTIVE);
        $this->grant($this->inactiveModerator, $this->organizer, CulturalModeratorAuthorization::STATUS_REMOVED);
        CulturalOrganizerContext::set($this->moderator, $this->organizer->id);
        CulturalOrganizerContext::set($this->otherModerator, $this->otherOrganizer->id);
    }

    public function test_editor_does_not_see_submit_action_on_list_or_edit(): void
    {
        $manifestation = $this->readyModeratorDraft('Urednik ne vidi slanje MF');

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.index'))
            ->assertOk()
            ->assertSee($manifestation->naziv, false)
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee(route('cultural-manifestations.submit', $manifestation), false);

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $manifestation))
            ->assertOk()
            ->assertDontSee('Pošalji na odobrenje', false)
            ->assertDontSee(route('cultural-manifestations.submit', $manifestation), false);
    }

    public function test_direct_editor_http_cannot_submit_moderator_draft(): void
    {
        $manifestation = $this->readyModeratorDraft('Direktan urednicki HTTP MF');
        $before = $this->snapshot($manifestation);

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.submit', $manifestation))
            ->assertForbidden();

        $this->assertUnchanged($manifestation, $before);
    }

    public function test_authorized_moderator_can_submit_own_organizer_draft(): void
    {
        $manifestation = $this->readyModeratorDraft('Ovlasceni moderator MF');

        $this->actingAs($this->moderator)
            ->post(route('cultural-moderator-manifestations.submit', $manifestation))
            ->assertRedirect(route('cultural-moderator-manifestations.edit', $manifestation));

        $manifestation->refresh();
        $this->assertSame(CulturalManifestation::STATUS_PENDING_APPROVAL, $manifestation->status);
        $this->assertNotNull($manifestation->first_submitted_at);
        $this->assertSame(1, CulturalActivityRecord::query()->where('event_type', 'mf.submit')->where('target_id', $manifestation->id)->count());
    }

    public function test_other_moderator_inactive_moderator_and_regular_user_cannot_submit(): void
    {
        $manifestation = $this->readyModeratorDraft('Tudji nacrt MF');
        $before = $this->snapshot($manifestation);

        $this->actingAs($this->otherModerator)
            ->post(route('cultural-moderator-manifestations.submit', $manifestation))
            ->assertForbidden();
        $this->assertUnchanged($manifestation, $before);

        $this->actingAs($this->inactiveModerator)
            ->post(route('cultural-moderator-manifestations.submit', $manifestation))
            ->assertForbidden();
        $this->assertUnchanged($manifestation, $before);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-moderator-manifestations.submit', $manifestation))
            ->assertForbidden();
        $this->assertUnchanged($manifestation, $before);

        $this->actingAs($this->regularUser)
            ->post(route('cultural-manifestations.submit', $manifestation))
            ->assertForbidden();
        $this->assertUnchanged($manifestation, $before);
    }

    public function test_domain_rejects_editor_and_unauthorized_actors_without_writes(): void
    {
        $manifestation = $this->readyModeratorDraft('Domenska zastita MF');
        $before = $this->snapshot($manifestation);
        $lifecycle = app(ManifestationLifecycle::class);

        foreach ([$this->editor, $this->otherModerator, $this->inactiveModerator, $this->regularUser] as $actor) {
            try {
                $lifecycle->submitForApproval($manifestation->fresh(), $actor);
                $this->fail('Expected unauthorized submit to be rejected.');
            } catch (CulturalEventDomainException $e) {
                $this->assertSame(
                    'Samo Moderator sa aktivnim ovlašćenjem za organizatora može poslati manifestaciju na odobrenje.',
                    $e->getMessage()
                );
            }
            $this->assertUnchanged($manifestation, $before);
        }
    }

    public function test_editor_direct_publish_and_pending_decisions_remain_available(): void
    {
        $publishedEvent = $this->makePublishedEvent('Direktna objava DG');
        $direct = app(ManifestationWriter::class)->createDraft($this->editor, [
            'naziv' => 'Direktna objava MF',
            'event_entry_ids' => [$publishedEvent->id],
        ]);

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $direct))
            ->assertOk()
            ->assertSee('Objavi', false)
            ->assertDontSee('Pošalji na odobrenje', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.publish', $direct))
            ->assertRedirect();
        $this->assertTrue($direct->fresh()->isPublished());

        $pendingEvent = $this->makePublishedEvent('Odluka urednika DG');
        $pending = app(ManifestationWriter::class)->createDraft($this->moderator, [
            'naziv' => 'Odluka urednika MF',
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$pendingEvent->id],
        ]);
        app(ManifestationLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.return', $pending))
            ->assertRedirect();
        $this->assertSame(CulturalManifestation::STATUS_RETURNED_FOR_REVISION, $pending->fresh()->status);

        app(ManifestationLifecycle::class)->submitForApproval($pending->fresh(), $this->moderator);
        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.publish', $pending))
            ->assertRedirect();
        $this->assertSame(CulturalManifestation::STATUS_PUBLISHED, $pending->fresh()->status);
    }

    public function test_cr005_period_consistency_still_blocks_authorized_submit(): void
    {
        $event = $this->makeDraftEvent('Neusklađeni DG', '2027-07-15');
        $manifestation = app(ManifestationWriter::class)->createDraft($this->moderator, [
            'naziv' => 'Neusklađena MF',
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$event->id],
            'period_start' => '2027-06-01',
            'period_end' => '2027-06-30',
        ]);
        $before = $this->snapshot($manifestation);

        $this->actingAs($this->moderator)
            ->from(route('cultural-moderator-manifestations.edit', $manifestation))
            ->post(route('cultural-moderator-manifestations.submit', $manifestation))
            ->assertRedirect()
            ->assertSessionHasErrors('domain');

        $this->assertUnchanged($manifestation, $before);
    }

    public function test_editor_created_with_organizer_still_uses_direct_publish(): void
    {
        $publishedEvent = $this->makePublishedEvent('Editor org DG');
        $manifestation = app(ManifestationWriter::class)->createDraft($this->editor, [
            'naziv' => 'Urednicka MF sa organizatorom',
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$publishedEvent->id],
        ]);

        $this->assertTrue($manifestation->isEditorCreated());
        $this->assertSame($this->organizer->id, $manifestation->organizer_id);

        $this->actingAs($this->editor)
            ->get(route('cultural-manifestations.edit', $manifestation))
            ->assertOk()
            ->assertSee('Objavi', false)
            ->assertDontSee('Pošalji na odobrenje', false);

        $this->actingAs($this->editor)
            ->post(route('cultural-manifestations.publish', $manifestation))
            ->assertRedirect();
        $this->assertTrue($manifestation->fresh()->isPublished());
    }

    /**
     * @return array{status: string, naziv: string, organizer_id: mixed, first_submitted_at: mixed, activity: int}
     */
    private function snapshot(CulturalManifestation $manifestation): array
    {
        $fresh = $manifestation->fresh();

        return [
            'status' => $fresh->status,
            'naziv' => (string) $fresh->naziv,
            'organizer_id' => $fresh->organizer_id,
            'first_submitted_at' => $fresh->first_submitted_at,
            'activity' => CulturalActivityRecord::query()->count(),
        ];
    }

    /**
     * @param  array{status: string, naziv: string, organizer_id: mixed, first_submitted_at: mixed, activity: int}  $before
     */
    private function assertUnchanged(CulturalManifestation $manifestation, array $before): void
    {
        $fresh = $manifestation->fresh();
        $this->assertSame($before['status'], $fresh->status);
        $this->assertSame($before['naziv'], $fresh->naziv);
        $this->assertSame($before['organizer_id'], $fresh->organizer_id);
        $this->assertEquals($before['first_submitted_at'], $fresh->first_submitted_at);
        $this->assertSame($before['activity'], CulturalActivityRecord::query()->count());
        $this->assertSame(CulturalManifestation::STATUS_DRAFT, $fresh->status);
    }

    private function readyModeratorDraft(string $naziv): CulturalManifestation
    {
        $event = $this->makeDraftEvent($naziv.' DG');

        return app(ManifestationWriter::class)->createDraft($this->moderator, [
            'naziv' => $naziv,
            'organizer_id' => $this->organizer->id,
            'event_entry_ids' => [$event->id],
        ]);
    }

    private function makeDraftEvent(string $naslov, ?string $date = null): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
            'organizer_id' => $this->organizer->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => $date ?? now()->addDays(8)->toDateString(),
            'cjelodnevno' => true,
        ]);

        return $entry->fresh();
    }

    private function makePublishedEvent(string $naslov): CulturalEventEntry
    {
        $entry = app(EventWriter::class)->createDraft($this->editor, [
            'naslov' => $naslov,
            'category_id' => $this->category->id,
        ]);
        app(OccurrenceWriter::class)->create($entry, [
            'datum' => now()->addDays(8)->toDateString(),
            'cjelodnevno' => true,
        ]);
        app(EventLifecycle::class)->publishDirectly($entry->fresh(), $this->editor);

        return $entry->fresh();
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
