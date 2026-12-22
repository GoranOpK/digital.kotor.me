<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ArchivedCompetitionRankingController;
use App\Models\Application;
use App\Models\CanonicalAdministrativeEvent;
use App\Models\CanonicalFinalRanking;
use App\Models\CanonicalOutcome;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\Competition;
use App\Models\MmspDecisionDocument;
use App\Models\Role;
use App\Models\User;
use App\Services\CanonicalIndividualScoringService;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArchivedCompetitionRankingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        Mail::fake();
    }

    public function test_archived_mmsp_decision_uses_exact_document_recorded_at_close(): void
    {
        foreach (['closed', 'completed'] as $status) {
            $ctx = $this->historicalMmsp($status, true);
            $competition = $ctx['competition'];
            $actor = $this->userWithRole('admin');
            $paths = [];

            try {
                $original = $this->archivedWord($competition, $actor, 'original stored Word bytes', $paths);
                $later = $this->archivedWord($competition, $actor, 'other stored Word bytes', $paths);
                CanonicalAdministrativeEvent::query()->create([
                    'competition_id' => $competition->id,
                    'action' => CanonicalAdministrativeEvent::COMPETITION_CLOSED,
                    'actor_user_id' => $actor->id,
                    'subject_type' => 'Competition',
                    'subject_id' => $competition->id,
                    'payload' => ['mmsp_decision_document_id' => $original->id],
                ]);

                foreach (['admin', 'superadmin', 'konkurs_admin'] as $role) {
                    $user = $this->userWithRole($role);
                    $this->actingAs($user)->get(route('admin.competitions.show', $competition))
                        ->assertOk()
                        ->assertSee(route('admin.competitions.mmsp-decision-archive', $competition))
                        ->assertDontSee(route('admin.competitions.decision', $competition));
                    $this->assertReadOnlyGet(
                        $ctx,
                        route('admin.competitions.mmsp-decision-archive', $competition),
                        $user,
                        function ($response) use ($original) {
                            $response->assertOk()
                                ->assertSee('data-testid="mmsp-decision-archive-download"', false)
                                ->assertViewHas('document', fn ($document) => $document->id === $original->id)
                                ->assertDontSee('Generiši Word odluku');
                        }
                    );

                    // A forged version query must not select the other document.
                    $this->assertReadOnlyGet(
                        $ctx,
                        route('admin.competitions.mmsp-decision-archive.download', $competition).'?v='.$later->id,
                        $user,
                        function ($response) use ($competition) {
                            $response->assertOk()
                                ->assertDownload('Odluka-o-dodjeli-subvencija-MMSP-'.$competition->year.'-'.$competition->id.'.docx');
                            $this->assertSame('original stored Word bytes', file_get_contents($response->baseResponse->getFile()->getPathname()));
                        }
                    );
                    $this->actingAs($user)->get(route('admin.competitions.decision', $competition))
                        ->assertForbidden();
                }

                Storage::disk('local')->put($original->storage_path, 'corrupted');
                $this->actingAs($actor)->get(route('admin.competitions.mmsp-decision-archive', $competition))
                    ->assertOk()->assertSee('Provjera integriteta')
                    ->assertDontSee('data-testid="mmsp-decision-archive-download"', false);
                $this->get(route('admin.competitions.mmsp-decision-archive.download', $competition))
                    ->assertStatus(409);

                Storage::disk('local')->delete($original->storage_path);
                $this->get(route('admin.competitions.mmsp-decision-archive.download', $competition))
                    ->assertNotFound();
            } finally {
                Storage::disk('local')->delete($paths);
            }
        }
    }

    public function test_mmsp_decision_archive_permissions_and_missing_document(): void
    {
        $closed = $this->historicalMmsp('completed', true);
        $active = $this->historicalMmsp('published', true);
        $youth = $this->historicalYouth('completed', true);
        $women = $this->historicalWomen('completed');
        $admin = $this->userWithRole('konkurs_admin');

        foreach (['admin.competitions.mmsp-decision-archive', 'admin.competitions.mmsp-decision-archive.download'] as $route) {
            foreach ([$active, $youth, $women] as $ctx) {
                $this->actingAs($admin)->get(route($route, $ctx['competition']))->assertForbidden();
            }
            foreach ([$closed['member'], $this->userWithRole('korisnik')] as $user) {
                $this->actingAs($user)->get(route($route, $closed['competition']))->assertForbidden();
            }
        }

        $this->actingAs($admin)->get(route('admin.competitions.mmsp-decision-archive', $closed['competition']))
            ->assertOk()->assertSee('Sačuvana Word odluka nije dostupna.')
            ->assertDontSee('data-testid="mmsp-decision-archive-download"', false);
        $this->get(route('admin.competitions.mmsp-decision-archive.download', $closed['competition']))
            ->assertNotFound();

        $this->get(route('admin.competitions.show', $active['competition']))
            ->assertOk()->assertDontSee(route('admin.competitions.mmsp-decision-archive', $active['competition']));
        $this->get(route('admin.competitions.show', $youth['competition']))
            ->assertOk()->assertDontSee('mmsp-decision-archive');
        $this->get(route('admin.competitions.show', $women['competition']))
            ->assertOk()->assertSee(route('admin.competitions.decision', $women['competition']))
            ->assertDontSee('mmsp-decision-archive');
    }

    private function archivedWord(Competition $competition, User $actor, string $bytes, array &$paths): MmspDecisionDocument
    {
        $path = 'mmsp-decision-documents/'.$competition->id.'/'.Str::ulid().'.docx';
        $paths[] = $path;
        $this->assertTrue(Storage::disk('local')->put($path, $bytes));

        return MmspDecisionDocument::query()->create([
            'competition_id' => $competition->id,
            'generated_by' => $actor->id,
            'generated_at' => now(),
            'storage_path' => $path,
            'content_sha256' => hash('sha256', $bytes),
            'ranking_sha256' => app(\App\Services\Competitions\MmspDecisionRankingIdentity::class)->rankingSha256($competition),
        ]);
    }

    public function test_admin_and_superadmin_can_read_closed_and_completed_youth_rankings_and_print(): void
    {
        foreach (['closed', 'completed'] as $status) {
            $ctx = $this->historicalYouth($status, true);
            foreach (['admin', 'superadmin'] as $role) {
                $this->assertReadOnlyGet(
                    $ctx,
                    route('admin.competitions.youth-ranking-archive', $ctx['competition']),
                    $this->userWithRole($role),
                    function ($response) use ($ctx) {
                        $response->assertOk();
                        $response->assertSee('RANG LISTA BIZNIS PLANOVA');
                        $response->assertSee('Konačna rang-lista');
                        $response->assertSee('42.00 / 56');
                        $response->assertSee('Plan arhive');
                        $response->assertSee('Fizičko lice - Započinjanje');
                        $response->assertSee('Dobitnik sredstava');
                        $response->assertSee('Zaključak komisije i obrazloženje');
                        $response->assertSee('Kotor, _______________ god.');
                        $response->assertSee('Podržava u potpunosti');
                        $response->assertSee('1.500,00 €');
                        $response->assertSee('Obrazloženje arhive.');
                        $response->assertSee('01.06.2024');
                        $response->assertSee('data-testid="archived-ranking-print"', false);
                        $response->assertDontSee('youth-allocation-draft');
                        $this->assertArchiveHasNoMutations($response, 'youth-ranking-archive');
                        $ctx['application']->refresh();
                        $this->assertSame(1, (int) $ctx['application']->ranking_position);
                    }
                );
            }
        }
    }

    public function test_admin_and_superadmin_can_read_closed_and_completed_mmsp_rankings_and_print(): void
    {
        foreach (['closed', 'completed'] as $status) {
            $ctx = $this->historicalMmsp($status, true);
            foreach (['admin', 'superadmin'] as $role) {
                $this->assertReadOnlyGet(
                    $ctx,
                    route('admin.competitions.mmsp-ranking-archive', $ctx['competition']),
                    $this->userWithRole($role),
                    function ($response) {
                        $response->assertOk();
                        $response->assertSee('RANG LISTA PLANOVA ULAGANJA');
                        $response->assertSee('Konačna rang-lista');
                        $response->assertSee('36.50 / 50');
                        $response->assertSee('Zaključak komisije i obrazloženje');
                        $response->assertSee('Kotor, _______________ god.');
                        $response->assertSee('Podržava');
                        $response->assertDontSee('Ne može se podržati');
                        $response->assertSee('2.000,00 €');
                        $response->assertSee('MMSP obrazloženje.');
                        $response->assertSee('02.06.2024');
                        $response->assertSee('data-testid="archived-ranking-print"', false);
                        $response->assertDontSee('canonical-outcome.draft');
                        $response->assertDontSee('Generiši Word odluku');
                        $this->assertArchiveHasNoMutations($response, 'mmsp-ranking-archive');
                    }
                );
            }
        }
    }

    public function test_competition_admin_can_read_without_the_print_button(): void
    {
        $youth = $this->historicalYouth('completed', true);
        $mmsp = $this->historicalMmsp('completed', true);
        $admin = $this->userWithRole('konkurs_admin');

        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $youth['competition']))
            ->assertOk()
            ->assertSee('42.00 / 56')
            ->assertDontSee('data-testid="archived-ranking-print"', false);

        $this->actingAs($admin)
            ->get(route('admin.competitions.mmsp-ranking-archive', $mmsp['competition']))
            ->assertOk()
            ->assertSee('36.50 / 50')
            ->assertDontSee('data-testid="archived-ranking-print"', false);
    }

    public function test_commission_member_applicant_and_guest_are_forbidden(): void
    {
        $youth = $this->historicalYouth('completed', true);
        $mmsp = $this->historicalMmsp('completed', true);

        $this->actingAs($youth['member'])
            ->get(route('admin.competitions.youth-ranking-archive', $youth['competition']))
            ->assertForbidden();
        $this->actingAs($mmsp['member'])
            ->get(route('admin.competitions.mmsp-ranking-archive', $mmsp['competition']))
            ->assertForbidden();
        $this->actingAs($youth['applicant'])
            ->get(route('admin.competitions.youth-ranking-archive', $youth['competition']))
            ->assertForbidden();
        $this->actingAs($this->userWithRole('korisnik'))
            ->get(route('admin.competitions.mmsp-ranking-archive', $mmsp['competition']))
            ->assertForbidden();
    }

    public function test_active_competitions_and_the_wrong_profile_are_forbidden(): void
    {
        $activeYouth = $this->historicalYouth('published', true);
        $activeMmsp = $this->historicalMmsp('published', true);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $activeYouth['competition']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.competitions.mmsp-ranking-archive', $activeMmsp['competition']))
            ->assertForbidden();

        $closedYouth = $this->historicalYouth('completed', true);
        $closedMmsp = $this->historicalMmsp('completed', true);
        $closedWomen = $this->historicalWomen('completed');

        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $closedMmsp['competition']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.competitions.mmsp-ranking-archive', $closedYouth['competition']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $closedWomen['competition']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.competitions.mmsp-ranking-archive', $closedWomen['competition']))
            ->assertForbidden();
    }

    public function test_admin_links_change_only_for_closed_youth_and_mmsp(): void
    {
        $admin = $this->userWithRole('admin');
        $closedYouth = $this->historicalYouth('completed', true);
        $publishedYouth = $this->historicalYouth('published', false);
        $closedMmsp = $this->historicalMmsp('closed', true);
        $closedWomen = $this->historicalWomen('completed');
        $member = $closedYouth['member'];

        $youthHtml = $this->actingAs($admin)
            ->get(route('admin.competitions.show', $closedYouth['competition']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('admin.competitions.youth-ranking-archive', $closedYouth['competition']), $youthHtml);
        $this->assertStringNotContainsString(route('admin.competitions.ranking', $closedYouth['competition']), $youthHtml);

        $activeHtml = $this->actingAs($admin)
            ->get(route('admin.competitions.show', $publishedYouth['competition']))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString(route('admin.competitions.youth-ranking-archive', $publishedYouth['competition']), $activeHtml);

        $mmspHtml = $this->actingAs($admin)
            ->get(route('admin.competitions.show', $closedMmsp['competition']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('admin.competitions.mmsp-ranking-archive', $closedMmsp['competition']), $mmspHtml);
        $this->assertStringNotContainsString(route('admin.competitions.ranking', $closedMmsp['competition']), $mmspHtml);

        $womenHtml = $this->actingAs($admin)
            ->get(route('admin.competitions.show', $closedWomen['competition']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('admin.competitions.ranking', $closedWomen['competition']), $womenHtml);
        $this->assertStringNotContainsString('youth-ranking-archive', $womenHtml);
        $this->assertStringNotContainsString('mmsp-ranking-archive', $womenHtml);

        $commissionHtml = $this->actingAs($member)
            ->get(route('admin.competitions.show', $closedYouth['competition']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('evaluation.youth-ranking', $closedYouth['competition']), $commissionHtml);
        $this->assertStringNotContainsString(route('admin.competitions.youth-ranking-archive', $closedYouth['competition']), $commissionHtml);
    }

    public function test_missing_ranking_is_reported_and_partial_rows_are_not_called_final(): void
    {
        $admin = $this->userWithRole('admin');
        $empty = $this->historicalYouth('completed', false);
        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $empty['competition']))
            ->assertOk()
            ->assertSee(ArchivedCompetitionRankingController::MISSING_RANKING_MESSAGE)
            ->assertDontSee('Konačna rang-lista')
            ->assertDontSee('data-testid="archived-ranking-print"', false);

        $partial = $this->historicalYouth('completed', false);
        $partial['application']->forceFill([
            'final_score' => '28.00',
            'commission_decision' => 'odbija',
            'commission_justification' => 'Djelimično obrazloženje.',
        ])->save();
        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $partial['competition']))
            ->assertOk()
            ->assertSee('28.00 / 56')
            ->assertSee('Djelimično obrazloženje.')
            ->assertSee(ArchivedCompetitionRankingController::PARTIAL_RANKING_MESSAGE)
            ->assertDontSee('Konačna rang-lista')
            ->assertDontSee('data-testid="archived-ranking-print"', false);

        $storedWithoutCycle = $this->historicalYouth('closed', true);
        $storedWithoutCycle['competition']->forceFill(['youth_allocation_list_confirmed_at' => null])->save();
        $this->actingAs($admin)
            ->get(route('admin.competitions.youth-ranking-archive', $storedWithoutCycle['competition']))
            ->assertOk()
            ->assertSee('Sačuvana rang-lista')
            ->assertSee('42.00 / 56')
            ->assertSee('Plan arhive')
            ->assertDontSee('Konačna rang-lista')
            ->assertDontSee(CanonicalIndividualScoringService::YOUTH_CYCLE_INCOMPLETE_MESSAGE);
    }

    public function test_existing_youth_commission_and_applicant_routes_stay_unchanged(): void
    {
        $ctx = $this->historicalYouth('completed', true);
        $before = $this->snapshot($ctx['competition']);

        $this->actingAs($ctx['member'])
            ->get(route('evaluation.youth-ranking', $ctx['competition']))
            ->assertOk();

        $this->actingAs($ctx['applicant'])
            ->get(route('applications.youth-final-ranking', $ctx['competition']))
            ->assertForbidden();

        $this->assertSame($before, $this->snapshot($ctx['competition']));
    }

    public function test_existing_admin_ranking_ban_and_womens_ranking_stay_unchanged(): void
    {
        $youth = $this->historicalYouth('completed', true);
        $women = $this->historicalWomen('completed');
        $admin = $this->userWithRole('admin');

        $banned = $this->actingAs($admin)->get(route('admin.competitions.ranking', $youth['competition']));
        $banned->assertForbidden();
        $this->assertSame(
            CanonicalIndividualScoringService::YOUTH_ADMIN_RANKING_ROUTE_MESSAGE,
            $banned->exception?->getMessage()
        );

        $before = $this->snapshot($women['competition']);
        $this->assertReadOnlyGet(
            $women,
            route('admin.competitions.ranking', $women['competition']),
            $admin,
            function ($response) {
                $response->assertOk();
                $response->assertSee('Štampaj');
            }
        );
        $this->assertSame($before, $this->snapshot($women['competition']));
    }

    private function assertArchiveHasNoMutations(\Illuminate\Testing\TestResponse $response, string $marker): void
    {
        $html = $response->getContent();
        $start = strpos($html, 'data-testid="'.$marker.'"');
        $this->assertNotFalse($start, 'Arhivski prikaz nije pronađen.');
        $end = strpos($html, '</main>', $start);
        $slice = substr($html, $start, $end === false ? null : $end - $start);
        $this->assertStringNotContainsString('<form', $slice);
        $this->assertStringNotContainsString('Generiši', $slice);
        $this->assertStringNotContainsString('youth-allocation-draft', $slice);
        $this->assertStringNotContainsString('canonical-outcome', $slice);
    }

    /**
     * @param  array{competition: Competition}  $ctx
     */
    private function assertReadOnlyGet(array $ctx, string $url, User $user, callable $assertions): void
    {
        $before = $this->snapshot($ctx['competition']);
        $writes = [];
        DB::listen(function ($query) use (&$writes) {
            $sql = strtolower($query->sql);
            if (preg_match('/\b(sessions|cache|jobs|failed_jobs)\b/', $sql)) {
                return;
            }
            if (preg_match('/\b(insert|update|delete|replace|alter|drop|truncate)\b|\bfor\s+update\b|\block\s+in\s+share\s+mode\b/', $sql)) {
                $writes[] = $query->sql;
            }
        });

        $response = $this->actingAs($user)->get($url);
        $assertions($response);

        $this->assertSame([], $writes, 'Arhivski GET je upisao ili zaključao redove: '.implode(' | ', $writes));
        $this->assertSame($before, $this->snapshot($ctx['competition']));
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Competition $competition): array
    {
        $applicationIds = DB::table('applications')->where('competition_id', $competition->id)->orderBy('id')->pluck('id');

        return [
            'competition' => $this->row('competitions', $competition->id),
            'applications' => DB::table('applications')->where('competition_id', $competition->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'scores' => DB::table('evaluation_scores')->whereIn('application_id', $applicationIds)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'outcomes' => DB::table('canonical_outcomes')->where('competition_id', $competition->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'final_rankings' => DB::table('canonical_final_rankings')->where('competition_id', $competition->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'youth_documents' => DB::table('youth_decision_documents')->where('competition_id', $competition->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'mmsp_documents' => DB::table('mmsp_decision_documents')->where('competition_id', $competition->id)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $table, int $id): array
    {
        return (array) DB::table($table)->where('id', $id)->first();
    }

    /**
     * @return array{competition: Competition, application: Application, member: User, applicant: User}
     */
    private function historicalYouth(string $status, bool $withRanking): array
    {
        $ctx = $this->competition('omladinsko', $status);
        $application = $this->application($ctx['competition'], $ctx['applicant'], 'Plan arhive');
        if ($withRanking) {
            $application->forceFill([
                'ranking_position' => 1,
                'final_score' => '42.00',
                'final_score_calc' => '42.0000000000',
                'requested_amount' => '2000.00',
                'approved_amount' => '1500.00',
                'status' => 'approved',
                'commission_decision' => 'podrzava_potpuno',
                'commission_justification' => 'Obrazloženje arhive.',
                'commission_decision_date' => '2024-06-01',
                'commission_decision_author_name' => 'Predsjednik Arhiva',
            ])->save();
            if (in_array($status, ['closed', 'completed'], true)) {
                $ctx['competition']->forceFill([
                    'youth_allocation_list_confirmed_at' => '2024-06-02 10:00:00',
                    'youth_allocation_list_confirmed_by_name' => 'Predsjednik Arhiva',
                ])->save();
            }
        }

        return [
            'competition' => $ctx['competition']->fresh(),
            'application' => $application->fresh(),
            'member' => $ctx['member'],
            'applicant' => $ctx['applicant'],
        ];
    }

    /**
     * @return array{competition: Competition, application: Application, member: User}
     */
    private function historicalMmsp(string $status, bool $withRanking): array
    {
        $ctx = $this->competition(CompetitionProfileResolver::TYPE_CANONICAL, $status);
        $application = $this->application($ctx['competition'], $ctx['applicant'], 'MMSP plan');
        if ($withRanking) {
            $application->forceFill([
                'ranking_position' => 1,
                'final_score' => '36.50',
                'final_score_calc' => '36.5000000000',
                'requested_amount' => '3000.00',
                'founder_name' => 'MMSP podnosilac',
            ])->save();
            $outcome = CanonicalOutcome::query()->create([
                'competition_id' => $ctx['competition']->id,
                'application_id' => $application->id,
                'decision' => CanonicalOutcome::SUPPORT,
                'approved_amount' => '2000.00',
                'justification' => 'MMSP obrazloženje.',
                'recorded_by_member_id' => $ctx['chair']->id,
            ]);
            $outcome->forceFill(['confirmed_at' => '2024-06-02 10:00:00'])->save();
            if (in_array($status, ['closed', 'completed'], true)) {
                CanonicalFinalRanking::query()->create([
                    'competition_id' => $ctx['competition']->id,
                    'commission_id' => $ctx['competition']->commission_id,
                    'confirmed_by_member_id' => $ctx['chair']->id,
                    'budget' => '100000.00',
                    'total_approved' => '2000.00',
                    'confirmed_at' => '2024-06-02 10:00:00',
                ]);
                $ctx['competition']->forceFill(['canonical_ranking_formed_at' => '2024-06-01 10:00:00'])->save();
            }
        }

        return [
            'competition' => $ctx['competition']->fresh(),
            'application' => $application->fresh(),
            'member' => $ctx['member'],
        ];
    }

    /**
     * @return array{competition: Competition, application: Application}
     */
    private function historicalWomen(string $status): array
    {
        $ctx = $this->competition('zensko', $status);
        $application = $this->application($ctx['competition'], $ctx['applicant'], 'Ženski plan');
        $application->forceFill([
            'ranking_position' => 1,
            'final_score' => '40.00',
            'status' => 'evaluated',
        ])->save();

        return [
            'competition' => $ctx['competition']->fresh(),
            'application' => $application->fresh(),
        ];
    }

    /**
     * @return array{competition: Competition, member: User, applicant: User, chair: CommissionMember}
     */
    private function competition(string $type, string $status): array
    {
        static $sequence = 0;
        $sequence++;
        $seatCount = match ($type) {
            'zensko' => 5,
            'omladinsko' => 3,
            default => 2,
        };
        $commission = Commission::create([
            'name' => 'Komisija '.$type.' '.uniqid(),
            'year' => 2024,
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'status' => 'active',
            'profile_type' => $type,
        ]);
        $chairUser = $this->userWithRole('komisija');
        $member = $this->userWithRole('komisija');
        $chair = CommissionMember::create([
            'commission_id' => $commission->id,
            'user_id' => $chairUser->id,
            'name' => $chairUser->name,
            'position' => 'predsjednik',
            'member_type' => null,
            'canonical_seat_no' => 1,
            'status' => 'active',
        ]);
        CommissionMember::create([
            'commission_id' => $commission->id,
            'user_id' => $member->id,
            'name' => $member->name,
            'position' => 'clan',
            'member_type' => null,
            'canonical_seat_no' => 2,
            'status' => 'active',
        ]);
        for ($seat = 3; $seat <= $seatCount; $seat++) {
            $extra = $this->userWithRole('komisija');
            CommissionMember::create([
                'commission_id' => $commission->id,
                'user_id' => $extra->id,
                'name' => $extra->name,
                'position' => 'clan',
                'member_type' => null,
                'canonical_seat_no' => $seat,
                'status' => 'active',
            ]);
        }
        $competition = Competition::create([
            'title' => 'Arhiva '.$type.' '.uniqid(),
            'description' => 'Opis',
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-20',
            'type' => $type,
            'status' => $status,
            'year' => 2000 + $sequence,
            'call_number' => 1,
            'annual_budget' => '100000.00',
            'budget' => '100000.00',
            'deadline_days' => 20,
            'published_at' => '2024-03-01 08:00:00',
            'closed_at' => in_array($status, ['closed', 'completed'], true) ? '2024-06-03 08:00:00' : null,
            'commission_id' => $commission->id,
        ]);

        return [
            'competition' => $competition,
            'member' => $member,
            'applicant' => $this->userWithRole('korisnik'),
            'chair' => $chair,
        ];
    }

    private function application(Competition $competition, User $applicant, string $name): Application
    {
        return Application::create([
            'competition_id' => $competition->id,
            'user_id' => $applicant->id,
            'business_plan_name' => $name,
            'applicant_type' => 'fizicko_lice',
            'business_stage' => 'započinjanje',
            'status' => 'submitted',
            'submitted_at' => '2024-03-10 08:00:00',
            'physical_person_name' => 'Podnosilac Arhive',
        ]);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'activation_status' => 'active',
            'email_verified_at' => now(),
        ]);
    }
}
