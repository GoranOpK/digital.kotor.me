<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CanonicalApplicantForm;
use App\Models\CanonicalInvestmentPlan;
use App\Models\Competition;
use App\Models\Role;
use App\Models\User;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance as G;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CanonicalLegalForm;
use App\Support\CanonicalSubsidyType;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Kn\Concerns\BuildsCanonicalCommission;
use Tests\TestCase;

class MmspCommissionDashboardTest extends TestCase
{
    use BuildsCanonicalCommission;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-09-22 10:00:00', 'Europe/Belgrade'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_commission_dashboard_shows_mmsp_subsidy_forms_and_forty_five_day_label(): void
    {
        [, $members] = $this->canonicalCommission();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $competition = Competition::create([
            'title' => 'MMSP panel '.uniqid(),
            'type' => CompetitionProfileResolver::TYPE_CANONICAL,
            'status' => 'published',
            'year' => 2026,
            'call_number' => 1,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $members[G::ROLE_PREDSJEDNIK]->commission_id,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-21',
            'published_at' => '2026-09-01 09:00:00',
        ]);

        $owner = User::factory()->create([
            'name' => 'MMSP Društvo',
            'email' => 'podnosilac-'.uniqid().'@example.test',
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $owner->id,
            'applicant_type' => 'privredno_drustvo',
            'status' => 'submitted',
            'business_plan_name' => 'Stari naziv biznis plana',
            'founder_name' => 'MMSP Društvo',
            'submitted_at' => now(),
            'redni_broj' => 1,
        ]);
        $form = CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => CanonicalLegalForm::DRUSTVO,
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
            'company_name' => 'Rok DOO',
        ]);
        $plan = CanonicalInvestmentPlan::query()->create([
            'application_id' => $application->id,
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
            'total_investment' => '12500.00',
            'own_contribution' => '0.00',
            'expected_subsidy' => '5000.00',
        ]);
        $form->forceFill(['frozen_at' => now()])->save();
        $plan->forceFill(['frozen_at' => now()])->save();

        $this->assertTrue($competition->fresh()->isApplicationDeadlinePassed());

        $this->actingAs($chair)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Prijave za ocjenjivanje')
            ->assertSee('Vrsta subvencije')
            ->assertSee(CanonicalSubsidyType::label(CanonicalSubsidyType::DIGITALIZATION))
            ->assertSee('P1b popunjen')
            ->assertSee('P2 popunjen')
            ->assertSee(route('applications.canonical-p1.edit', $application), false)
            ->assertSee(route('applications.canonical-p2.edit', $application), false)
            ->assertSee('U obradi')
            ->assertSee($application->submitted_at->format('d.m.Y H:i'))
            ->assertSee('Pregled prijave')
            ->assertSee('Ocjeni')
            ->assertSee(route('admin.applications.show', $application), false)
            ->assertSee(route('evaluation.create', $application), false)
            ->assertSee('Rok za odluku (45 dana)')
            ->assertDontSee('Rok za odluku (30 dana)')
            ->assertDontSee('Naziv biznis plana')
            ->assertDontSee('Stari naziv biznis plana')
            ->assertDontSee('Biznis Plan');
    }
}
