<?php

namespace Tests\Unit\Identity;

use App\Models\Application;
use App\Models\LegalEntityIdentity;
use App\Models\PlatformIdentity;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\MmspDecisionDocxWriter;
use App\Services\Competitions\MmspDecisionProposal;
use App\Services\Competitions\MmspDecisionProposalBuilder;
use App\Services\Competitions\YouthDecisionApplicantIdentity;
use App\Services\Competitions\YouthDecisionDocxWriter;
use App\Services\Competitions\YouthDecisionProposal;
use App\Support\CanonicalDocumentCatalog;
use App\Support\CanonicalLegalForm;
use App\Support\KnOmladinskoDocumentPackage;
use App\Support\PrivateInstitutionDisplay;
use App\Support\UserType;
use PhpZip\ZipFile;
use ReflectionMethod;
use ZipArchive;
use Tests\TestCase;

class PrivateInstitutionPresentationTest extends TestCase
{
    public function test_packages_rankings_and_decision_keep_the_saved_private_institution_form(): void
    {
        $starting = KnOmladinskoDocumentPackage::resolve('privredno_drustvo', 'započinjanje', true, UserType::PRIVATE_INSTITUTION);
        $growth = KnOmladinskoDocumentPackage::resolve('privredno_drustvo', 'razvoj', true, UserType::PRIVATE_INSTITUTION);
        $company = KnOmladinskoDocumentPackage::resolve('privredno_drustvo', 'započinjanje', true, UserType::LIMITED_LIABILITY_COMPANY);

        $this->assertSame(3, $starting->number);
        $this->assertSame(4, $growth->number);
        $this->assertContains('statut', $starting->catalogDocumentTypes());
        $this->assertContains('karton_potpisa', $starting->catalogDocumentTypes());
        $this->assertContains('statut', $growth->catalogDocumentTypes());
        $this->assertContains('karton_potpisa', $growth->catalogDocumentTypes());
        $this->assertStringNotContainsString('Društv', $starting->title());
        $this->assertStringNotContainsString('Društv', $growth->title());
        $this->assertStringNotContainsString('društva', $starting->labels()['statut']);
        $this->assertStringContainsString('Društva koja započinju biznis', $company->title());
        $this->assertSame('Važeći Statut društva (ukoliko ima registrovanu djelatnost)', $company->labels()['statut']);

        $institution = $this->institutionApplication();
        $this->assertSame(PrivateInstitutionDisplay::LEGAL_FORM, PrivateInstitutionDisplay::youthApplicantTypeLabel($institution));
        $this->assertSame('AD', PrivateInstitutionDisplay::youthApplicantTypeLabel($this->companyApplication()));

        $preliminary = $this->renderRanking($institution, false);
        $final = $this->renderRanking($institution, true);
        $this->assertStringContainsString('Preliminarna rang-lista', $preliminary);
        $this->assertStringContainsString('Konačna rang-lista Komisije', $final);
        $this->assertStringContainsString('PU – Privatna ustanova - Započinjanje', $preliminary);
        $this->assertStringContainsString('PU – Privatna ustanova - Započinjanje', $final);
        $this->assertStringNotContainsString('Privredno društvo', $preliminary);

        $identity = app(YouthDecisionApplicantIdentity::class);
        $line = $identity->line($institution);
        $this->assertSame(
            'Ustanova Primjer, koju zastupa ovlašćeno lice Marko Marković',
            $line
        );
        $this->assertSame(
            'Firma Alfa, koga zastupa osnivač/ica i izvršni direktor/ica Ana Anić',
            $identity->line($this->companyApplication())
        );

        $differentOfficers = $this->institutionApplication();
        $differentOfficers->director_name = 'Ana Anić';
        $this->assertNull($identity->line($differentOfficers));

        $scoring = app(CanonicalIndividualScoringService::class);
        $this->assertFalse($scoring->youthQualifiesForPlannedRegistrationBonus($institution));
        $plannedCompany = new Application([
            'applicant_type' => 'privredno_drustvo',
            'is_registered' => false,
        ]);
        $this->assertTrue($scoring->youthQualifiesForPlannedRegistrationBonus($plannedCompany));

        $catalog = CanonicalDocumentCatalog::forLegalForm(CanonicalLegalForm::USTANOVA);
        $companyCatalog = CanonicalDocumentCatalog::forLegalForm(CanonicalLegalForm::DRUSTVO);
        $this->assertSame($catalog->uploadTypes(), $companyCatalog->uploadTypes());
        $this->assertStringContainsString('Statut ustanove', $catalog->label('statut'));
        $this->assertSame('Važeći Statut društva', $companyCatalog->label('statut'));

        $this->assertNotNull($line);
        $document = app(YouthDecisionDocxWriter::class)->write($this->proposal($line));
        try {
            $zip = new ZipFile();
            $zip->openFile($document);
            $xml = $zip->getEntryContents('word/document.xml');
            $zip->close();
        } finally {
            @unlink($document);
        }
        $this->assertStringContainsString('Ustanova Primjer, koju zastupa ovlašćeno lice Marko Marković', $xml);
        $this->assertStringNotContainsString('osnivač/ica i izvršni direktor/ica Marko Marković', $xml);
    }

