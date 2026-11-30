<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\CommissionMemberReplacement;
use App\Models\Competition;
use App\Models\EvaluationScore;
use App\Models\Role;
use App\Models\UpNumber;
use App\Models\User;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Support\CommissionProfileConfig;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MmspCommissionAdministrationTest extends TestCase
{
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
            $vacancy = CommissionMemberReplacement::query()->where('replacement_member_id', $substitute->id)->firstOrFail();
            $this->assertSame('inactive', $vacancy->vacancy_reason);
            $this->assertFalse($vacancy->late);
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
    }

    public function test_replacement_during_scoring_keeps_completed_seat_score_and_refuses_removal_after_score(): void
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
            ->assertSessionHasErrors(['error' => CommissionProfileConfig::MMSP_SUBSTITUTE_REMOVAL_BLOCKED_MESSAGE]);
        $this->assertNotNull($secretarySubstitute->fresh());
        $this->assertSame('inactive', $secretary->fresh()->status);
        $this->assertSame(1, $secretarySubstitute->evaluationScores()->count());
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
        $this->assertNotNull($linked->fresh());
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
