<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationComplaint;
use App\Models\ApplicationCompletenessAssessment;
use App\Models\CanonicalAdministrativeEvent;
use App\Models\CanonicalApplicantForm;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalFormalDecision;
use App\Models\CanonicalInvestmentPlan;
use App\Models\CanonicalOutcome;
use App\Models\CanonicalPredlog;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\CommissionMemberReplacement;
use App\Models\CommissionSession;
use App\Models\CommissionSessionAttendance;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Models\MmspDecisionDocument;
use App\Models\FinalApplicationClaim;
use App\Models\Role;
use App\Models\UpNumber;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\Commission\CanonicalCommissionAdministrationService;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance;
use App\Services\Competitions\Commission\CanonicalCommissionMembershipService;
use App\Services\Competitions\Commission\CanonicalCommissionSessionService;
use App\Services\Competitions\ComplaintService;
use App\Services\Competitions\CompletenessAssessmentService;
use App\Services\Competitions\MmspDecisionDocumentStore;
use App\Services\Competitions\Decision\CanonicalCloseService;
use App\Services\Competitions\Decision\CanonicalFormalDecisionService;
use App\Services\Competitions\Decision\CanonicalResultPublicationService;
use App\Services\Competitions\Decision\CanonicalSecretariatHandoffService;
use App\Services\Competitions\Outcome\CanonicalOutcomeService;
use App\Services\Competitions\Outcome\CanonicalPredlogService;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalLegalForm;
use App\Support\CanonicalSubsidyType as SubsidyType;
use App\Support\CommissionProfileConfig;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Kn\Concerns\BuildsCanonicalCommission;
use Tests\TestCase;