    public function test_mmsp_decision_line_names_the_institution_and_not_a_company(): void
    {
        $application = new Application();
        $form = new \App\Models\CanonicalApplicantForm([
            'legal_form' => CanonicalLegalForm::USTANOVA,
            'company_name' => 'Ustanova Primjer',
            'person_name' => 'Marko Marković',
        ]);
        $application->setRelation('canonicalApplicantForm', $form);

        $method = new ReflectionMethod(MmspDecisionProposalBuilder::class, 'identityLine');
        $line = $method->invoke(app(MmspDecisionProposalBuilder::class), $application);

        $this->assertSame(
            'Ustanova Primjer, PU – Privatna ustanova, koju zastupa ovlašćeno lice Marko Marković',
            $line
        );
        $this->assertStringNotContainsString('Privredno društvo', $line);
        $this->assertStringNotContainsString('DOO', $line);
        $this->assertStringNotContainsString('Novi naziv profila', $line);

        $path = app(MmspDecisionDocxWriter::class)->write(new MmspDecisionProposal(
            competitionId: 41,
            decisionNumber: '',
            decisionDate: '04.12.2026.',
            competitionYear: '2026',
            publishedOn: '01.11.2026.',
            endedOn: '20.11.2026.',
            firstSessionDate: '01.12.2026',
            secondSessionDate: '02.12.2026',
            thirdSessionDate: '03.12.2026',
            winners: [[
                'identity' => $line,
                'subsidy' => 'Subvencije za digitalizaciju',
                'score' => '40,00',
                'approved' => '1.000,00',
                'total_value' => '2.000,00',
            ]],
            receivedCount: 1,
            incompleteCount: 0,
            appealsAccepted: 0,
            appealsRejected: 0,
            proceedCount: 1,
            awardedTotal: '1.000,00',
            callDurationDays: 20,
            participantCount: 1,
            commissionMemberCount: 3,
        ));
        try {
            $this->assertFileExists($path);
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertIsString($xml);
            $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
            $this->assertStringContainsString(
                'Podnosilac/podnositeljka prijave: Ustanova Primjer, PU – Privatna ustanova, koju zastupa ovlašćeno lice Marko Marković',
                $text
            );
            $this->assertStringNotContainsString('Privredno društvo', $text);
            $this->assertStringNotContainsString('DOO', $text);
            $this->assertStringNotContainsString('Novi naziv profila', $text);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function renderRanking(Application $application, bool $final): string
    {
        return view('evaluation._youth_preliminary_ranking', [
            'youthRankingView' => [
                'ranking_ready' => true,
                'cycle_complete' => true,
                'above' => [$application],
                'below' => [],
            ],
            'youthRankingTitle' => 'Rang',
            'youthRankingApplicantReadOnly' => $final,
            'canEditYouthAllocationDraft' => false,
        ])->render();
    }

    private function proposal(string $line): YouthDecisionProposal
    {
        return new YouthDecisionProposal(
            competitionId: 1,
            decisionNumber: '',
            decisionDate: '04.12.2026.',
            competitionYear: '2026',
            publishedOn: '01.11.2026.',
            endedOn: '20.11.2026.',
            firstSessionDate: '01.12.2026.',
            secondSessionDate: '02.12.2026.',
            thirdSessionDate: '03.12.2026.',
            oralDate: '02.12.2026.',
            winners: [[
                'identity' => $line,
                'identity_source' => 'applicant',
                'plan' => 'PM plan',
                'score' => '40,00',
                'approved' => '1.000,00',
                'total_value' => '2.000,00',
            ]],
            receivedCount: 1,
            incompleteCount: 0,
            appealsAccepted: 0,
            appealsRejected: 0,
            proceedCount: 1,
            awardedTotal: '1.000,00',
            commissionMemberCount: 3,
        );
    }

    private function institutionApplication(): Application
    {
        $application = new Application([
            'applicant_type' => 'privredno_drustvo',
            'registration_form' => UserType::PRIVATE_INSTITUTION,
            'is_registered' => true,
            'doo_name' => 'Ustanova Primjer',
            'founder_name' => 'Marko Marković',
            'director_name' => 'Marko Marković',
            'business_plan_name' => 'PM plan',
            'business_stage' => 'započinjanje',
            'final_score' => 40,
            'ranking_position' => 1,
            'status' => 'evaluated',
        ]);
        $legal = new LegalEntityIdentity();
        $legal->legal_name = 'Novi naziv profila';
        $identity = new PlatformIdentity();
        $identity->setRelation('legalEntity', $legal);
        $user = new User();
        $user->setRelation('identity', $identity);
        $application->setRelation('user', $user);

        return $application;
    }

    private function companyApplication(): Application
    {
        $application = new Application([
            'applicant_type' => 'privredno_drustvo',
            'registration_form' => UserType::JOINT_STOCK_COMPANY,
            'is_registered' => true,
            'founder_name' => 'Ana Anić',
            'director_name' => 'Ana Anić',
            'business_plan_name' => 'Plan društva',
            'business_stage' => 'započinjanje',
            'final_score' => 40,
            'ranking_position' => 1,
            'status' => 'evaluated',
        ]);
        $legal = new LegalEntityIdentity();
        $legal->legal_name = 'Firma Alfa';
        $identity = new PlatformIdentity();
        $identity->setRelation('legalEntity', $legal);
        $user = new User();
        $user->setRelation('identity', $identity);
        $application->setRelation('user', $user);

        return $application;
    }
}
