<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\CanonicalApplicantForm;
use App\Models\CanonicalDocumentEvidence;
use App\Models\CanonicalInvestmentPlan;
use App\Models\Competition;
use App\Support\CanonicalDocumentCatalog;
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

    public function test_commission_review_lists_the_full_mmsp_catalog_with_required_and_optional_statuses(): void
    {
        [, $members] = $this->canonicalCommission();
        $chair = $members[G::ROLE_PREDSJEDNIK]->user;
        $competition = $this->closedCompetition($members[G::ROLE_PREDSJEDNIK]->commission_id);

        $withAnalytics = $this->submittedApplication($competition, 'MMSP Analitika', 'privredno_drustvo');
        $this->fillCanonicalForms($withAnalytics, CanonicalLegalForm::DRUSTVO, 'Analitika DOO', '12500.00', '5000.00', '2020-03-15');
        $idCard = $this->attachDocument($withAnalytics, 'licna_karta');
        $accounts = $this->attachDocument($withAnalytics, CanonicalDocumentCatalog::TYPE_ANNUAL_ACCOUNTS);
        CanonicalDocumentEvidence::query()->create([
            'application_document_id' => $accounts->id,
            'application_id' => $withAnalytics->id,
            'document_type' => CanonicalDocumentCatalog::TYPE_ANNUAL_ACCOUNTS,
            'variant' => CanonicalDocumentCatalog::VARIANT_WITH_CUSTOMER_ANALYTICS,
        ]);

        $withoutAnalytics = $this->submittedApplication($competition, 'MMSP Kasa', 'privredno_drustvo');
        $this->fillCanonicalForms($withoutAnalytics, CanonicalLegalForm::DRUSTVO, 'Kasa DOO', '12500.00', '5000.00', '2020-03-15');
        $cashAccounts = $this->attachDocument($withoutAnalytics, CanonicalDocumentCatalog::TYPE_ANNUAL_ACCOUNTS);
        CanonicalDocumentEvidence::query()->create([
            'application_document_id' => $cashAccounts->id,
            'application_id' => $withoutAnalytics->id,
            'document_type' => CanonicalDocumentCatalog::TYPE_ANNUAL_ACCOUNTS,
            'variant' => CanonicalDocumentCatalog::VARIANT_WITHOUT_CUSTOMER_ANALYTICS,
        ]);

        $foundedThisYear = $this->submittedApplication($competition, 'MMSP Nova firma', 'privredno_drustvo');
        $this->fillCanonicalForms($foundedThisYear, CanonicalLegalForm::DRUSTVO, 'Nova DOO', '12500.00', '5000.00', '2026-02-01');

        $this->actingAs($chair)
            ->get(route('admin.applications.show', $withAnalytics))
            ->assertOk()
            ->assertSeeInOrder([
                'Ovjerena kopija lične karte ovlašćenog lica',
                'Rješenje o upisu u Centralni registar privrednih subjekata (CRPS)',
                'Važeći Statut društva',
                'Komplet obrazaca za godišnje račune za prethodnu godinu (bilans stanja, bilans uspjeha, analitika kupaca i analitika dobavljača)',
                'Periodični izvještaj sa registra kase',
                'Predračuni za planiranu nabavku',
            ])
            ->assertSee('Priloženo')
            ->assertSee('Nedostaje')
            ->assertSee('Nije obavezno')
            ->assertSee(route('applications.document.view', ['application' => $withAnalytics, 'document' => $idCard]), false)
            ->assertSee('P1b popunjen')
            ->assertSee('P2 popunjen');

        $analyticsHtml = $this->actingAs($chair)->get(route('admin.applications.show', $withAnalytics))->getContent();
        $this->assertSame('Nije obavezno', $this->statusAfter($analyticsHtml, 'Periodični izvještaj sa registra kase'));
        $this->assertSame('Priloženo', $this->statusAfter($analyticsHtml, 'Ovjerena kopija lične karte ovlašćenog lica'));
        $this->assertSame('Nedostaje', $this->statusAfter($analyticsHtml, 'Važeći Statut društva'));

        $cashHtml = $this->actingAs($chair)->get(route('admin.applications.show', $withoutAnalytics))->assertOk()->getContent();
        $this->assertSame('Nedostaje', $this->statusAfter($cashHtml, 'Periodični izvještaj sa registra kase'));

        $newCompanyHtml = $this->actingAs($chair)->get(route('admin.applications.show', $foundedThisYear))->assertOk()->getContent();
        $this->assertSame('Nije obavezno', $this->statusAfter($newCompanyHtml, 'Komplet obrazaca za godišnje račune za prethodnu godinu (bilans stanja, bilans uspjeha, analitika kupaca i analitika dobavljača)'));
        $this->assertSame('Nije obavezno', $this->statusAfter($newCompanyHtml, 'Periodični izvještaj sa registra kase'));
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

    private function attachDocument(Application $application, string $documentType): ApplicationDocument
    {
        return ApplicationDocument::create([
            'application_id' => $application->id,
            'name' => $documentType,
            'file_path' => 'mmsp/'.$application->id.'-'.$documentType.'.pdf',
            'document_type' => $documentType,
        ]);
    }

    private function statusAfter(string $html, string $label): string
    {
        $position = strpos($html, $label);
        $this->assertNotFalse($position, 'Nedostaje stavka kataloga: '.$label);
        $slice = substr($html, $position, 800);
        foreach (['Priloženo', 'Nedostaje', 'Nije obavezno'] as $status) {
            if (str_contains($slice, $status)) {
                return $status;
            }
        }

        $this->fail('Nema statusa uz stavku: '.$label);
    }

    private function fillCanonicalForms(
        Application $application,
        string $legalForm,
        string $companyName,
        string $totalInvestment,
        string $expectedSubsidy,
        ?string $registrationDate = null,
    ): void {
        $form = CanonicalApplicantForm::query()->create([
            'application_id' => $application->id,
            'legal_form' => $legalForm,
            'subsidy_type' => CanonicalSubsidyType::DIGITALIZATION,
            'company_name' => $companyName,
            'registration_date' => $registrationDate,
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
