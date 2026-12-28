<?php

namespace Tests\Feature;

use App\Mail\ApplicationEliminatoryAppealNoticeMail;
use App\Mail\ApplicationEliminatoryRejectionMail;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationEliminatoryNotice;
use App\Models\ApplicationPrigovor;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Models\Role;
use App\Models\UpNumber;
use App\Models\User;
use App\Services\ApplicationEliminatoryCheckService;
use App\Services\ApplicationPrigovorService;
use App\Services\ApplicationYouthAppealWindowService;
use App\Support\EliminatoryProfileConfig;
use App\Support\YouthPrigovorObrazlozenje;
use Illuminate\Database\QueryException;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OmladinskoEliminatoryNoticeAndPrigovorTest extends TestCase
{
    use RefreshDatabase;

    private int $yearSerial = 2026;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
    }

    public function test_fail_creates_one_youth_notice_with_activated_reasons_and_keeps_submitted(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice']);
        $notice = $application->eliminatoryNotice;

        $this->assertSame('submitted', $application->status);
        $this->assertNotNull($notice);
        $this->assertSame(1, ApplicationEliminatoryNotice::query()->where('application_id', $application->id)->count());
        $this->assertNotNull($notice->sent_at);
        $this->assertTrue($notice->prigovorWindowIsOpen());
        $this->assertSame(
            $notice->sent_at->copy()->addDays(ApplicationEliminatoryNotice::APPEAL_WINDOW_DAYS)->timestamp,
            $notice->prigovorDeadlineAt()->timestamp,
        );

        $snapshot = implode("\n", array_merge($notice->reasons_snapshot ?? [], [$notice->note_snapshot]));
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $snapshot);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $snapshot);
        $this->assertStringContainsString('Nedostaje izvod', $snapshot);
        $this->assertStringContainsString('Nema M4', $snapshot);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $snapshot);
        $this->assertStringNotContainsString(trim(EliminatoryProfileConfig::YOUTH_NOTE_PREFIX), $snapshot);
        $this->assertStringNotContainsString('{', (string) $notice->note_snapshot);
        $this->assertStringNotContainsString('član 10', $snapshot);
        $this->assertStringNotContainsString('članu 10', $snapshot);
        $this->assertFalse(app(ApplicationEliminatoryCheckService::class)->scoringIsAllowed($application));

        Mail::assertSent(ApplicationEliminatoryAppealNoticeMail::class, function (ApplicationEliminatoryAppealNoticeMail $mail) use ($application) {
            $html = $mail->render();

            $this->assertTrue($mail->application->is($application));
            $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $html);
            $this->assertStringContainsString('Nedostaje izvod', $html);
            $this->assertStringContainsString('isključivo putem Platforme', $html);
            $this->assertStringContainsString('Prigovor nije dopuna prijave', $html);
            $this->assertStringContainsString('Prijava ostaje podnesena', $html);
            $this->assertStringContainsString('Komisija za podršku preduzetništvu mladih', $html);
            $this->assertStringContainsString('Poštovani/a', $html);
            $this->assertYouthCopyHasNoGenderedApplicantTerms($html);
            $this->assertStringNotContainsString('član 10', $html);
            $this->assertStringNotContainsString('članu 10', $html);
            $this->assertStringNotContainsString('ženskom preduzetništvu', $html);
            $this->assertStringNotContainsString('Poštovana ', $html);
            $this->assertStringNotContainsString('odbila Vašu prijavu', $html);
            $this->assertStringNotContainsString('konačno odbijena', $html);
            $this->assertStringNotContainsString(trim(EliminatoryProfileConfig::YOUTH_NOTE_PREFIX), $html);
            $this->assertStringNotContainsString('"1":', $html);

            return true;
        });
        Mail::assertNotSent(ApplicationEliminatoryRejectionMail::class);
    }

    public function test_youth_m3_corrects_popunu_dokumentaciju_before_notice(): void
    {
        $shared = $this->makeYouthReadyContext();
        $this->actingAs($shared['chairman']->user)
            ->post(route('evaluation.eliminatory.confirm', $shared['application']), [
                'criterion_1' => '0',
                'criterion_2' => '1',
                'criterion_3' => '1',
                'note' => 'Nije dostavio popunu dokumentaciju. Nema M4.',
                'confirmation_acknowledged' => '1',
            ])
            ->assertRedirect();

        $sharedApplication = $shared['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice']);
        $sharedParsed = EliminatoryProfileConfig::parseYouthNotes($sharedApplication->eliminatoryCheck->note);
        $this->assertSame('Nije dostavio potpunu dokumentaciju. Nema M4.', $sharedParsed[1]);
        $this->assertSame('', $sharedParsed[2]);
        $this->assertSame('', $sharedParsed[3]);
        $this->assertStringContainsString('Nije dostavio potpunu dokumentaciju', (string) $sharedApplication->eliminatoryNotice->note_snapshot);
        $this->assertStringContainsString('Nema M4.', (string) $sharedApplication->eliminatoryNotice->note_snapshot);
        $this->assertStringNotContainsString('popunu dokumentaciju', mb_strtolower((string) $sharedApplication->eliminatoryNotice->note_snapshot));
        $this->assertStringNotContainsString('popunu dokumentaciju', mb_strtolower((string) $sharedApplication->eliminatoryCheck->note));

        $perCriterion = $this->makeYouthReadyContext();
        $this->actingAs($perCriterion['chairman']->user)
            ->post(route('evaluation.eliminatory.confirm', $perCriterion['application']), [
                'criterion_1' => '0',
                'criterion_2' => '0',
                'criterion_3' => '1',
                'criterion_notes' => [
                    1 => 'Nije dostavio POPUNU DOKUMENTACIJU',
                    2 => 'M4 ostaje nepromijenjen.',
                    3 => '',
                ],
                'confirmation_acknowledged' => '1',
            ])
            ->assertRedirect();

        $perApplication = $perCriterion['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice']);
        $perParsed = EliminatoryProfileConfig::parseYouthNotes($perApplication->eliminatoryCheck->note);
        $this->assertSame('Nije dostavio potpunu dokumentaciju', $perParsed[1]);
        $this->assertSame('M4 ostaje nepromijenjen.', $perParsed[2]);
        $this->assertSame('', $perParsed[3]);
        $this->assertStringContainsString('Nije dostavio potpunu dokumentaciju', (string) $perApplication->eliminatoryNotice->note_snapshot);
        $this->assertStringContainsString('M4 ostaje nepromijenjen.', (string) $perApplication->eliminatoryNotice->note_snapshot);
        $this->assertStringNotContainsString('popunu dokumentaciju', mb_strtolower((string) $perApplication->eliminatoryNotice->note_snapshot));
    }

    public function test_pass_does_not_create_notice(): void
    {
        $ctx = $this->makeYouthReadyContext();
        $this->actingAs($ctx['chairman']->user)
            ->post(route('evaluation.eliminatory.confirm', $ctx['application']), $this->youthPayload())
            ->assertRedirect();

        $this->assertNull($ctx['application']->fresh()->eliminatoryNotice);
        Mail::assertNothingSent();
        $this->assertSame('submitted', $ctx['application']->fresh()->status);
    }

    public function test_owner_can_submit_one_prigovor_on_activated_reasons_only(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $applicant = $application->user;
        $m3Before = $this->m3Snapshot($application);

        $html = $this->actingAs($applicant)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $html);
        $this->assertStringContainsString('Nedostaje izvod', $html);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $html);
        $this->assertStringNotContainsString('name="contested[]"', $html);
        $this->assertStringNotContainsString('Ospori', $html);
        $this->assertSame(1, substr_count($html, 'name="obrazlozenje"'));
        $this->assertStringContainsString('Vaše obrazloženje prigovora', $html);
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $html);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($html);
        $this->assertStringNotContainsString('enctype="multipart/form-data"', $html);
        $this->assertStringNotContainsString('name="document"', $html);
        $this->assertStringNotContainsString('član 10', $html);
        $this->assertStringNotContainsString('ženskom preduzetništvu', $html);
        $this->assertStringNotContainsString('konačno odbijena', $html);
        $this->assertStringNotContainsString(trim(EliminatoryProfileConfig::YOUTH_NOTE_PREFIX), $html);
        $this->assertStringNotContainsString('Vaša prijava je odbijena', $html);

        $this->actingAs($applicant)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => '   ',
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('obrazlozenje');
        $this->assertNull($application->fresh()->prigovor);

        $shared = 'Izvod je već bio u prijavi. M4 je dostavljen uz prijavu.';
        $this->actingAs($applicant)
            ->post(route('applications.prigovor.store', $application), [
                'criterion_obrazlozenja' => [
                    1 => 'Ovo se ne smije kopirati u tri polja.',
                    2 => 'Ni ovo.',
                ],
                'document_type' => 'licna_karta',
                'obrazlozenje' => $shared,
            ])
            ->assertRedirect(route('applications.show', $application));

        $prigovor = $application->fresh()->prigovor;
        $this->assertNotNull($prigovor);
        $this->assertSame(ApplicationPrigovor::STATUS_PODNESEN, $prigovor->status);
        $this->assertSame($applicant->id, $prigovor->submitted_by_user_id);
        $this->assertTrue($prigovor->criterionIsContested(1));
        $this->assertTrue($prigovor->criterionIsContested(2));
        $this->assertNull($prigovor->criterion_3_contested);
        $this->assertTrue(YouthPrigovorObrazlozenje::isShared($prigovor->obrazlozenje));
        $this->assertFalse(YouthPrigovorObrazlozenje::isStructured($prigovor->obrazlozenje));
        $this->assertSame($shared, YouthPrigovorObrazlozenje::sharedText($prigovor->obrazlozenje));
        $this->assertSame('', YouthPrigovorObrazlozenje::explanation($prigovor->obrazlozenje, 1));
        $this->assertSame('', YouthPrigovorObrazlozenje::explanation($prigovor->obrazlozenje, 2));
        $this->assertSame('', YouthPrigovorObrazlozenje::explanation($prigovor->obrazlozenje, 3));
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertSame($m3Before, $this->m3Snapshot($application));
        $this->assertSame(0, ApplicationDocument::query()->where('application_id', $application->id)->count());
        $this->assertFalse(app(ApplicationEliminatoryCheckService::class)->scoringIsAllowed($application->fresh()));

        $shown = $this->actingAs($applicant)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($shown, $shared));
        $this->assertStringNotContainsString('Ovo se ne smije kopirati u tri polja.', $shown);
        $this->assertStringNotContainsString(trim(YouthPrigovorObrazlozenje::PREFIX), $shown);
        $this->assertStringNotContainsString(trim(YouthPrigovorObrazlozenje::SHARED_PREFIX), $shown);
        $this->assertStringNotContainsString('7 dana', $shown);
        $this->assertStringNotContainsString('Ospori', $shown);

        $this->actingAs($applicant)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Drugi pokušaj',
            ])
            ->assertForbidden();
        $this->assertSame(1, ApplicationPrigovor::query()->where('application_id', $application->id)->count());
    }

    public function test_one_activated_criterion_requires_only_that_explanation(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1]));
        $application = $ctx['application'];

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($html, 'name="obrazlozenje"'));
        $this->assertStringContainsString('Vaše obrazloženje prigovora', $html);
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $html);
        $this->assertStringNotContainsString('name="contested[]"', $html);
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $html);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($html);

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => '   ',
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('obrazlozenje');

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Samo prvi kriterijum.',
            ])
            ->assertRedirect(route('applications.show', $application));

        $prigovor = $application->fresh()->prigovor;
        $this->assertTrue($prigovor->criterionIsContested(1));
        $this->assertNull($prigovor->criterion_2_contested);
        $this->assertNull($prigovor->criterion_3_contested);
        $this->assertSame('Samo prvi kriterijum.', YouthPrigovorObrazlozenje::sharedText($prigovor->obrazlozenje));
        $this->assertSame('', YouthPrigovorObrazlozenje::explanation($prigovor->obrazlozenje, 1));

        $notice = $application->fresh(['eliminatoryNotice', 'eliminatoryCheck']);
        $this->assertSame(
            ['Dostavljena je potpuna dokumentacija?'],
            $notice->eliminatoryNotice->reasons_snapshot
        );
        $this->assertSame([1], $notice->eliminatoryCheck->activatedCriterionNumbers());

        $submitted = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $submitted);
        $this->assertStringContainsString('Samo prvi kriterijum.', $submitted);
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $submitted);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $submitted);
        $this->assertSame(1, substr_count($submitted, 'Samo prvi kriterijum.'));
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $submitted);
        $this->assertStringNotContainsString('Ospori', $submitted);
    }

    public function test_inactive_m4_cannot_be_contested_when_only_documentation_is_activated(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1]));
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'contested' => [2],
                'obrazlozenje' => 'Pokušaj osporavanja M4/M4a.',
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('contested');

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'criterion_obrazlozenja' => [
                    2 => 'Pokušaj osporavanja M4/M4a uz stvarni razlog.',
                ],
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('obrazlozenje');

        $this->assertNull($application->fresh()->prigovor);
        $this->assertSame($before, $this->sideEffectsSnapshot($application->fresh()));
    }

    public function test_stored_m4_contested_flag_does_not_appear_when_m3_activated_only_documentation(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1]));
        $application = $ctx['application'];
        $m4Explanation = 'Tekst upisan uz neaktivirani M4/M4a.';
        $this->persistMismatchedYouthPrigovor($application, $m4Explanation);

        $applicantHtml = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $applicantHtml);
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $applicantHtml);
        $this->assertStringNotContainsString($m4Explanation, $applicantHtml);
        $this->assertStringNotContainsString('Ospori', $applicantHtml);

        $commissionHtml = $this->actingAs($ctx['chairman']->user)
            ->get(route('evaluation.create', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $commissionHtml);
        $this->assertStringNotContainsString($m4Explanation, $commissionHtml);
        $this->assertStringNotContainsString('nije osporen', $commissionHtml);
        $this->assertStringContainsString('name="odluka"', $commissionHtml);
        $this->assertStringContainsString('Prigovor prihvaćen', $commissionHtml);
        $this->assertStringNotContainsString('name="criterion_outcomes', $commissionHtml);
        $activatedStart = strpos($commissionHtml, 'Aktivirani kriterijumi i obrazloženja podnosioca:');
        $activatedEnd = strpos($commissionHtml, 'Odluka Komisije o prigovoru', (int) $activatedStart);
        $this->assertNotFalse($activatedStart);
        $this->assertNotFalse($activatedEnd);
        $activated = substr($commissionHtml, $activatedStart, $activatedEnd - $activatedStart);
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $activated);

        $fresh = $application->fresh(['prigovor', 'eliminatoryCheck']);
        $this->assertTrue($fresh->prigovor->criterionIsContested(2));
        $this->assertFalse($fresh->prigovor->criterionIsContested(1));
        $this->assertSame($m4Explanation, YouthPrigovorObrazlozenje::explanation($fresh->prigovor->obrazlozenje, 2));
        $this->assertSame('', YouthPrigovorObrazlozenje::explanation($fresh->prigovor->obrazlozenje, 1));
        $this->assertSame([1], $fresh->eliminatoryCheck->activatedCriterionNumbers());
    }

    public function test_two_activated_criteria_require_each_explanation(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1, 2]));
        $application = $ctx['application'];

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($html, 'name="obrazlozenje"'));
        $this->assertStringContainsString('Vaše obrazloženje prigovora', $html);
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $html);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($html);

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => '',
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('obrazlozenje');
        $this->assertNull($application->fresh()->prigovor);

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Zajedničko obrazloženje za dva kriterijuma.',
            ])
            ->assertRedirect(route('applications.show', $application));

        $prigovor = $application->fresh()->prigovor;
        $this->assertTrue($prigovor->criterionIsContested(1));
        $this->assertTrue($prigovor->criterionIsContested(2));
        $this->assertNull($prigovor->criterion_3_contested);

        $submitted = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $submitted);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $submitted);
        $this->assertSame(1, substr_count($submitted, 'Zajedničko obrazloženje za dva kriterijuma.'));
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $submitted);
        $this->assertSame(
            [1, 2],
            $application->fresh('eliminatoryCheck')->eliminatoryCheck->activatedCriterionNumbers()
        );
    }

    public function test_three_activated_criteria_require_each_explanation(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1, 2, 3]));
        $application = $ctx['application'];

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($html, 'name="obrazlozenje"'));
        $this->assertStringContainsString('Vaše obrazloženje prigovora', $html);
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $html);
        $this->assertStringContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
        $this->assertStringNotContainsString('name="contested[]"', $html);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($html);

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => '   ',
            ])
            ->assertRedirect(route('applications.show', $application))
            ->assertSessionHasErrors('obrazlozenje');
        $this->assertNull($application->fresh()->prigovor);

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Zajedničko obrazloženje za tri kriterijuma.',
            ])
            ->assertRedirect(route('applications.show', $application));

        $prigovor = $application->fresh()->prigovor;
        $this->assertTrue($prigovor->criterionIsContested(1));
        $this->assertTrue($prigovor->criterionIsContested(2));
        $this->assertTrue($prigovor->criterionIsContested(3));
        $this->assertSame('Zajedničko obrazloženje za tri kriterijuma.', YouthPrigovorObrazlozenje::sharedText($prigovor->obrazlozenje));
        $this->assertSame([1 => '', 2 => '', 3 => ''], YouthPrigovorObrazlozenje::parse($prigovor->obrazlozenje));

        $card = $this->m3PrigovorCard($ctx['chairman']->user, $application->fresh());
        $this->assertSame(1, substr_count($card, 'Zajedničko obrazloženje za tri kriterijuma.'));
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $card);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $card);
        $this->assertStringContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $card);
        $this->assertStringContainsString('Rok za Prigovor:', $card);
        $this->assertStringNotContainsString('name="criterion_outcomes', $card);
    }

    public function test_historical_per_criterion_prigovor_explanations_stay_separate(): void
    {
        $ctx = $this->confirmYouthFail($this->youthFailPayload([1, 2]));
        $application = $ctx['application'];
        $stored = YouthPrigovorObrazlozenje::compose([
            1 => 'Istorijski izvod.',
            2 => 'Istorijski M4.',
            3 => '',
        ]);
        $prigovor = ApplicationPrigovor::create([
            'application_id' => $application->id,
            'obrazlozenje' => $stored,
            'status' => ApplicationPrigovor::STATUS_PODNESEN,
            'submitted_at' => now(),
            'submitted_by_user_id' => $application->user_id,
            'eliminatory_reason_remaining' => true,
            'criterion_1_contested' => true,
            'criterion_2_contested' => true,
            'criterion_3_contested' => null,
        ]);

        $applicantHtml = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Istorijski izvod.', $applicantHtml);
        $this->assertStringContainsString('Istorijski M4.', $applicantHtml);
        $this->assertStringNotContainsString('Vaše obrazloženje prigovora', $applicantHtml);

        $card = $this->m3PrigovorCard($ctx['chairman']->user, $application);
        $this->assertStringContainsString('Obrazloženje podnosioca: Istorijski izvod.', $card);
        $this->assertStringContainsString('Obrazloženje podnosioca: Istorijski M4.', $card);
        $this->assertStringNotContainsString('Obrazloženje prigovora', $card);
        $this->assertSame($stored, $prigovor->fresh()->obrazlozenje);
        $this->assertSame('podnesen', $prigovor->fresh()->status);
    }

    public function test_youth_notice_form_mail_and_forbidden_copy_is_gender_neutral(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application']->fresh(['user', 'competition.upNumber', 'eliminatoryCheck', 'eliminatoryNotice']);

        $formHtml = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertYouthCopyHasNoGenderedApplicantTerms($formHtml);
        $this->assertStringContainsString('Vaše obrazloženje prigovora', $formHtml);
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $formHtml);

        Mail::assertSent(ApplicationEliminatoryAppealNoticeMail::class, function (ApplicationEliminatoryAppealNoticeMail $mail) {
            $this->assertYouthCopyHasNoGenderedApplicantTerms($mail->render());

            return true;
        });

        $application->setRelation('user', null);
        $noticeMail = new ApplicationEliminatoryAppealNoticeMail($application, $application->eliminatoryNotice);
        $this->assertSame('podnosilac prijave', $noticeMail->recipientName);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($noticeMail->render());
        $this->assertStringContainsString('Poštovani/a podnosilac prijave', $noticeMail->render());
    }

    public function test_non_owner_cannot_submit_and_inactive_criterion_is_rejected(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $stranger = $this->userWithRole('korisnik');

        $forbidden = $this->actingAs($stranger)
            ->post(route('applications.prigovor.store', $application), [
                'contested' => [1],
                'obrazlozenje' => 'Tuđi prigovor',
            ]);
        $forbidden->assertForbidden();
        $forbiddenMessage = $forbidden->exception?->getMessage() ?? $forbidden->getContent();
        $this->assertStringContainsString(ApplicationPrigovorService::YOUTH_OWNER_ONLY_MESSAGE, $forbiddenMessage);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($forbiddenMessage);

        $this->actingAs($application->user)
            ->from(route('applications.show', $application))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Zajednički tekst',
                'criterion_obrazlozenja' => [
                    3 => 'Neaktiviran',
                ],
            ])
            ->assertRedirect(route('applications.show', $application));

        $this->assertNotNull($application->fresh()->prigovor);
        $this->assertSame('Zajednički tekst', YouthPrigovorObrazlozenje::sharedText($application->fresh()->prigovor->obrazlozenje));
        $this->assertNull($application->fresh()->prigovor->criterion_3_contested);

        $ctxAgain = $this->confirmYouthFail();
        $second = $ctxAgain['application'];
        $this->actingAs($second->user)
            ->from(route('applications.show', $second))
            ->post(route('applications.prigovor.store', $second), [
                'contested' => [3],
                'obrazlozenje' => 'Pokušaj neaktiviranog kriterijuma.',
            ])
            ->assertRedirect(route('applications.show', $second))
            ->assertSessionHasErrors('contested');

        $kept = 'Tekst koji ostaje u polju';
        $this->actingAs($second->user)
            ->from(route('applications.show', $second))
            ->post(route('applications.prigovor.store', $second), [
                'obrazlozenje' => '   ',
            ])
            ->assertRedirect(route('applications.show', $second))
            ->assertSessionHasErrors('obrazlozenje');
        $this->actingAs($second->user)
            ->from(route('applications.show', $second))
            ->post(route('applications.prigovor.store', $second), [
                'contested' => [3],
                'obrazlozenje' => $kept,
            ])
            ->assertRedirect(route('applications.show', $second))
            ->assertSessionHasErrors('contested');
        $redisplayed = $this->actingAs($second->user)
            ->get(route('applications.show', $second))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($kept, $redisplayed);
        $this->assertNull($second->fresh()->prigovor);
    }

    public function test_failed_mail_does_not_move_sent_at_or_deadline(): void
    {
        Mail::swap(new class
        {
            public function to($users)
            {
                throw new \RuntimeException('smtp failure');
            }
        });

        $ctx = $this->makeYouthReadyContext();
        $this->actingAs($ctx['chairman']->user)
            ->post(route('evaluation.eliminatory.confirm', $ctx['application']), $this->youthFailPayload())
            ->assertRedirect();

        $application = $ctx['application']->fresh(['eliminatoryNotice']);
        $notice = $application->eliminatoryNotice;
        $this->assertNotNull($notice?->sent_at);
        $originalSent = $notice->sent_at->copy();
        $this->assertNull($notice->mail_sent_at);
        $this->assertNotNull($notice->mail_failed_at);
        $this->assertTrue($notice->prigovorWindowIsOpen());
        $this->assertSame(
            $originalSent->copy()->addDays(ApplicationEliminatoryNotice::APPEAL_WINDOW_DAYS)->timestamp,
            $notice->prigovorDeadlineAt()->timestamp,
        );
        $this->assertSame('submitted', $application->status);
    }

    public function test_submit_is_allowed_at_exact_three_day_boundary(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $originalSent = $application->eliminatoryNotice->sent_at->copy();

        $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk();
        $this->assertSame(
            $originalSent->timestamp,
            $application->fresh()->eliminatoryNotice->sent_at->timestamp
        );

        $this->travelTo($originalSent->copy()->addDays(ApplicationEliminatoryNotice::APPEAL_WINDOW_DAYS)->subSecond());
        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload())
            ->assertRedirect(route('applications.show', $application));
        $this->assertNotNull($application->fresh()->prigovor);
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertSame(
            $originalSent->timestamp,
            $application->fresh()->eliminatoryNotice->sent_at->timestamp
        );
    }

    public function test_submit_is_forbidden_immediately_after_deadline(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload())
            ->assertForbidden();

        $this->assertNull($application->fresh()->prigovor);
        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertFalse(app(ApplicationEliminatoryCheckService::class)->scoringIsAllowed($application->fresh()));
    }

    public function test_owner_view_and_commission_index_finalize_expired_window_idempotently(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $m3Before = $this->m3Snapshot($application);

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk();

        $rejected = $application->fresh();
        $this->assertSame('rejected', $rejected->status);
        $this->assertNotEmpty($rejected->rejection_reason);
        $reason = $rejected->rejection_reason;
        $this->assertSame($m3Before, $this->m3Snapshot($application));

        $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk();
        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertSame($reason, $application->fresh()->rejection_reason);

        $ctx2 = $this->confirmYouthFail();
        $this->travel(3)->days();
        $this->travel(1)->seconds();
        $this->actingAs($ctx2['chairman']->user)
            ->get(route('evaluation.index'))
            ->assertOk();
        $this->assertSame('rejected', $ctx2['application']->fresh()->status);

        app(ApplicationYouthAppealWindowService::class)->finalizeExpiredWithoutPrigovor($ctx2['application']->fresh());
        $this->assertSame('rejected', $ctx2['application']->fresh()->status);
        $this->assertFalse(app(ApplicationEliminatoryCheckService::class)->scoringIsAllowed($ctx2['application']->fresh()));
    }

    public function test_timely_prigovor_keeps_submitted_and_shows_chairman_decision_form(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Prvi razlog. Drugi razlog.',
            ])
            ->assertRedirect();

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk();
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertTrue($application->fresh()->prigovor->isPodnesen());

        $html = $this->actingAs($ctx['chairman']->user)
            ->get(route('evaluation.create', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Prvi razlog', $html);
        $this->assertStringContainsString('Evidentiraj odluku Komisije', $html);
        $this->assertStringContainsString('7 kalendarskih dana od prijema', $html);
        $this->assertYouthCopyHasNoGenderedApplicantTerms($html);
        $this->assertStringContainsString('name="odluka"', $html);
        $this->assertStringContainsString('Prigovor prihvaćen', $html);
        $this->assertStringContainsString('Prigovor odbijen', $html);
        $this->assertStringNotContainsString('name="criterion_outcomes', $html);
        $this->assertStringNotContainsString('Odluka Komisije nije dostupna u ovom koraku', $html);
        $this->assertFalse(app(ApplicationEliminatoryCheckService::class)->scoringIsAllowed($application->fresh()));
    }

    public function test_unauthorized_evaluation_create_does_not_finalize_expired_foreign_application(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);
        $stranger = $this->userWithRole('korisnik');

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($stranger)
            ->get(route('evaluation.create', $application))
            ->assertForbidden();

        $this->assertSame($before, $this->sideEffectsSnapshot($application->fresh()));
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertNull($application->fresh()->rejection_reason);
        $this->assertNull($application->fresh()->prigovor);
    }

    public function test_other_commission_member_evaluation_show_does_not_finalize_application(): void
    {
        $ctx = $this->confirmYouthFail();
        $other = $this->makeYouthReadyContext();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($other['chairman']->user)
            ->get(route('evaluation.show', $application))
            ->assertForbidden();

        $this->assertSame($before, $this->sideEffectsSnapshot($application->fresh()));
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertNull($application->fresh()->prigovor);
    }

    public function test_owner_and_own_commission_member_can_lazy_finalize_expired_window(): void
    {
        $ownerCtx = $this->confirmYouthFail();
        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $this->actingAs($ownerCtx['application']->user)
            ->get(route('applications.show', $ownerCtx['application']))
            ->assertOk();
        $this->assertSame('rejected', $ownerCtx['application']->fresh()->status);
        $this->assertNotEmpty($ownerCtx['application']->fresh()->rejection_reason);
        $this->assertNull($ownerCtx['application']->fresh()->prigovor);

        $memberCtx = $this->confirmYouthFail();
        $this->travel(3)->days();
        $this->travel(1)->seconds();
        $this->actingAs($memberCtx['chairman']->user)
            ->get(route('evaluation.create', $memberCtx['application']))
            ->assertOk();
        $this->assertSame('rejected', $memberCtx['application']->fresh()->status);
        $this->assertNull($memberCtx['application']->fresh()->prigovor);

        $showCtx = $this->confirmYouthFail();
        $this->travel(3)->days();
        $this->travel(1)->seconds();
        $this->actingAs($showCtx['chairman']->user)
            ->get(route('evaluation.show', $showCtx['application']))
            ->assertRedirect(route('evaluation.create', $showCtx['application']));
        $this->assertSame('rejected', $showCtx['application']->fresh()->status);
        $this->assertNull($showCtx['application']->fresh()->prigovor);
    }

    public function test_youth_submit_requires_submitted_status(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $application->status = 'evaluated';
        $application->save();

        $response = $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload());

        $response->assertForbidden();
        $this->assertStringContainsString(
            ApplicationPrigovorService::NOT_SUBMITTED_MESSAGE,
            $response->exception?->getMessage() ?? $response->getContent()
        );
        $this->assertNull($application->fresh()->prigovor);
        $this->assertSame('evaluated', $application->fresh()->status);

        $after = $this->sideEffectsSnapshot($application->fresh());
        $this->assertSame($before['m3'], $after['m3']);
        $this->assertSame($before['sent_at'], $after['sent_at']);
        $this->assertSame($before['documents'], $after['documents']);
        $this->assertSame($before['scores'], $after['scores']);
    }

    public function test_timely_submit_keeps_submitted_then_finalize_is_noop(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload())
            ->assertRedirect(route('applications.show', $application));

        $fresh = $application->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertSame(ApplicationPrigovor::STATUS_PODNESEN, $fresh->prigovor->status);
        $this->assertNull($fresh->rejection_reason);

        $this->travel(3)->days();
        $this->travel(1)->seconds();
        app(ApplicationYouthAppealWindowService::class)->finalizeExpiredWithoutPrigovor($fresh);

        $afterFinalize = $application->fresh();
        $this->assertSame('submitted', $afterFinalize->status);
        $this->assertSame(ApplicationPrigovor::STATUS_PODNESEN, $afterFinalize->prigovor->status);
        $this->assertNull($afterFinalize->rejection_reason);
        $this->assertSame(1, ApplicationPrigovor::query()->where('application_id', $application->id)->count());
        $this->assertSame($before['m3'], $this->sideEffectsSnapshot($afterFinalize)['m3']);
        $this->assertSame($before['sent_at'], $this->sideEffectsSnapshot($afterFinalize)['sent_at']);
        $this->assertSame($before['documents'], $this->sideEffectsSnapshot($afterFinalize)['documents']);
        $this->assertSame($before['scores'], $this->sideEffectsSnapshot($afterFinalize)['scores']);
    }

    public function test_expired_submit_does_not_create_prigovor_and_rejects(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $response = $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload());

        $response->assertForbidden();
        $this->assertStringContainsString(
            ApplicationPrigovorService::WINDOW_CLOSED_MESSAGE,
            $response->exception?->getMessage() ?? $response->getContent()
        );
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());

        $fresh = $application->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertNotEmpty($fresh->rejection_reason);
        $this->assertNull($fresh->prigovor);
        $this->assertFalse(
            $fresh->status === 'rejected' && $fresh->prigovor?->status === ApplicationPrigovor::STATUS_PODNESEN
        );

        $after = $this->sideEffectsSnapshot($fresh);
        $this->assertSame($before['m3'], $after['m3']);
        $this->assertSame($before['sent_at'], $after['sent_at']);
        $this->assertSame($before['documents'], $after['documents']);
        $this->assertSame($before['scores'], $after['scores']);
    }

    public function test_rejected_application_cannot_gain_new_podnesen_prigovor(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];

        $this->travel(3)->days();
        $this->travel(1)->seconds();
        app(ApplicationYouthAppealWindowService::class)->finalizeExpiredWithoutPrigovor($application);
        $this->assertSame('rejected', $application->fresh()->status);

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload())
            ->assertForbidden();

        $fresh = $application->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertNull($fresh->prigovor);
        $this->assertSame(0, ApplicationPrigovor::query()->where('application_id', $application->id)->count());
    }

    public function test_repeated_finalize_is_idempotent(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->travel(3)->days();
        $this->travel(1)->seconds();

        $service = app(ApplicationYouthAppealWindowService::class);
        $service->finalizeExpiredWithoutPrigovor($application);
        $first = $application->fresh();
        $reason = $first->rejection_reason;
        $this->assertSame('rejected', $first->status);

        $service->finalizeExpiredWithoutPrigovor($first);
        $second = $application->fresh();
        $this->assertSame('rejected', $second->status);
        $this->assertSame($reason, $second->rejection_reason);
        $this->assertNull($second->prigovor);

        $after = $this->sideEffectsSnapshot($second);
        $this->assertSame($before['m3'], $after['m3']);
        $this->assertSame($before['sent_at'], $after['sent_at']);
        $this->assertSame($before['documents'], $after['documents']);
        $this->assertSame($before['scores'], $after['scores']);
    }

    public function test_sequential_duplicate_submit_keeps_one_row_and_controlled_message(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application'];
        $before = $this->sideEffectsSnapshot($application);

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), $this->youthPrigovorPayload())
            ->assertRedirect();

        $duplicate = $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Drugi paralelni pokušaj',
            ]);

        $duplicate->assertForbidden();
        $this->assertStringContainsString(
            ApplicationPrigovorService::ALREADY_SUBMITTED_MESSAGE,
            $duplicate->exception?->getMessage() ?? $duplicate->getContent()
        );
        $this->assertStringNotContainsString('SQLSTATE', $duplicate->getContent());
        $this->assertStringNotContainsString('Duplicate entry', $duplicate->getContent());
        $this->assertSame(1, ApplicationPrigovor::query()->where('application_id', $application->id)->count());
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertSame(ApplicationPrigovor::STATUS_PODNESEN, $application->fresh()->prigovor->status);

        try {
            ApplicationPrigovor::create([
                'application_id' => $application->id,
                'obrazlozenje' => 'direktni duplikat',
                'status' => ApplicationPrigovor::STATUS_PODNESEN,
                'submitted_at' => now(),
                'submitted_by_user_id' => $application->user_id,
                'eliminatory_reason_remaining' => true,
            ]);
            $this->fail('Očekivan unique QueryException za apg_application_id_unique.');
        } catch (QueryException $e) {
            $this->assertSame(1062, (int) ($e->errorInfo[1] ?? 0));
            $this->assertStringContainsString('apg_application_id_unique', strtolower($e->getMessage()));
        }

        $after = $this->sideEffectsSnapshot($application->fresh());
        $this->assertSame($before['m3'], $after['m3']);
        $this->assertSame($before['sent_at'], $after['sent_at']);
        $this->assertSame($before['documents'], $after['documents']);
        $this->assertSame($before['scores'], $after['scores']);
        $this->assertSame(1, ApplicationPrigovor::query()->where('application_id', $application->id)->count());
    }

    /**
     * Windows PHPUnit + RefreshDatabase drži setup u jednoj konekciji/transakciji.
     * Druga MySQL konekcija ne vidi uncommitted redove, a lockForUpdate na istoj niti
     * bi čekao zauvijek. Stvarni dvokonekcijski race zato nije pouzdano moguć ovdje.
     * Unique 1062 se klasifikuje samo za apg_application_id_unique.
     */
    public function test_duplicate_prigovor_constraint_classifier_does_not_swallow_other_errors(): void
    {
        $service = app(ApplicationPrigovorService::class);
        $method = new \ReflectionMethod(ApplicationPrigovorService::class, 'isDuplicatePrigovorConstraint');
        $method->setAccessible(true);

        $unique = $this->queryException(
            '23000',
            1062,
            "Duplicate entry '12' for key 'application_prigovors.apg_application_id_unique'",
        );
        $otherUnique = $this->queryException(
            '23000',
            1062,
            "Duplicate entry 'x' for key 'some_other_unique'",
        );
        $deadlock = $this->queryException('40001', 1213, 'Deadlock found when trying to get lock');

        $this->assertTrue($method->invoke($service, $unique));
        $this->assertFalse($method->invoke($service, $otherUnique));
        $this->assertFalse($method->invoke($service, $deadlock));
    }

    public function test_structured_obrazlozenje_helpers_do_not_throw_on_invalid_content(): void
    {
        $this->assertSame([1 => '', 2 => '', 3 => ''], YouthPrigovorObrazlozenje::parse('običan ženski tekst'));
        $this->assertSame([1 => '', 2 => '', 3 => ''], YouthPrigovorObrazlozenje::parse(YouthPrigovorObrazlozenje::PREFIX.'{not-json'));
        $this->assertSame([1 => '', 2 => '', 3 => ''], YouthPrigovorObrazlozenje::parse(null));
        $composed = YouthPrigovorObrazlozenje::compose([1 => ' A ', 3 => 'C']);
        $this->assertSame([1 => 'A', 2 => '', 3 => 'C'], YouthPrigovorObrazlozenje::parse($composed));
    }

    public function test_womens_submit_still_stores_plain_text_and_null_contested(): void
    {
        $commission = Commission::create([
            'name' => 'Zenska notice '.uniqid(),
            'year' => 2026,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
            'profile_type' => 'zensko',
        ]);
        $komisijaRole = Role::where('name', 'komisija')->firstOrFail();
        $types = ['opstina', 'opstina', 'opstina', 'udruzenje', 'zene_mreza'];
        $president = null;
        for ($i = 0; $i < 5; $i++) {
            $user = User::factory()->create([
                'role_id' => $komisijaRole->id,
                'activation_status' => 'active',
                'email_verified_at' => now(),
            ]);
            $member = CommissionMember::create([
                'commission_id' => $commission->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'position' => $i === 0 ? 'predsjednik' : 'clan',
                'member_type' => $types[$i],
                'status' => 'active',
            ]);
            if ($i === 0) {
                $president = $member;
            }
        }
        $competition = Competition::create([
            'title' => 'Zensko notice '.uniqid(),
            'description' => 'Opis',
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->subDays(5)->toDateString(),
            'type' => 'zensko',
            'status' => 'published',
            'year' => 2026,
            'budget' => 10000,
            'deadline_days' => 20,
            'published_at' => now()->subDays(30),
            'commission_id' => $commission->id,
        ]);
        UpNumber::create(['competition_id' => $competition->id, 'number' => 'UP-Z-'.uniqid()]);
        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $this->userWithRole('korisnik')->id,
            'business_plan_name' => 'Plan zensko notice',
            'applicant_type' => 'preduzetnica',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'submitted_at' => now()->subDays(25),
        ]);

        $this->actingAs($president->user)
            ->post(route('evaluation.eliminatory.confirm', $application), [
                'criterion_1' => '1',
                'criterion_2' => '0',
                'criterion_3' => '1',
                'note' => 'Ne prolazi kriterijum 2',
                'confirmation_acknowledged' => '1',
            ])
            ->assertRedirect();

        Mail::assertSent(ApplicationEliminatoryRejectionMail::class);
        Mail::assertNotSent(ApplicationEliminatoryAppealNoticeMail::class);

        $womensForbidden = $this->actingAs($this->userWithRole('korisnik'))
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Tuđi prigovor',
            ]);
        $womensForbidden->assertForbidden();
        $this->assertStringContainsString(
            ApplicationPrigovorService::OWNER_ONLY_MESSAGE,
            $womensForbidden->exception?->getMessage() ?? $womensForbidden->getContent()
        );

        $this->actingAs($application->user)
            ->post(route('applications.prigovor.store', $application), [
                'obrazlozenje' => 'Molim preispitivanje.',
                'contested' => [2],
            ])
            ->assertRedirect();

        $prigovor = $application->fresh()->prigovor;
        $this->assertSame('Molim preispitivanje.', $prigovor->obrazlozenje);
        $this->assertFalse(YouthPrigovorObrazlozenje::isStructured($prigovor->obrazlozenje));
        $this->assertNull($prigovor->criterion_1_contested);
        $this->assertNull($prigovor->criterion_2_contested);
        $this->assertNull($prigovor->criterion_3_contested);
        $this->assertSame('submitted', $application->fresh()->status);

        $this->travel(3)->days();
        $this->travel(1)->seconds();
        $this->actingAs($application->user)->get(route('applications.show', $application))->assertOk();
        $this->assertSame('submitted', $application->fresh()->status);
    }

    public function test_pm_applicant_shows_shared_commission_explanation_once_for_three_criteria(): void
    {
        $explanation = "Zajednička napomena komisije.\nIsta za sva tri kriterijuma.";
        $ctx = $this->confirmYouthFail([
            'criterion_1' => '0',
            'criterion_2' => '0',
            'criterion_3' => '0',
            'note' => $explanation,
            'confirmation_acknowledged' => '1',
        ]);
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);

        $this->assertSame($explanation, $parsed[1]);
        $this->assertSame($explanation, $parsed[2]);
        $this->assertSame($explanation, $parsed[3]);
        $this->assertApplicantSharedExplanationShownOnce($application, $explanation, [
            'Dostavljena je potpuna dokumentacija?',
            'Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?',
            'Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?',
        ]);
    }

    public function test_pm_applicant_shows_shared_commission_explanation_once_for_one_criterion(): void
    {
        $explanation = 'Zajednička napomena samo za dokumentaciju.';
        $ctx = $this->confirmYouthFail([
            'criterion_1' => '0',
            'criterion_2' => '1',
            'criterion_3' => '1',
            'note' => $explanation,
            'confirmation_acknowledged' => '1',
        ]);
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);

        $this->assertSame($explanation, $parsed[1]);
        $this->assertSame('', $parsed[2]);
        $this->assertSame('', $parsed[3]);
        $this->assertApplicantSharedExplanationShownOnce($application, $explanation, [
            'Dostavljena je potpuna dokumentacija?',
        ]);
        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $html);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
    }

    public function test_pm_applicant_omits_empty_commission_explanation_block(): void
    {
        $ctx = $this->makeYouthReadyContext();
        $application = $ctx['application'];
        $check = $application->eliminatoryCheck()->create([
            'criterion_1' => false,
            'criterion_2' => false,
            'criterion_3' => false,
            'note' => EliminatoryProfileConfig::composeYouthNotes([1 => '', 2 => '', 3 => '']),
            'confirmed_at' => now(),
            'confirmed_by_commission_member_id' => $ctx['chairman']->id,
            'confirmed_by_user_id' => $ctx['chairman']->user_id,
            'confirmed_by_name' => $ctx['chairman']->name,
        ]);
        $notice = ApplicationEliminatoryNotice::create([
            'application_id' => $application->id,
            'eliminatory_check_id' => $check->id,
            'sent_at' => now(),
            'portal_recorded_at' => now(),
            'reasons_snapshot' => $check->failedCriterionLabels(),
            'note_snapshot' => '',
        ]);

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('Zajedničko obrazloženje Komisije', $html);
        $this->assertStringNotContainsString('Obrazloženje Komisije:', $html);
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $html);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $html);
        $this->assertStringContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $html);
        $this->assertStringContainsString('Rok ističe '.$notice->prigovorDeadlineAt()->format('d.m.Y. H:i'), $html);
        $this->assertSame(1, substr_count($html, 'name="obrazlozenje"'));
        $this->assertStringNotContainsString('name="criterion_obrazlozenja', $html);
        $this->assertStringContainsString('Podnesi Prigovor', $html);
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertNull($application->fresh()->prigovor);
    }

    public function test_pm_applicant_keeps_distinct_commission_explanations_on_their_criteria(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);
        $deadline = $application->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i');
        $statusBefore = $application->status;

        $this->assertSame('Nedostaje izvod', $parsed[1]);
        $this->assertSame('Nema M4', $parsed[2]);
        $this->assertNotSame($parsed[1], $parsed[2]);

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('Zajedničko obrazloženje Komisije', $html);
        $this->assertSame(1, substr_count($html, 'Obrazloženje Komisije: Nedostaje izvod'));
        $this->assertSame(1, substr_count($html, 'Obrazloženje Komisije: Nema M4'));
        $this->assertStringContainsString('Rok ističe '.$deadline, $html);
        $this->assertSame($statusBefore, $application->fresh()->status);
        $this->assertNull($application->fresh()->prigovor);
        $this->assertSame($deadline, $application->fresh()->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i'));
    }

    public function test_m3_prigovor_shows_shared_note_once_below_three_activated_criteria(): void
    {
        $explanation = "Zajednička napomena obrasca M3.\nIsta za sva tri kriterijuma.";
        $ctx = $this->confirmYouthFail([
            'criterion_1' => '0',
            'criterion_2' => '0',
            'criterion_3' => '0',
            'note' => $explanation,
            'confirmation_acknowledged' => '1',
        ]);
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);

        $this->assertSame($explanation, $parsed[1]);
        $this->assertSame($explanation, $parsed[2]);
        $this->assertSame($explanation, $parsed[3]);
        $this->assertM3PrigovorShowsSharedExplanationOnce($ctx['chairman']->user, $application, $explanation, [
            'Dostavljena je potpuna dokumentacija?',
            'Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?',
            'Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?',
        ]);
    }

    public function test_m3_prigovor_shows_shared_note_once_for_one_activated_criterion(): void
    {
        $explanation = 'Zajednička napomena samo za dokumentaciju na M3.';
        $ctx = $this->confirmYouthFail([
            'criterion_1' => '0',
            'criterion_2' => '1',
            'criterion_3' => '1',
            'note' => $explanation,
            'confirmation_acknowledged' => '1',
        ]);
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);

        $this->assertSame($explanation, $parsed[1]);
        $this->assertSame('', $parsed[2]);
        $this->assertSame('', $parsed[3]);

        $card = $this->assertM3PrigovorShowsSharedExplanationOnce($ctx['chairman']->user, $application, $explanation, [
            'Dostavljena je potpuna dokumentacija?',
        ]);
        $this->assertStringNotContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $card);
        $this->assertStringNotContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $card);
    }

    public function test_m3_prigovor_keeps_distinct_historical_explanations_on_their_criteria(): void
    {
        $ctx = $this->confirmYouthFail();
        $application = $ctx['application']->fresh(['eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);
        $parsed = EliminatoryProfileConfig::parseYouthNotes($application->eliminatoryCheck->note);
        $deadline = $application->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i');
        $sentAt = $application->eliminatoryNotice->sent_at?->timestamp;

        $this->assertSame('Nedostaje izvod', $parsed[1]);
        $this->assertSame('Nema M4', $parsed[2]);
        $this->assertNotSame($parsed[1], $parsed[2]);

        $card = $this->m3PrigovorCard($ctx['chairman']->user, $application);

        $this->assertStringNotContainsString('Zajedničko obrazloženje Komisije', $card);
        $this->assertSame(1, substr_count($card, 'Obrazloženje Komisije: Nedostaje izvod'));
        $this->assertSame(1, substr_count($card, 'Obrazloženje Komisije: Nema M4'));
        $documentation = strpos($card, 'Dostavljena je potpuna dokumentacija?');
        $m4 = strpos($card, 'Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?');
        $firstExplanation = strpos($card, 'Obrazloženje Komisije: Nedostaje izvod');
        $secondExplanation = strpos($card, 'Obrazloženje Komisije: Nema M4');
        $this->assertNotFalse($documentation);
        $this->assertNotFalse($m4);
        $this->assertTrue($documentation < $firstExplanation && $firstExplanation < $m4 && $m4 < $secondExplanation);
        $this->assertStringContainsString('Rok za Prigovor: '.$deadline, $card);
        $this->assertStringContainsString('Prigovor još nije podnesen. Rok je otvoren.', $card);
        $fresh = $application->fresh(['eliminatoryNotice', 'prigovor']);
        $this->assertSame('submitted', $fresh->status);
        $this->assertNull($fresh->prigovor);
        $this->assertSame($sentAt, $fresh->eliminatoryNotice->sent_at?->timestamp);
        $this->assertSame($deadline, $fresh->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i'));
    }

    public function test_m3_prigovor_omits_empty_shared_explanation_and_keeps_open_deadline(): void
    {
        $ctx = $this->makeYouthReadyContext();
        $application = $ctx['application'];
        $check = $application->eliminatoryCheck()->create([
            'criterion_1' => false,
            'criterion_2' => false,
            'criterion_3' => false,
            'note' => EliminatoryProfileConfig::composeYouthNotes([1 => '', 2 => '', 3 => '']),
            'confirmed_at' => now(),
            'confirmed_by_commission_member_id' => $ctx['chairman']->id,
            'confirmed_by_user_id' => $ctx['chairman']->user_id,
            'confirmed_by_name' => $ctx['chairman']->name,
        ]);
        $notice = ApplicationEliminatoryNotice::create([
            'application_id' => $application->id,
            'eliminatory_check_id' => $check->id,
            'sent_at' => now(),
            'portal_recorded_at' => now(),
            'reasons_snapshot' => $check->failedCriterionLabels(),
            'note_snapshot' => '',
        ]);

        $card = $this->m3PrigovorCard($ctx['chairman']->user, $application);

        $this->assertStringNotContainsString('Zajedničko obrazloženje Komisije', $card);
        $this->assertStringNotContainsString('Obrazloženje Komisije:', $card);
        $this->assertStringContainsString('Dostavljena je potpuna dokumentacija?', $card);
        $this->assertStringContainsString('Da li je podnosilac ispunio sve obaveze izvještavanja po osnovu ranije dodijeljenih sredstava Opštine (M4, M4a i prateća dokumentacija)?', $card);
        $this->assertStringContainsString('Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?', $card);
        $this->assertStringContainsString('Rok za Prigovor: '.$notice->prigovorDeadlineAt()->format('d.m.Y. H:i'), $card);
        $this->assertStringContainsString('Prigovor još nije podnesen. Rok je otvoren.', $card);
        $this->assertStringNotContainsString('name="odluka"', $card);
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertNull($application->fresh()->prigovor);
    }

    /**
     * @param  list<string>  $statementsInOrder
     */
    private function assertM3PrigovorShowsSharedExplanationOnce(User $chairman, Application $application, string $explanation, array $statementsInOrder): string
    {
        $notice = $application->eliminatoryNotice;
        $this->assertNotNull($notice);
        $deadline = $notice->prigovorDeadlineAt()->format('d.m.Y. H:i');
        $sentAt = $notice->sent_at?->timestamp;
        $this->assertSame('submitted', $application->status);
        $this->assertNull($application->prigovor);

        $card = $this->m3PrigovorCard($chairman, $application);

        $this->assertSame(1, substr_count($card, 'Zajedničko obrazloženje Komisije'));
        $this->assertSame(1, substr_count($card, $explanation));
        $this->assertStringNotContainsString('Obrazloženje Komisije:', $card);
        $this->assertStringContainsString('Komisija je aktivirala jedan ili više eliminatornih kriterijuma.', $card);
        $this->assertStringContainsString('Rok za Prigovor: '.$deadline, $card);
        $this->assertStringContainsString('Prigovor još nije podnesen. Rok je otvoren.', $card);

        $previous = 0;
        foreach ($statementsInOrder as $statement) {
            $position = strpos($card, $statement);
            $this->assertNotFalse($position);
            $this->assertGreaterThan($previous, $position);
            $previous = $position;
        }
        $heading = strpos($card, 'Zajedničko obrazloženje Komisije');
        $deadlinePosition = strpos($card, 'Rok za Prigovor:');
        $this->assertNotFalse($heading);
        $this->assertNotFalse($deadlinePosition);
        $this->assertGreaterThan($previous, $heading);
        $this->assertGreaterThan($heading, $deadlinePosition);

        $fresh = $application->fresh(['eliminatoryNotice', 'prigovor']);
        $this->assertSame('submitted', $fresh->status);
        $this->assertNull($fresh->prigovor);
        $this->assertSame($sentAt, $fresh->eliminatoryNotice->sent_at?->timestamp);
        $this->assertSame($deadline, $fresh->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i'));

        return $card;
    }

    private function m3PrigovorCard(User $chairman, Application $application): string
    {
        $html = $this->actingAs($chairman)
            ->get(route('evaluation.create', $application))
            ->assertOk()
            ->getContent();
        $start = strpos($html, 'class="kn-prigovor-card');
        $this->assertNotFalse($start, 'Sekcija Prigovor nije prikazana na Obrascu M3.');

        return substr($html, $start);
    }

    /**
     * @param  list<string>  $statementsInOrder
     */
    private function assertApplicantSharedExplanationShownOnce(Application $application, string $explanation, array $statementsInOrder): void
    {
        $notice = $application->eliminatoryNotice;
        $this->assertNotNull($notice);
        $deadline = $notice->prigovorDeadlineAt()->format('d.m.Y. H:i');
        $sentAt = $notice->sent_at?->timestamp;
        $statusBefore = $application->status;
        $this->assertNull($application->prigovor);
        $this->assertSame('submitted', $statusBefore);

        $html = $this->actingAs($application->user)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Zajedničko obrazloženje Komisije'));
        $this->assertSame(1, substr_count($html, $explanation));
        $this->assertStringNotContainsString('Obrazloženje Komisije:', $html);

        $previous = 0;
        foreach ($statementsInOrder as $statement) {
            $position = strpos($html, $statement);
            $this->assertNotFalse($position);
            $this->assertGreaterThan($previous, $position);
            $previous = $position;
        }
        $heading = strpos($html, 'Zajedničko obrazloženje Komisije');
        $this->assertNotFalse($heading);
        $this->assertGreaterThan($previous, $heading);

        $this->assertStringContainsString('Rok ističe '.$deadline, $html);
        $this->assertStringContainsString('Podnesi Prigovor', $html);
        $fresh = $application->fresh(['eliminatoryNotice', 'prigovor']);
        $this->assertSame($statusBefore, $fresh->status);
        $this->assertNull($fresh->prigovor);
        $this->assertSame($sentAt, $fresh->eliminatoryNotice->sent_at?->timestamp);
        $this->assertSame($deadline, $fresh->eliminatoryNotice->prigovorDeadlineAt()->format('d.m.Y. H:i'));
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array{competition: Competition, chairman: CommissionMember, members: list<CommissionMember>, application: Application}
     */
    private function confirmYouthFail(?array $payload = null): array
    {
        $ctx = $this->makeYouthReadyContext();
        $this->actingAs($ctx['chairman']->user)
            ->post(route('evaluation.eliminatory.confirm', $ctx['application']), $payload ?? $this->youthFailPayload())
            ->assertRedirect();

        return $ctx;
    }

    /**
     * @return array{criterion_1: mixed, criterion_2: mixed, criterion_3: mixed, note: ?string, confirmed_at: mixed}
     */
    private function m3Snapshot(Application $application): array
    {
        $check = $application->fresh()->eliminatoryCheck;

        return [
            'criterion_1' => $check->criterion_1,
            'criterion_2' => $check->criterion_2,
            'criterion_3' => $check->criterion_3,
            'note' => $check->note,
            'confirmed_at' => $check->confirmed_at?->timestamp,
        ];
    }

    /**
     * @return array{competition: Competition, chairman: CommissionMember, members: list<CommissionMember>, application: Application}
     */
    private function makeYouthReadyContext(): array
    {
        return $this->makeYouthContext();
    }

    /**
     * @return array{competition: Competition, chairman: CommissionMember, members: list<CommissionMember>, application: Application}
     */
    private function makeYouthContext(): array
    {
        $year = $this->yearSerial++;
        $commission = Commission::create([
            'name' => 'Mladi notice '.$year,
            'year' => $year,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'active',
            'profile_type' => 'omladinsko',
        ]);
        $komisijaRole = Role::where('name', 'komisija')->firstOrFail();
        $members = [];
        for ($seat = 1; $seat <= 3; $seat++) {
            $user = User::factory()->create([
                'role_id' => $komisijaRole->id,
                'activation_status' => 'active',
                'email_verified_at' => now(),
            ]);
            $members[] = CommissionMember::create([
                'commission_id' => $commission->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'position' => $seat === 1 ? 'predsjednik' : 'clan',
                'member_type' => null,
                'canonical_seat_no' => $seat,
                'status' => 'active',
            ]);
        }

        $competition = Competition::create([
            'title' => 'Omladinsko notice '.$year,
            'description' => 'Opis',
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->subDays(5)->toDateString(),
            'type' => 'omladinsko',
            'status' => 'published',
            'year' => $year,
            'call_number' => 1,
            'annual_budget' => '100000.00',
            'budget' => '100000.00',
            'deadline_days' => 20,
            'published_at' => now()->subDays(30),
            'commission_id' => $commission->id,
            'competition_number' => 'UP-N-'.$year,
        ]);
        UpNumber::create(['competition_id' => $competition->id, 'number' => $competition->competition_number]);

        $application = Application::create([
            'competition_id' => $competition->id,
            'user_id' => $this->userWithRole('korisnik')->id,
            'business_plan_name' => 'Plan notice '.$year,
            'applicant_type' => 'fizicko_lice',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'submitted_at' => now()->subDays(25),
        ]);

        return [
            'competition' => $competition->fresh(['commission.activeMembers.user']),
            'chairman' => $members[0]->fresh('user'),
            'members' => $members,
            'application' => $application,
        ];
    }

    /**
     * @param  list<int>  $failed
     * @return array<string, mixed>
     */
    private function youthFailPayload(array $failed = [1, 2]): array
    {
        $notes = [
            1 => in_array(1, $failed, true) ? 'Nedostaje izvod' : '',
            2 => in_array(2, $failed, true) ? 'Nema M4' : '',
            3 => in_array(3, $failed, true) ? 'Nije prioritetna oblast' : '',
        ];

        return $this->youthPayload([
            'criterion_1' => in_array(1, $failed, true) ? '0' : '1',
            'criterion_2' => in_array(2, $failed, true) ? '0' : '1',
            'criterion_3' => in_array(3, $failed, true) ? '0' : '1',
            'criterion_notes' => $notes,
            'confirmation_acknowledged' => '1',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function youthPayload(array $overrides = []): array
    {
        return array_merge([
            'criterion_1' => '1',
            'criterion_2' => '1',
            'criterion_3' => '1',
            'criterion_notes' => [1 => '', 2 => '', 3 => ''],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function youthPrigovorPayload(): array
    {
        return [
            'obrazlozenje' => 'Izvod je već bio u prijavi. M4 je dostavljen uz prijavu.',
        ];
    }

    private function persistMismatchedYouthPrigovor(Application $application, string $m4Explanation): ApplicationPrigovor
    {
        return ApplicationPrigovor::create([
            'application_id' => $application->id,
            'obrazlozenje' => YouthPrigovorObrazlozenje::compose([
                1 => '',
                2 => $m4Explanation,
                3 => '',
            ]),
            'status' => ApplicationPrigovor::STATUS_PODNESEN,
            'submitted_at' => now(),
            'submitted_by_user_id' => $application->user_id,
            'eliminatory_reason_remaining' => true,
            'criterion_1_contested' => false,
            'criterion_2_contested' => true,
            'criterion_3_contested' => null,
        ]);
    }

    /**
     * @return array{
     *     status: string,
     *     rejection_reason: ?string,
     *     m3: array{criterion_1: mixed, criterion_2: mixed, criterion_3: mixed, note: ?string, confirmed_at: mixed},
     *     sent_at: ?int,
     *     notice_id: mixed,
     *     note_snapshot: mixed,
     *     reasons_snapshot: mixed,
     *     documents: int,
     *     scores: int,
     *     prigovor_count: int
     * }
     */
    private function sideEffectsSnapshot(Application $application): array
    {
        $fresh = $application->fresh(['eliminatoryCheck', 'eliminatoryNotice']);
        $notice = $fresh->eliminatoryNotice;

        return [
            'status' => $fresh->status,
            'rejection_reason' => $fresh->rejection_reason,
            'm3' => $this->m3Snapshot($fresh),
            'sent_at' => $notice?->sent_at?->timestamp,
            'notice_id' => $notice?->id,
            'note_snapshot' => $notice?->note_snapshot,
            'reasons_snapshot' => $notice?->reasons_snapshot,
            'documents' => ApplicationDocument::query()->where('application_id', $fresh->id)->count(),
            'scores' => EvaluationScore::query()->where('application_id', $fresh->id)->count(),
            'prigovor_count' => ApplicationPrigovor::query()->where('application_id', $fresh->id)->count(),
        ];
    }

    private function queryException(string $sqlState, int $driverCode, string $message): QueryException
    {
        $previous = new \PDOException('SQLSTATE['.$sqlState.']: '.$message);
        $previous->errorInfo = [$sqlState, $driverCode, $message];

        return new QueryException('mysql', 'insert into application_prigovors', [], $previous);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
            'address' => 'Njegoševa 1',
            'city' => 'Kotor',
        ]);
    }

    private function assertYouthCopyHasNoGenderedApplicantTerms(string $text): void
    {
        $lower = mb_strtolower($text);
        $this->assertStringNotContainsString('podnositeljk', $lower);
        $this->assertStringNotContainsString('preduzetnica', $lower);
        $this->assertStringNotContainsString('podnosioče', $lower);
    }
}