class MmspCommissionAdministrationTest extends TestCase
{
    use BuildsCanonicalCommission;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
    }

    public function test_existing_account_password_is_not_changed_and_category_stays_null(): void
    {
        $admin = $this->admin();
        $existing = User::factory()->create([
            'email' => 'postojeci.'.uniqid().'@kotor.me',
            'password' => 'stara-lozinka',
            'role_id' => Role::where('name', 'komisija')->firstOrFail()->id,
            'activation_status' => 'active',
        ]);
        $payload = $this->payload();
        $payload['members'][0]['email'] = $existing->email;
        $payload['members'][0]['password'] = 'nova-lozinka-12';

        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $payload)
            ->assertSessionHasNoErrors();

        $existing->refresh();
        $this->assertTrue(Hash::check('stara-lozinka', $existing->password));
        $this->assertFalse(Hash::check('nova-lozinka-12', $existing->password));

        $commission = Commission::query()->latest('id')->firstOrFail();
        $this->assertTrue($commission->activeMembers->every(
            fn (CommissionMember $member) => $member->external_category === null && $member->appointment_reference === null
        ));
        $this->assertNull(app(CanonicalCommissionGovernance::class)->structuralCompletenessBlockReason($commission));
    }

    public function test_each_role_can_be_replaced_before_scoring_and_a_failed_second_step_rolls_back(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $this->payload($competition))
            ->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $roles = [
            CanonicalCommissionGovernance::ROLE_PREDSJEDNIK,
            CanonicalCommissionGovernance::ROLE_SEKRETAR,
            CanonicalCommissionGovernance::ROLE_SPOLJASNJI,
        ];

        foreach ($roles as $role) {
            $original = $commission->activeMembers()->where('canonical_seat', $role)->firstOrFail();
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($original))
                ->assertSessionHasNoErrors();

            $original->refresh();
            $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $this->assertSame('inactive', $original->status);
            $this->assertSame($role, $substitute->canonical_seat);
            $this->assertSame((int) $original->canonical_seat_no, (int) $substitute->canonical_seat_no);
            $this->assertNull($substitute->appointment_reference);
            $this->assertNull($substitute->appointed_at);
            $this->assertSame(
                $role === CanonicalCommissionGovernance::ROLE_PREDSJEDNIK ? 'predsjednik' : 'clan',
                $substitute->position
            );
            $this->assertSame(0, CommissionMemberReplacement::query()->count());
            $this->assertSame($substitute->id, $original->replaced_by_member_id);
            $this->assertSame(3, $commission->activeMembers()->count());

            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHasNoErrors();
            $this->assertNull(CommissionMember::query()->find($substitute->id));
            $this->assertSame('active', $original->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());
            $commission->refresh();
        }

        $president = $commission->activeMembers()->where('canonical_seat', CanonicalCommissionGovernance::ROLE_PREDSJEDNIK)->firstOrFail();
        $secretary = $commission->activeMembers()->where('canonical_seat', CanonicalCommissionGovernance::ROLE_SEKRETAR)->firstOrFail();
        $this->actingAs($admin)
            ->from(route('admin.commissions.edit', $commission))
            ->post(route('admin.commissions.members.add', $commission), [
                'member_type' => 'zamjenski',
                'position' => 'clan',
                'name' => 'Isti korisnik',
                'email' => $secretary->user->email,
                'replaces_member_number' => $president->canonical_seat_no,
            ])
            ->assertSessionHasErrors('error');
        $this->assertSame('active', $president->fresh()->status);
        $this->assertSame(0, CommissionMemberReplacement::query()->count());
        $this->assertSame(3, $commission->members()->count());

        $triggered = CarbonImmutable::parse('2026-09-01 10:00:00', 'Europe/Belgrade');
        $formal = app(CanonicalCommissionMembershipService::class)->vacate($president->fresh(), 'inactive', $triggered, $admin);
        $this->assertTrue($formal->succeeded, (string) $formal->error);
        $vacancy = CommissionMemberReplacement::query()->where('vacated_member_id', $president->id)->firstOrFail();
        $this->assertNull($vacancy->replacement_member_id);
        $this->assertSame(
            '2026-09-16 10:00:00',
            $vacancy->due_at->timezone('Europe/Belgrade')->format('Y-m-d H:i:s')
        );
    }

    public function test_replacement_during_scoring_keeps_completed_seat_score_and_restores_the_regular_member(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $this->payload($competition))
            ->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $admin->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Plan',
            'founder_name' => 'Podnosilac',
            'submitted_at' => now(),
            'redni_broj' => 1,
        ]);
        $president = $commission->activeMembers()->where('canonical_seat', CanonicalCommissionGovernance::ROLE_PREDSJEDNIK)->firstOrFail();
        $score = EvaluationScore::query()->create([
            'application_id' => $application->id,
            'commission_member_id' => $president->id,
            'canonical_seat_no' => $president->canonical_seat_no,
            'completed_at' => now(),
            'documents_complete' => true,
            'criterion_1' => 1,
        ]);

        $secretary = $commission->activeMembers()->where('canonical_seat', CanonicalCommissionGovernance::ROLE_SEKRETAR)->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($secretary, 'Sekretar zamjena'))
            ->assertSessionHasNoErrors();
        $this->assertSame($president->id, $score->fresh()->commission_member_id);
        $this->assertSame('active', $president->fresh()->status);
        $this->assertTrue(EvaluationScore::query()
            ->where('application_id', $application->id)
            ->where('canonical_seat_no', $president->canonical_seat_no)
            ->whereNotNull('completed_at')
            ->exists());

        $secretarySubstitute = $commission->members()->where('is_substitute', true)->firstOrFail();
        $secretarySubstitute->evaluationScores()->create([
            'application_id' => $application->id,
            'canonical_seat_no' => $secretarySubstitute->canonical_seat_no,
            'completed_at' => now(),
            'documents_complete' => true,
            'criterion_1' => 1,
        ]);
        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $secretarySubstitute))
            ->assertRedirect(route('admin.commissions.show', $commission))
            ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
        $this->assertSame('inactive', $secretarySubstitute->fresh()->status);
        $this->assertSame('active', $secretary->fresh()->status);
        $this->assertNull($secretary->fresh()->replaced_by_member_id);
        $this->assertSame(1, $secretarySubstitute->evaluationScores()->count());
        $this->assertSame(0, CommissionMemberReplacement::query()->count());
    }

    public function test_substitute_follows_the_same_timing_limits_as_youth_without_starting_the_fifteen_day_clock(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-10 10:00:00', 'Europe/Belgrade'));
        try {
            $admin = $this->admin();
            $competition = Competition::create([
                'title' => 'Poziv vremenski rok '.uniqid(),
                'description' => 'Opis',
                'type' => 'preduzetnici_mikro_mala_i_srednja_preduzeca',
                'status' => 'draft',
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-21',
                'published_at' => '2026-08-01 09:00:00',
                'deadline_days' => 20,
                'year' => 2026,
                'call_number' => 1,
                'available_funds' => 1000,
            ]);
            UpNumber::create(['competition_id' => $competition->id, 'number' => '01-'.random_int(100000, 999999), 'year' => 2026]);
            $payload = $this->payload($competition);
            $payload['start_date'] = '2026-01-01';
            $this->actingAs($admin)->post(route('admin.commissions.store'), $payload)->assertSessionHasNoErrors();
            $commission = Commission::query()->latest('id')->firstOrFail();
            $president = $commission->members()->where('canonical_seat', 'predsjednik')->firstOrFail();
            $secretary = $commission->members()->where('canonical_seat', 'sekretar')->firstOrFail();

            $competition->update(['status' => 'published']);
            $this->actingAs($admin)
                ->get(route('admin.commissions.edit', $commission))
                ->assertOk()
                ->assertSee('Zamjena članova nije dozvoljena usred ocjenjivanja prijava na konkurs.', false);
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($president, 'Tokom ocjene'))
                ->assertSessionHasNoErrors();
            $duringEvaluation = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $competition->update(['status' => 'draft']);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $duringEvaluation))
                ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
            $this->assertSame('active', $president->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());

            $competition->update(['status' => 'draft']);
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($president, 'Prije ocjene'))
                ->assertSessionHasNoErrors();
            $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $competition->update(['status' => 'published']);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHasErrors(['error' => 'Uklanjanje zamjenskog člana nije dozvoljeno usred ocjenjivanja prijava na konkurs.']);
            $this->assertSame('active', $substitute->fresh()->status);
            $this->assertSame('inactive', $president->fresh()->status);

            $competition->forceFill(['canonical_ranking_formed_at' => now()])->save();
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHasErrors(['error' => 'Uklanjanje zamjenskog predsjednika nije dozvoljeno usred donošenja odluka na konkursu.']);
            $this->assertSame('active', $substitute->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());

            $competition->update(['status' => 'closed']);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
            $this->assertNull($substitute->fresh());
            $this->assertSame('active', $president->fresh()->status);

            $competition->update(['status' => 'published']);
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($secretary, 'Sekretar tokom odluke'))
                ->assertSessionHasNoErrors();
            $secretarySubstitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $secretarySubstitute))
                ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
            $this->assertNull($secretarySubstitute->fresh());
            $this->assertSame('active', $secretary->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_president_substitute_is_blocked_during_decisions_by_function_even_when_not_in_seat_one(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-10 10:00:00', 'Europe/Belgrade'));
        try {
            $admin = $this->admin();
            $competition = Competition::create([
                'title' => 'Poziv stara komisija '.uniqid(),
                'description' => 'Opis',
                'type' => 'preduzetnici_mikro_mala_i_srednja_preduzeca',
                'status' => 'published',
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-21',
                'published_at' => '2026-08-01 09:00:00',
                'deadline_days' => 20,
                'year' => 2026,
                'call_number' => 1,
                'available_funds' => 1000,
            ]);
            UpNumber::create(['competition_id' => $competition->id, 'number' => '01-'.random_int(100000, 999999), 'year' => 2026]);
            $payload = $this->payload($competition);
            $payload['start_date'] = '2026-01-01';
            $this->actingAs($admin)->post(route('admin.commissions.store'), $payload)->assertSessionHasNoErrors();
            $commission = Commission::query()->latest('id')->firstOrFail();
            $president = $commission->members()->where('canonical_seat', 'predsjednik')->firstOrFail();
            $external = $commission->members()->where('canonical_seat', 'spoljasnji')->firstOrFail();
            $president->update(['canonical_active_seat' => null, 'canonical_active_seat_no' => null]);
            $external->update(['canonical_seat_no' => 1, 'canonical_active_seat_no' => 1]);
            $president->update([
                'canonical_seat_no' => 3,
                'canonical_active_seat' => 'predsjednik',
                'canonical_active_seat_no' => 3,
            ]);
            $competition->forceFill(['canonical_ranking_formed_at' => now()])->save();

            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($president->fresh(), 'Predsjednik na mjestu 3'))
                ->assertSessionHasNoErrors();
            $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $this->assertSame(3, (int) $substitute->replaces_member_number);
            $this->assertSame('predsjednik', $substitute->canonical_seat);
            $substitute->update([
                'canonical_seat' => null,
                'canonical_active_seat' => null,
                'canonical_active_seat_no' => null,
            ]);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHasErrors(['error' => 'Uklanjanje zamjenskog predsjednika nije dozvoljeno usred donošenja odluka na konkursu.']);
            $this->assertSame('active', $substitute->fresh()->status);
            $this->assertSame('inactive', $president->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());

            $competition->update(['status' => 'closed']);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHas('success');
            $competition->update(['status' => 'published']);
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($external->fresh(), 'Clan na mjestu 1'))
                ->assertSessionHasNoErrors();
            $seatOneSubstitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $this->assertSame(1, (int) $seatOneSubstitute->canonical_seat_no);
            $this->assertSame('spoljasnji', $seatOneSubstitute->canonical_seat);
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $seatOneSubstitute))
                ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
            $this->assertNull($seatOneSubstitute->fresh());
            $this->assertSame('active', $external->fresh()->status);
            $this->assertSame(0, CommissionMemberReplacement::query()->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_several_empty_seats_can_be_filled_and_a_scored_member_leaves_the_card(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $this->actingAs($admin)->post(route('admin.commissions.store'), $this->payload($competition))->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $president = $commission->members()->where('canonical_seat', 'predsjednik')->firstOrFail();
        $secretary = $commission->members()->where('canonical_seat', 'sekretar')->firstOrFail();
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $admin->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Plan',
            'founder_name' => 'Podnosilac',
            'submitted_at' => now(),
            'redni_broj' => 1,
        ]);
        $president->evaluationScores()->create([
            'application_id' => $application->id,
            'canonical_seat_no' => $president->canonical_seat_no,
            'completed_at' => now(),
            'documents_complete' => true,
            'criterion_1' => 4,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $president))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');
        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $secretary))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');

        $this->assertSame('inactive', $president->fresh()->status);
        $this->assertSame(1, $president->fresh()->evaluationScores()->count());
        $this->assertNull($secretary->fresh());
        $show = $this->actingAs($admin)->get(route('admin.commissions.show', $commission))->assertOk();
        $this->assertSame(2, substr_count($show->getContent(), 'Nije dodijeljen'));
        $show->assertSee('Predsjednik Komisije', false);
        $show->assertSee('Sekretar Komisije', false);

        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi predsjednik',
            'email' => 'novi.predsjednik.'.uniqid().'@kotor.me',
            'password' => 'password12',
            'canonical_seat_no' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi sekretar',
            'email' => 'novi.sekretar.'.uniqid().'@kotor.me',
            'password' => 'password12',
            'canonical_seat_no' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame('predsjednik', $commission->members()->where('status', 'active')->where('canonical_seat_no', 1)->firstOrFail()->canonical_seat);
        $this->assertSame('sekretar', $commission->members()->where('status', 'active')->where('canonical_seat_no', 2)->firstOrFail()->canonical_seat);
        $this->assertSame('Opština Kotor', $commission->members()->where('status', 'active')->where('canonical_seat_no', 1)->firstOrFail()->organization);
        $this->assertSame(1, $president->fresh()->evaluationScores()->count());
    }

    public function test_third_member_organization_is_entered_on_create_and_when_the_seat_is_refilled(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $payload = $this->payload($competition);
        $payload['members'][0]['organization'] = 'Druga opština';
        $payload['members'][1]['organization'] = 'Druga opština';
        $payload['members'][2]['organization'] = 'Turistička organizacija Kotor';

        $this->actingAs($admin)->post(route('admin.commissions.store'), $payload)->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $this->assertSame('Opština Kotor', $commission->members()->where('canonical_seat', 'predsjednik')->firstOrFail()->organization);
        $this->assertSame('Opština Kotor', $commission->members()->where('canonical_seat', 'sekretar')->firstOrFail()->organization);
        $external = $commission->members()->where('canonical_seat', 'spoljasnji')->firstOrFail();
        $this->assertSame('Turistička organizacija Kotor', $external->organization);
        $this->actingAs($admin)
            ->get(route('admin.commissions.show', $commission))
            ->assertOk()
            ->assertSee('Turistička organizacija Kotor', false);

        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $external))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');
        $this->actingAs($admin)
            ->get(route('admin.commissions.show', $commission))
            ->assertOk()
            ->assertSee('name="organization"', false)
            ->assertSee('value="Udruženje hotelijera Kotor"', false);
        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi clan',
            'email' => 'novi.clan.'.uniqid().'@kotor.me',
            'password' => 'password12',
            'organization' => 'Udruženje privrednika',
        ])->assertSessionHasNoErrors();
        $refilled = $commission->members()->where('status', 'active')->where('canonical_seat', 'spoljasnji')->firstOrFail();
        $this->assertSame('Udruženje privrednika', $refilled->organization);
        $this->actingAs($admin)
            ->get(route('admin.commissions.show', $commission))
            ->assertOk()
            ->assertSee('Udruženje privrednika', false);

        $president = $commission->members()->where('status', 'active')->where('canonical_seat', 'predsjednik')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $president))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');
        $presidentForm = $this->actingAs($admin)->get(route('admin.commissions.show', $commission))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="organization"', $presidentForm);
        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi predsjednik',
            'email' => 'novi.predsjednik.'.uniqid().'@kotor.me',
            'password' => 'password12',
            'organization' => 'Druga opština',
        ])->assertSessionHasNoErrors();
        $this->assertSame(
            'Opština Kotor',
            $commission->members()->where('status', 'active')->where('canonical_seat', 'predsjednik')->firstOrFail()->organization
        );
    }

    public function test_older_commission_keeps_its_stored_function_when_an_empty_seat_is_filled(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $this->actingAs($admin)->post(route('admin.commissions.store'), $this->payload($competition))->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $president = $commission->members()->where('canonical_seat', 'predsjednik')->firstOrFail();
        $secretary = $commission->members()->where('canonical_seat', 'sekretar')->firstOrFail();
        $president->update(['canonical_seat_no' => 2]);
        $secretary->update(['canonical_seat_no' => 1]);
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $admin->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Plan',
            'founder_name' => 'Podnosilac',
            'submitted_at' => now(),
            'redni_broj' => 1,
        ]);
        $president->evaluationScores()->create([
            'application_id' => $application->id,
            'canonical_seat_no' => 2,
            'completed_at' => now(),
            'documents_complete' => true,
            'criterion_1' => 4,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $president))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');
        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi predsjednik',
            'email' => 'stari-raspored-predsjednik.'.uniqid().'@kotor.me',
            'password' => 'password12',
        ])->assertSessionHasNoErrors();

        $restoredPresident = $commission->members()->where('status', 'active')->where('canonical_seat_no', 2)->firstOrFail();
        $this->assertSame('predsjednik', $restoredPresident->canonical_seat);
        $this->assertSame('predsjednik', $restoredPresident->position);
        $this->assertSame('Opština Kotor', $restoredPresident->organization);
        $this->assertNull($restoredPresident->declarations_signed_at);
        $this->assertSame('inactive', $president->fresh()->status);
        $this->assertSame(1, $president->fresh()->evaluationScores()->count());

        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $secretary))
            ->assertSessionHas('success', 'Član komisije je uspješno obrisan.');
        $this->assertNull($secretary->fresh());
        $this->actingAs($admin)->post(route('admin.commissions.members.add', $commission), [
            'name' => 'Novi sekretar',
            'email' => 'stari-raspored-sekretar.'.uniqid().'@kotor.me',
            'password' => 'password12',
        ])->assertSessionHasNoErrors();

        $restoredSecretary = $commission->members()->where('status', 'active')->where('canonical_seat_no', 1)->firstOrFail();
        $this->assertSame('sekretar', $restoredSecretary->canonical_seat);
        $this->assertSame('Opština Kotor', $restoredSecretary->organization);
        $this->assertNull(app(CanonicalCommissionGovernance::class)->structuralCompletenessBlockReason($commission->fresh()));
    }

    public function test_empty_commission_can_be_deleted_and_commission_with_history_cannot(): void
    {
        $admin = $this->admin();
        $emptyPayload = $this->payload();
        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $emptyPayload)
            ->assertSessionHasNoErrors();
        $empty = Commission::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.commissions.destroy', $empty))
            ->assertRedirect(route('admin.commissions.index'));
        $this->assertNull(Commission::query()->find($empty->id));

        $competition = $this->competition();
        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $this->payload($competition))
            ->assertSessionHasNoErrors();
        $linked = $competition->fresh()->commission;
        $memberIds = $linked->members()->pluck('id')->all();
        $this->actingAs($admin)
            ->delete(route('admin.commissions.destroy', $linked))
            ->assertSessionHasErrors(['error' => CommissionProfileConfig::MMSP_COMMISSION_DELETE_BLOCKED_MESSAGE]);
        $this->assertSame('active', $linked->fresh()->status);
        $this->assertSame($linked->id, $competition->fresh()->commission_id);
        $this->assertEqualsCanonicalizing($memberIds, $linked->members()->pluck('id')->all());
    }

    public function test_show_page_uses_the_same_notice_as_the_reference_template(): void
    {
        $admin = $this->admin();
        $mmsp = $this->competition();
        $youth = $this->competition('omladinsko');
        $this->actingAs($admin)->post(route('admin.commissions.store'), $this->payload($mmsp))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.commissions.store'), $this->youthPayload($youth))->assertSessionHasNoErrors();
        $this->assertNotNull($mmsp->fresh()->commission->mandate_starts_at);
        $this->assertNull($youth->fresh()->commission->mandate_starts_at);

        $mmspHtml = $this->actingAs($admin)->get(route('admin.commissions.show', $mmsp->fresh()->commission))->assertOk()->getContent();
        $youthHtml = $this->actingAs($admin)->get(route('admin.commissions.show', $youth->fresh()->commission))->assertOk()->getContent();
        $link = 'style="color: var(--primary); font-weight: 700;">Izmijeni komisiju';

        $this->assertStringContainsString('page-header', $mmspHtml);
        $this->assertStringContainsString('composition-slot', $mmspHtml);
        $this->assertStringContainsString('alert alert-warning', $mmspHtml);
        $this->assertStringContainsString($link, $mmspHtml);
        $this->assertStringContainsString($link, $youthHtml);
        $this->assertStringContainsString('Udruženje hotelijera Kotor', $mmspHtml);
        $this->assertStringNotContainsString('Izmijeni podatke', $mmspHtml);
        $this->assertStringNotContainsString('mmsp_function', $youthHtml);
        $this->assertStringNotContainsString('Udruženje hotelijera Kotor', $youthHtml);
    }

    public function test_finished_scorer_of_each_role_keeps_history_and_does_not_start_the_fifteen_day_clock(): void
    {
        $admin = $this->admin();
        $competition = $this->competition();
        $this->actingAs($admin)
            ->post(route('admin.commissions.store'), $this->payload($competition))
            ->assertSessionHasNoErrors();
        $commission = $competition->fresh()->commission;
        $this->assertNotNull($commission->mandate_starts_at);
        $this->assertNotNull($commission->mandate_ends_at);
        $applicant = User::factory()->create([
            'role_id' => Role::where('name', 'komisija')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        Application::create([
            'competition_id' => $competition->id,
            'user_id' => $applicant->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Prijava kandidata',
            'founder_name' => 'Kandidat',
            'submitted_at' => now(),
            'redni_broj' => 9,
        ]);
        $sittingPresident = $commission->activeMembers()->where('canonical_seat', CanonicalCommissionGovernance::ROLE_PREDSJEDNIK)->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.commissions.members.add', $commission), [
                'member_type' => 'zamjenski',
                'position' => 'clan',
                'name' => $applicant->name,
                'email' => $applicant->email,
                'replaces_member_number' => $sittingPresident->canonical_seat_no,
            ])
            ->assertSessionHasErrors(['error' => CanonicalCommissionAdministrationService::APPLICANT_MESSAGE]);
        $this->assertSame('active', $sittingPresident->fresh()->status);
        $this->assertSame(0, CommissionMemberReplacement::query()->count());
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $admin->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Plan',
            'founder_name' => 'Podnosilac',
            'submitted_at' => now(),
            'redni_broj' => 1,
        ]);
        $session = CommissionSession::query()->create([
            'competition_id' => $competition->id,
            'commission_id' => $commission->id,
            'session_type' => CommissionSession::TYPE_FIRST,
            'canonical_purpose' => CanonicalCommissionGovernance::PURPOSE_ORDINARY,
            'held_at' => now(),
            'recorded_by_user_id' => $admin->id,
        ]);
        $roles = [
            CanonicalCommissionGovernance::ROLE_PREDSJEDNIK,
            CanonicalCommissionGovernance::ROLE_SEKRETAR,
            CanonicalCommissionGovernance::ROLE_SPOLJASNJI,
        ];
        $history = [];
        foreach ($roles as $role) {
            $member = $commission->activeMembers()->where('canonical_seat', $role)->firstOrFail();
            $score = EvaluationScore::query()->create([
                'application_id' => $application->id,
                'commission_member_id' => $member->id,
                'canonical_seat_no' => $member->canonical_seat_no,
                'completed_at' => now(),
                'documents_complete' => true,
                'criterion_1' => 4,
            ]);
            $attendance = CommissionSessionAttendance::query()->create([
                'commission_session_id' => $session->id,
                'commission_member_id' => $member->id,
                'present' => true,
                'attendance_mode' => CanonicalCommissionGovernance::ATTENDANCE_IN_PERSON,
            ]);
            $history[$role] = ['member' => $member->id, 'score' => $score->id, 'attendance' => $attendance->id];
        }

        foreach ($roles as $role) {
            $original = CommissionMember::query()->findOrFail($history[$role]['member']);
            $this->actingAs($admin)
                ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($original, 'Zamjena '.$role))
                ->assertSessionHasNoErrors();

            $this->assertSame(0, CommissionMemberReplacement::query()->count());
            $this->assertSame('inactive', $original->fresh()->status);
            $score = EvaluationScore::query()->findOrFail($history[$role]['score']);
            $attendance = CommissionSessionAttendance::query()->findOrFail($history[$role]['attendance']);
            $this->assertSame($original->id, $score->commission_member_id);
            $this->assertSame((int) $original->canonical_seat_no, (int) $score->canonical_seat_no);
            $this->assertNotNull($score->completed_at);
            $this->assertSame($original->id, $attendance->commission_member_id);
            $this->assertSame(3, $commission->activeMembers()->count());

            $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
            $this->actingAs($admin)
                ->delete(route('admin.commissions.members.delete', $substitute))
                ->assertSessionHasNoErrors();
            $this->assertSame('active', $original->fresh()->status);
            $this->assertSame($original->id, $score->fresh()->commission_member_id);
            $this->assertSame($original->id, $attendance->fresh()->commission_member_id);
        }

        $president = CommissionMember::query()->findOrFail($history[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]['member']);
        $this->actingAs($admin)
            ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($president, 'Zamjena sa ocjenom'))
            ->assertSessionHasNoErrors();
        $unfinished = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $admin->id,
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'business_plan_name' => 'Nedovršen plan',
            'founder_name' => 'Drugi podnosilac',
            'submitted_at' => now(),
            'redni_broj' => 2,
        ]);
        $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.competitions.canonical-commission.declarations', [$competition, $substitute]), [
                'signed_on' => now()->toDateString(),
            ])
            ->assertSessionHasErrors(['confidentiality_signed', 'conflict_of_interest_signed']);
        $this->assertNull($substitute->fresh()->declarations_signed_at);
        $this->recordSignedDeclarations($admin, $competition, $substitute);
        $substitute->refresh();
        $this->assertNotNull($substitute->declarations_signed_at);
        $this->assertSame(CanonicalCommissionAdministrationService::DECLARATION_CONFIDENTIALITY_TEXT, $substitute->confidentiality_declaration);
        $this->assertSame(CanonicalCommissionAdministrationService::DECLARATION_CONFLICT_TEXT, $substitute->conflict_of_interest_declaration);
        $this->assertTrue(CanonicalAdministrativeEvent::query()->where('subject_type', 'CommissionMember')->where('subject_id', $substitute->id)->exists());
        $substitute->evaluationScores()->create([
            'application_id' => $unfinished->id,
            'canonical_seat_no' => $substitute->canonical_seat_no,
            'completed_at' => now(),
            'documents_complete' => true,
            'criterion_1' => 2,
        ]);
        $this->actingAs($admin)
            ->delete(route('admin.commissions.members.delete', $substitute))
            ->assertSessionHas('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
        $this->actingAs($admin)
            ->delete(route('admin.commissions.destroy', $commission))
            ->assertSessionHasErrors(['error' => CommissionProfileConfig::MMSP_COMMISSION_DELETE_BLOCKED_MESSAGE]);

        $this->assertSame('active', $commission->fresh()->status);
        $this->assertSame('inactive', $substitute->fresh()->status);
        $this->assertSame('active', $president->fresh()->status);
        $this->assertNotNull($substitute->fresh()->declarations_signed_at);
        $this->assertSame(0, CommissionMemberReplacement::query()->count());
        foreach ($history as $row) {
            $this->assertSame($row['member'], EvaluationScore::query()->findOrFail($row['score'])->commission_member_id);
            $this->assertSame($row['member'], CommissionSessionAttendance::query()->findOrFail($row['attendance'])->commission_member_id);
        }
        $this->assertSame(4, EvaluationScore::query()->count());
        $this->assertSame(1, CommissionSession::query()->count());
    }

    public function test_commission_created_through_the_new_form_completes_the_mmsp_process(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-10 10:00:00', 'Europe/Belgrade'));
        try {
            $admin = $this->admin();
            $competition = Competition::create([
                'title' => 'Poziv novi obrazac '.uniqid(),
                'description' => 'Opis',
                'type' => CompetitionProfileResolver::TYPE_CANONICAL,
                'status' => 'published',
                'year' => 2026,
                'budget' => 10000,
                'deadline_days' => 20,
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-21',
                'published_at' => '2026-08-01 09:00:00',
                'competition_number' => '01-'.uniqid(),
            ]);
            UpNumber::create(['competition_id' => $competition->id, 'number' => $competition->competition_number]);
            $payload = $this->payload($competition);
            $payload['start_date'] = '2026-01-01';
            $this->actingAs($admin)->post(route('admin.commissions.store'), $payload)->assertSessionHasNoErrors();

            $commission = $competition->fresh()->commission;
            $mandateStart = CarbonImmutable::parse('2026-01-01', 'Europe/Belgrade')->startOfDay();
            $this->assertTrue($commission->mandate_starts_at->timezone('Europe/Belgrade')->equalTo($mandateStart));
            $this->assertTrue($commission->mandate_ends_at->timezone('Europe/Belgrade')->equalTo(
                app(CanonicalCommissionGovernance::class)->policy()->commissionMandateEndsAt($mandateStart)
            ));
            $this->assertNull($commission->appointment_reference);
            $members = [];
            foreach ([
                CanonicalCommissionGovernance::ROLE_PREDSJEDNIK,
                CanonicalCommissionGovernance::ROLE_SEKRETAR,
                CanonicalCommissionGovernance::ROLE_SPOLJASNJI,
            ] as $role) {
                $member = $commission->activeMembers()->where('canonical_seat', $role)->firstOrFail();
                $member->user->forceFill(['email_verified_at' => now()])->save();
                $this->assertNull($member->fresh()->declarations_signed_at);
                $members[$role] = $member->fresh();
            }
            $this->assertNull(app(CanonicalCommissionGovernance::class)->structuralCompletenessBlockReason($commission->fresh()));
            $competition = $competition->fresh();
            $this->assertNull(app(CanonicalCommissionGovernance::class)->memberActionBlockReason($members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->fresh(), $competition));
            $this->confirmOrdinarySession($competition);

            $owner = User::factory()->create([
                'email' => 'podnosilac-'.uniqid().'@kotor.me',
                'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
                'activation_status' => 'active',
                'email_verified_at' => now(),
            ]);
            $application = Application::create([
                'competition_id' => $competition->id,
                'user_id' => $owner->id,
                'applicant_type' => 'doo',
                'business_stage' => 'razvoj',
                'status' => 'submitted',
                'business_plan_name' => 'Plan ulaganja',
                'founder_name' => 'Ana Anić',
                'doo_name' => 'Primjer DOO',
                'pib' => '81234567',
                'submitted_at' => now(),
                'redni_broj' => 1,
            ]);
            CanonicalApplicantForm::query()->create([
                'application_id' => $application->id,
                'legal_form' => CanonicalLegalForm::DRUSTVO,
                'subsidy_type' => SubsidyType::AUTHENTIC_LOCAL,
                'person_name' => 'Ana Anić',
                'company_name' => 'Primjer DOO',
                'address' => 'Njegoševa 1',
                'activity_code' => '56.10',
                'employee_count' => 2,
                'bank_account' => '510-0000000000001-11',
                'phone' => '067000000',
                'email' => 'p1@example.test',
                'registration_date' => '2020-03-15',
                'accuracy_confirmed_at' => now(),
            ]);
            FinalApplicationClaim::query()->create([
                'user_id' => $owner->id,
                'competition_id' => $competition->id,
                'application_id' => $application->id,
                'claimed_at' => now(),
                'subsidy_type' => SubsidyType::AUTHENTIC_LOCAL,
                'beneficiary_pib' => '81234567',
                'beneficiary_slot' => 1,
            ]);
            (new CanonicalInvestmentPlan)->forceFill([
                'application_id' => $application->id,
                'subsidy_type' => SubsidyType::AUTHENTIC_LOCAL,
                'total_investment' => '5000.00',
                'own_contribution' => '0.00',
                'expected_subsidy' => '5000.00',
                'expense_lines' => [['cost_type' => 'oprema', 'description' => 'Oprema', 'amount' => '5000.00']],
                'frozen_at' => now(),
            ])->save();
            $assessment = app(CompletenessAssessmentService::class)->record(
                $application,
                $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->user,
                ApplicationCompletenessAssessment::INCOMPLETE,
                'Nedostaje obavezni prilog.'
            );
            $this->assertTrue($assessment->succeeded, (string) $assessment->error);
            app(CompletenessAssessmentService::class)->deliverNotice(ApplicationCompletenessAssessment::query()->findOrFail($assessment->recordId));
            $submitted = app(ComplaintService::class)->submit($application->fresh(), $owner, 'Prilog je dostavljen uz prigovor.');
            $this->assertTrue($submitted->succeeded, (string) $submitted->error);
            $decided = app(ComplaintService::class)->decide(
                ApplicationComplaint::query()->findOrFail($submitted->recordId),
                $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->user,
                ApplicationComplaint::ACCEPTED,
                'Prilog je bio u dosijeu.'
            );
            $this->assertTrue($decided->succeeded, (string) $decided->error);
            $this->assertSame(
                ApplicationCompletenessAssessment::COMPLETE,
                ApplicationCompletenessAssessment::query()->where('application_id', $application->id)->latest('id')->value('outcome')
            );
            $this->confirmProcessSession($competition, $members, CanonicalCommissionGovernance::PURPOSE_INTERVIEW);

            $scoring = app(CanonicalIndividualScoringService::class);
            $scoreIds = [];
            foreach ($members as $role => $member) {
                $recorded = $scoring->recordCanonicalFinalScore($application->fresh(), $member->user, $this->criteriaSumming(40), null, true);
                $scoreIds[$role] = $recorded->id;
                $this->assertSame($member->id, $recorded->commission_member_id);

                $commission->unsetRelation('competitions');
                if ($commission->isEvaluationInProgressOnAnyCompetition()) {
                    $this->assertSame('active', $member->fresh()->status);
                    $this->assertSame($member->id, EvaluationScore::query()->findOrFail($scoreIds[$role])->commission_member_id);
                    continue;
                }
                $this->actingAs($admin)
                    ->post(route('admin.commissions.members.add', $commission), $this->substitutePayload($member->fresh(), 'Proces '.$role))
                    ->assertSessionHasNoErrors();
                $this->assertSame(0, CommissionMemberReplacement::query()->count());
                $substitute = $commission->members()->where('is_substitute', true)->where('status', 'active')->firstOrFail();
                $this->assertNull($substitute->declarations_signed_at);
                try {
                    $scoring->recordCanonicalFinalScore($application->fresh(), $substitute->user, $this->criteriaSumming(50), null, true);
                    $this->fail('A substitute must not overwrite a completed seat score.');
                } catch (HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                    $this->assertSame(CanonicalIndividualScoringService::CANONICAL_RANKING_FROZEN_MESSAGE, $exception->getMessage());
                }
                $this->assertSame($member->id, EvaluationScore::query()->findOrFail($scoreIds[$role])->commission_member_id);
                $this->actingAs($admin)->delete(route('admin.commissions.members.delete', $substitute))->assertSessionHasNoErrors();
                $this->assertSame('active', $member->fresh()->status);
            }

            $this->assertTrue($scoring->persistCanonicalPreliminaryRankingIfReady($competition->fresh()));
            foreach ([
                CanonicalCommissionGovernance::ROLE_PREDSJEDNIK,
                CanonicalCommissionGovernance::ROLE_SEKRETAR,
                CanonicalCommissionGovernance::ROLE_SPOLJASNJI,
            ] as $role) {
                $members[$role] = $commission->activeMembers()->where('canonical_seat', $role)->firstOrFail();
            }
            $this->confirmProcessSession($competition->fresh(), $members, CanonicalCommissionGovernance::PURPOSE_FINAL_DECISION);
            $chair = $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->user;
            $draft = app(CanonicalOutcomeService::class)->recordDraft($competition->fresh(), $chair, $application->id, [
                'decision' => 'support',
                'amount' => '1000',
                'justification' => 'Djelimična podrška je obrazložena.',
            ]);
            $this->assertTrue($draft->succeeded, (string) $draft->error);
            $confirm = app(CanonicalOutcomeService::class)->confirm($competition->fresh(), $chair);
            $this->assertTrue($confirm->succeeded, (string) $confirm->error);
            foreach ($members as $member) {
                $signed = app(CanonicalOutcomeService::class)->sign($competition->fresh(), $member->user);
                $this->assertTrue($signed->succeeded, (string) $signed->error);
            }
            $finalized = app(CanonicalPredlogService::class)->finalize($competition->fresh(), $chair);
            $this->assertTrue($finalized->succeeded, (string) $finalized->error);
            $this->actingAs($chair)
                ->post(route('evaluation.mmsp-decision.generate', $competition), [
                    'first_session_date' => '2026-09-10',
                    'second_session_date' => '2026-09-10',
                    'third_session_date' => '2026-09-10',
                ])
                ->assertRedirect(route('evaluation.mmsp-decision', $competition))
                ->assertSessionHasNoErrors();
            $download = $this->actingAs($chair)->get(route('evaluation.mmsp-decision.download', $competition))->assertOk();
            $download->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            $stored = MmspDecisionDocument::query()->where('competition_id', $competition->id)->firstOrFail();
            $absolute = app(MmspDecisionDocumentStore::class)->verifiedDownloadPath($competition->fresh(), $stored);
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($absolute) === true);
            $decisionText = strip_tags((string) $zip->getFromName('word/document.xml'));
            $zip->close();
            $this->assertStringContainsString('Član 1', $decisionText);
            $this->assertStringContainsString('Primjer DOO', $decisionText);
            $this->assertStringContainsString('1.000,00 EUR', $decisionText);
            $this->assertStringContainsString('odluku o prihvatanju 1 prigovora', $decisionText);
            $this->assertStringContainsString('Članovima Komisije (x3)', $decisionText);
            $handed = app(CanonicalSecretariatHandoffService::class)->handOff($competition->fresh(), $chair, 'Sekretarijat za razvoj preduzetništva', 'Akt 01-55/26', 'Predaja');
            $this->assertTrue($handed->succeeded, (string) $handed->error);
            $recorded = app(CanonicalFormalDecisionService::class)->record($competition->fresh(), $admin, '01-123/26', '2026-09-10', 'Predsjednik Opštine');
            $this->assertTrue($recorded->succeeded, (string) $recorded->error);
            $attached = app(CanonicalFormalDecisionService::class)->attachSignedCopy($competition->fresh(), $admin, UploadedFile::fake()->create('odluka.pdf', 20, 'application/pdf'));
            $this->assertTrue($attached->succeeded, (string) $attached->error);
            $published = app(CanonicalResultPublicationService::class)->publish($competition->fresh(), $admin);
            $this->assertTrue($published->succeeded, (string) $published->error);
            $closed = app(CanonicalCloseService::class)->close($competition->fresh(), $chair);
            $this->assertTrue($closed->succeeded, (string) $closed->error);

            $this->assertSame('completed', $competition->fresh()->status);
            $this->assertNotNull(CanonicalPredlog::query()->firstOrFail()->finalized_at);
            $this->assertSame(1, CanonicalFormalDecision::query()->count());
            $this->assertSame(1, CanonicalFinalRanking::query()->count());
            $this->assertSame(1, CanonicalOutcome::query()->count());
            $this->assertSame(0, CommissionMemberReplacement::query()->count());
            foreach ($scoreIds as $role => $scoreId) {
                $this->assertSame($members[$role]->id, EvaluationScore::query()->findOrFail($scoreId)->commission_member_id);
            }
            $this->actingAs($admin)
                ->delete(route('admin.commissions.destroy', $commission))
                ->assertSessionHasErrors(['error' => CommissionProfileConfig::MMSP_COMMISSION_DELETE_BLOCKED_MESSAGE]);
            $this->assertSame('active', $commission->fresh()->status);
            $this->assertSame($commission->id, $competition->fresh()->commission_id);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @param  array<string, CommissionMember>  $members
     */
    private function confirmProcessSession(Competition $competition, array $members, string $purpose): void
    {
        $service = app(CanonicalCommissionSessionService::class);
        $result = $service->record($competition, $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->user, $purpose, now(), [
            $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->id => CanonicalCommissionGovernance::ATTENDANCE_IN_PERSON,
            $members[CanonicalCommissionGovernance::ROLE_SEKRETAR]->id => CanonicalCommissionGovernance::ATTENDANCE_IN_PERSON,
            $members[CanonicalCommissionGovernance::ROLE_SPOLJASNJI]->id => CanonicalCommissionGovernance::ATTENDANCE_REMOTE,
        ]);
        $this->assertTrue($result->succeeded, (string) $result->error);
        $session = CommissionSession::query()->findOrFail($result->recordId);
        $confirm = $service->confirm($session, $members[CanonicalCommissionGovernance::ROLE_PREDSJEDNIK]->user);
        $this->assertTrue($confirm->succeeded, (string) $confirm->error);
    }

    /**
     * @return array<string, int>
     */
    private function criteriaSumming(int $total): array
    {
        $base = intdiv($total, 10);
        $remainder = $total % 10;
        $criteria = [];
        foreach (range(1, 10) as $criterion) {
            $criteria["criterion_{$criterion}"] = $base + ($criterion <= $remainder ? 1 : 0);
        }

        return $criteria;
    }

    private function recordSignedDeclarations(User $admin, Competition $competition, CommissionMember $member): void
    {
        $this->actingAs($admin)
            ->post(route('admin.competitions.canonical-commission.declarations', [$competition, $member]), [
                'confidentiality_signed' => '1',
                'conflict_of_interest_signed' => '1',
                'signed_on' => now()->toDateString(),
            ])
            ->assertSessionHasNoErrors();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', 'konkurs_admin')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function competition(string $type = CompetitionProfileResolver::TYPE_CANONICAL): Competition
    {
        $competition = Competition::create([
            'title' => 'Poziv '.uniqid(),
            'description' => 'Opis',
            'type' => $type,
            'status' => 'draft',
            'year' => 2026,
            'budget' => '100000.00',
            'deadline_days' => 20,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'competition_number' => '01-'.uniqid(),
        ]);
        UpNumber::create([
            'competition_id' => $competition->id,
            'number' => $competition->competition_number,
        ]);

        return $competition;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(?Competition $competition = null): array
    {
        $members = [];
        foreach ([0, 1, 2] as $index) {
            $members[$index] = [
                'name' => 'Clan '.($index + 1),
                'email' => 'clan'.$index.'.'.uniqid().'@kotor.me',
                'password' => 'password12',
                'canonical_seat_no' => $index + 1,
            ];
        }

        return [
            'name' => 'MMSP administracija '.uniqid(),
            'year' => 2026,
            'start_date' => now()->toDateString(),
            'competition_type' => CompetitionProfileResolver::TYPE_CANONICAL,
            'competition_ids' => $competition ? [$competition->id] : [],
            'members' => $members,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function youthPayload(Competition $competition): array
    {
        return [
            'name' => 'Mladi administracija '.uniqid(),
            'year' => 2026,
            'start_date' => now()->toDateString(),
            'competition_type' => 'omladinsko',
            'competition_ids' => [$competition->id],
            'members' => [
                ['name' => 'Predsjednik Show', 'email' => 'p.'.uniqid().'@kotor.me', 'password' => 'password12', 'position' => 'predsjednik', 'canonical_seat_no' => 1, 'pm_function' => 'predsjednik'],
                ['name' => 'Sekretar Show', 'email' => 's.'.uniqid().'@kotor.me', 'password' => 'password12', 'position' => 'clan', 'canonical_seat_no' => 2, 'pm_function' => 'sekretar'],
                ['name' => 'Clan Show', 'email' => 'c.'.uniqid().'@kotor.me', 'password' => 'password12', 'position' => 'clan', 'canonical_seat_no' => 3, 'pm_function' => 'clan'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function substitutePayload(CommissionMember $member, string $name = 'Zamjena'): array
    {
        return [
            'member_type' => 'zamjenski',
            'position' => 'clan',
            'name' => $name,
            'email' => 'zamjena.'.uniqid().'@kotor.me',
            'password' => 'password12',
            'replaces_member_number' => $member->canonical_seat_no,
        ];
    }
}
