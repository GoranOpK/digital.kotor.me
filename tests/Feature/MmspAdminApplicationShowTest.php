<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDocument;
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

class MmspAdminApplicationShowTest extends TestCase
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

    public function test_commission_review_shows_filled_mmsp_forms_amounts_and_documents(): void
    {
        [, $members] = $this->canonicalCommission();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $competition = $this->closedCompetition($members[G::ROLE_PREDSJEDNIK]->commission_id);

        $company = $this->submittedApplication($competition, 'MMSP Društvo', 'privredno_drustvo');
        $this->fillCanonicalForms($company, CanonicalLegalForm::DRUSTVO, 'Rok DOO', '12500.00', '5000.00');
        $companyDocument = ApplicationDocument::create([
            'application_id' => $company->id,
            'name' => 'Licna karta',
            'file_path' => 'mmsp/licna-karta-p1b.pdf',
            'document_type' => 'licna_karta',
        ]);

        $entrepreneur = $this->submittedApplication($competition, 'MMSP Preduzetnik', 'preduzetnik');
        $this->fillCanonicalForms($entrepreneur, CanonicalLegalForm::PREDUZETNIK, 'Radnja Ana', '8000.00', '3200.00');
        ApplicationDocument::create([
            'application_id' => $entrepreneur->id,
            'name' => 'Licna karta',
            'file_path' => 'mmsp/licna-karta-p1a.pdf',
            'document_type' => 'licna_karta',
        ]);

        $companyPage = $this->actingAs($chair)->get(route('admin.applications.show', $company));
        $companyPage->assertOk()
            ->assertSee('P1b popunjen')
            ->assertSee('P2 popunjen')
            ->assertSee(route('applications.canonical-p1.edit', $company), false)
            ->assertSee(route('applications.canonical-p2.edit', $company), false)
            ->assertSee('Vrsta subvencije')
            ->assertSee(CanonicalSubsidyType::label(CanonicalSubsidyType::DIGITALIZATION))
            ->assertSee('Ukupna vrijednost ulaganja')
            ->assertSee('12.500,00 €')
            ->assertSee('Traženi iznos subvencije')
            ->assertSee('5.000,00 €')
            ->assertSee('Ovjerena kopija lične karte ovlašćenog lica')
            ->assertSee(route('applications.document.view', ['application' => $company, 'document' => $companyDocument]), false)
            ->assertDontSee('Obrazac 1a/1b')
            ->assertDontSee('Popunite Obrazac 1a/1b prvo')
            ->assertDontSee('Biznis Plan -');

        $this->actingAs($chair)
            ->get(route('applications.canonical-p1.edit', $company))
            ->assertOk()
            ->assertSee(CanonicalApplicantForm::FROZEN_MESSAGE)
            ->assertDontSee('id="p1b-save-button"', false);

        $this->actingAs($chair)
            ->get(route('applications.canonical-p2.edit', $company))
            ->assertOk()
            ->assertSee(CanonicalInvestmentPlan::FROZEN_MESSAGE)
            ->assertDontSee('id="p2-save-button"', false);

        $this->actingAs($chair)
            ->put(route('applications.canonical-p1.update', $company), [
                'company_name' => 'Izmijenjeno DOO',
            ])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($chair)
            ->put(route('applications.canonical-p2.update', $company), [
                'expected_subsidy' => '1.00',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('Rok DOO', $company->fresh()->canonicalApplicantForm->company_name);
        $this->assertSame('5000.00', $company->fresh()->canonicalInvestmentPlan->expected_subsidy);

        $this->actingAs($chair)
            ->get(route('admin.applications.show', $entrepreneur))
            ->assertOk()
            ->assertSee('P1a popunjen')
            ->assertSee('P2 popunjen')
            ->assertSee(route('applications.canonical-p1.edit', $entrepreneur), false)
            ->assertSee(route('applications.canonical-p2.edit', $entrepreneur), false)
            ->assertSee('8.000,00 €')
            ->assertSee('3.200,00 €')
            ->assertSee('Ovjerena kopija lične karte')
            ->assertDontSee('Obrazac 1a/1b')
            ->assertDontSee('Popunite Obrazac 1a/1b prvo');
    }

    private function closedCompetition(int $commissionId): Competition
    {
        return Competition::create([
            'title' => 'MMSP pregled '.uniqid(),
            'type' => CompetitionProfileResolver::TYPE_CANONICAL,
            'status' => 'closed',
            'year' => 2026,
            'call_number' => 1,
            'budget' => 10000,
            'deadline_days' => 20,
            'commission_id' => $commissionId,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-21',
            'published_at' => '2026-09-01 09:00:00',
        ]);
    }

    private function submittedApplication(Competition $competition, string $applicantName, string $applicantType): Application
    {
        $owner = User::factory()->create([
            'name' => $applicantName,
            'email' => 'podnosilac-'.uniqid().'@example.test',
            'role_id' => Role::where('name', 'korisnik')->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);

        return Application::create([
            'competition_id' => $competition->id,
            'user_id' => $owner->id,
            'applicant_type' => $applicantType,
            'status' => 'submitted',
            'business_plan_name' => 'Plan '.$applicantName,
            'founder_name' => $applicantName,
            'submitted_at' => now(),
            'redni_broj' => Application::query()->where('competition_id', $competition->id)->count() + 1,
        ]);
    }

    private function fillCanonicalForms(
        Application $application,
        string $legalForm,
        string $companyName,
        string $totalInvestment,
        string $expectedSubsidy,
    ): void {
        $form = CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => $legalForm,
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
            'company_name' => $companyName,
        ]);
        $plan = CanonicalInvestmentPlan::query()->create([
            'application_id' => $application->id,
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
            'total_investment' => $totalInvestment,
            'own_contribution' => '0.00',
            'expected_subsidy' => $expectedSubsidy,
        ]);
        $form->forceFill(['frozen_at' => now()])->save();
        $plan->forceFill(['frozen_at' => now()])->save();
    }
}
