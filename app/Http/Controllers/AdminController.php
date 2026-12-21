<?php

namespace App\Http\Controllers;

use App\Mail\CommissionAppointmentMailCopy;
use App\Mail\CommissionAssignedToCompetition;
use App\Mail\CommissionMemberAdded;
use App\Models\Application;
use App\Models\Commission;
use App\Models\CommissionMember;
use App\Models\Competition;
use App\Models\Contract;
use App\Models\EvaluationScore;
use App\Models\Report;
use App\Models\Role;
use App\Models\Tender;
use App\Models\UpNumber;
use App\Models\User;
use App\Identity\CanonicalIdentityWriteException;
use App\Identity\CanonicalIdentityReadException;
use App\Identity\Runtime\IdentityMutationDeniedException;
use App\Identity\Runtime\UserNameService;
use App\Security\JmbEncryptedReadException;
use App\Identity\Runtime\IdentityUseGateException;
use App\Services\CulturalOrganizer\ModeratorEligibilityResolver;
use App\Services\MmspTestAccessService;
use App\Services\Competitions\CallPublicationService;
use App\Services\Competitions\CanonicalTestApplicationPhaseService;
use App\Services\Competitions\Commission\CanonicalCommissionAdministrationService;
use App\Services\Competitions\Commission\CanonicalCommissionGovernance;
use App\Services\Competitions\Commission\CanonicalCommissionMembershipService;
use App\Services\Competitions\Lifecycle\LegacyCommissionFlowGuard;
use App\Services\Competitions\Lifecycle\PublishedCallLifecycleLock;
use App\Services\Competitions\Profile\CompetitionProfilePolicy;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use App\Models\YouthDecisionDocument;
use App\Services\Competitions\YouthDecisionDocumentStore;
use App\Services\Competitions\YouthDecisionDocumentStoreException;
use App\Services\Competitions\ZenskoDecisionProposalCloseResult;
use App\Services\Competitions\ZenskoDecisionProposalCloseService;
use App\Services\Competitions\ZenskoDecisionProposalHtmlReader;
use App\Services\Competitions\ZenskoDecisionProposalReadException;
use App\Services\Competitions\ZenskoPreDeadlineContentGate;
use App\Support\CommissionProfileConfig;
use App\Support\MmspCommissionMembershipGuard;
use App\Support\CompetitionAnnualInstance;
use App\Support\CompetitionProgramCatalog;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    /**
     * Proverava da li je korisnik predsjednik komisije i da li je konkurs dodijeljen njegovoj komisiji
     */
    protected function isCommissionChairmanForCompetition(Competition $competition): bool
    {
        $user = auth()->user();

        if (! $competition->commission_id) {
            return false;
        }

        $commissionMember = CommissionMember::activeForCommission($user->id, $competition->commission_id);

        return $commissionMember && $commissionMember->position === 'predsjednik';
    }

    /**
     * Proverava da li je korisnik član komisije (bilo koji član) i da li je konkurs dodijeljen njegovoj komisiji
     */
    protected function isCommissionMemberForCompetition(Competition $competition): bool
    {
        $user = auth()->user();

        if (! $competition->commission_id) {
            return false;
        }

        return CommissionMember::activeForCommission($user->id, $competition->commission_id) !== null;
    }

    /**
     * Proverava da li je korisnik predsjednik komisije
     */
    protected function isCommissionChairman(): bool
    {
        $user = auth()->user();

        $member = CommissionMember::activeMembershipForUser($user->id);

        return $member && $member->position === 'predsjednik';
    }

    /**
     * Proverava da li je korisnik član komisije (bilo koji član)
     */
    protected function isCommissionMember(): bool
    {
        $user = auth()->user();

        return CommissionMember::activeMembershipForUser($user->id) !== null;
    }

    /**
     * ADM-C1 — Users administracija ne mutira superadmin identitet (rola ni activation).
     */
    private function assertUsersAdministrationMayMutate(User $user): void
    {
        if ($user->isSuperadmin()) {
            abort(403, 'Superadmin nalog se ne upravlja kroz Users administraciju.');
        }
    }

    /**
     * ADM-C1 — superadmin rola se ne dodjeljuje kroz Users UI/HTTP.
     */
    private function assertRoleIdAssignableViaUsersAdministration(int $roleId): void
    {
        $role = Role::query()->find($roleId);
        if ($role === null || $role->isSuperadmin()) {
            abort(403, 'Superadmin rola se ne dodjeljuje kroz Users administraciju.');
        }
    }

    /**
     * Vraća ID komisije za člana komisije
     */
    protected function getCommissionIdForMember(): ?int
    {
        $user = auth()->user();

        $commissionMember = CommissionMember::activeMembershipForUser($user->id);

        return $commissionMember?->commission_id;
    }

    /**
     * Administrator zadržava ukupan broj svih prijava.
     * Članica Komisije dobija broj tek kroz kalendarsku ŽP provjeru.
     */
    private function competitionsListingQuery(bool $isAdmin)
    {
        $query = Competition::query();

        if ($isAdmin) {
            $query->withCount('applications');
        }

        return $query;
    }

    /**
     * Za članicu Komisije ne učitava zabranjeni zbir.
     * Poslije stvarnog roka broji prijave koje nijesu nacrt, istim uslovom
     * koji već određuje prijave dostupne Komisiji.
     */
    private function applyCommissionVisibleApplicationCounts($competitions): void
    {
        $items = $competitions->getCollection();
        $fullCountIds = [];
        $availableCountIds = [];

        foreach ($items as $competition) {
            if (ZenskoPreDeadlineContentGate::commissionApplicationCountIsWithheld($competition)) {
                $competition->setAttribute('applications_count', null);

                continue;
            }

            if ($competition->type === 'zensko') {
                $availableCountIds[] = (int) $competition->id;

                continue;
            }

            $fullCountIds[] = (int) $competition->id;
        }

        $this->assignGroupedApplicationCounts($items, $fullCountIds, false);
        $this->assignGroupedApplicationCounts($items, $availableCountIds, true);
    }

    /**
     * @param  list<int>  $competitionIds
     */
    private function assignGroupedApplicationCounts($items, array $competitionIds, bool $excludeDrafts): void
    {
        if ($competitionIds === []) {
            return;
        }

        $query = Application::query()->whereIn('competition_id', $competitionIds);
        if ($excludeDrafts) {
            $query->where('status', '!=', 'draft');
        }

        $totals = $query
            ->selectRaw('competition_id, COUNT(*) as aggregate')
            ->groupBy('competition_id')
            ->pluck('aggregate', 'competition_id');

        foreach ($items as $competition) {
            $id = (int) $competition->id;
            if (! in_array($id, $competitionIds, true)) {
                continue;
            }

            $competition->setAttribute('applications_count', (int) ($totals[$id] ?? $totals[(string) $id] ?? 0));
        }
    }

    /**
     * Proverava da li korisnik može da pristupi upravljanju konkursima
     */
    protected function canAccessCompetitionsManagement(): bool
    {
        $user = auth()->user();

        // Admin i konkurs_admin mogu pristupiti
        if ($user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin'])) {
            return true;
        }

        // Proveri da li je član komisije (bilo koji član)
        return $this->isCommissionMember();
    }

    /**
     * Definicije programa konkursa (hub na dashboardu administratora konkursa).
     */
    protected function getCompetitionProgramDefinitions(): array
    {
        return CompetitionProgramCatalog::definitions();
    }

    /**
     * Statistike po programu konkursa za dashboard administratora konkursa.
     */
    protected function getCompetitionProgramsOverview(): array
    {
        $programs = [];

        foreach ($this->getCompetitionProgramDefinitions() as $definition) {
            $type = $definition['type'];
            $competitionQuery = Competition::where('type', $type);
            $competitionIds = (clone $competitionQuery)->pluck('id');

            $nextDeadlineCompetition = Competition::where('type', $type)
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->get()
                ->filter(function (Competition $competition) {
                    $daysLeft = $competition->getDaysUntilApplicationDeadline();

                    return $daysLeft !== null && $daysLeft >= 0;
                })
                ->sortBy(fn (Competition $competition) => $competition->deadline?->timestamp ?? PHP_INT_MAX)
                ->first();

            $programs[] = array_merge($definition, [
                'total_competitions' => (clone $competitionQuery)->count(),
                'active_competitions' => (clone $competitionQuery)->whereIn('status', ['draft', 'published'])->count(),
                'total_applications' => Application::whereIn('competition_id', $competitionIds)->count(),
                'next_deadline_competition' => $nextDeadlineCompetition,
                'next_deadline_days' => $nextDeadlineCompetition?->getDaysUntilApplicationDeadline(),
            ]);
        }

        return $programs;
    }

    /**
     * Naziv programa konkursa po tipu.
     */
    protected function getCompetitionTypeLabel(?string $type): ?string
    {
        if (! $type) {
            return null;
        }

        return $this->getCompetitionProgramDefinitions()[$type]['title'] ?? null;
    }

    /**
     * Trenutno aktivni objavljeni konkurs za program (za prikaz opisa i osnovnih podataka).
     */
    protected function getFeaturedCompetitionForProgram(string $type): ?Competition
    {
        $candidates = Competition::where('type', $type)
            ->where('status', 'published')
            ->with(['commission', 'upNumber'])
            ->orderByDesc('published_at')
            ->get();

        if ($candidates->isEmpty() && $type === CompetitionProfileResolver::TYPE_CANONICAL) {
            $candidates = Competition::where('type', $type)
                ->where('status', 'draft')
                ->where('is_test_preview', true)
                ->with(['commission', 'upNumber'])
                ->orderByDesc('start_date')
                ->get();
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        $open = $candidates->first(fn (Competition $competition) => $competition->is_open);
        if ($open) {
            return $open;
        }

        $upcoming = $candidates->first(fn (Competition $competition) => $competition->is_upcoming);
        if ($upcoming) {
            return $upcoming;
        }

        $inEvaluation = $candidates->first(
            fn (Competition $competition) => $competition->isApplicationDeadlinePassed()
        );
        if ($inEvaluation) {
            return $inEvaluation;
        }

        return $candidates->first();
    }

    /**
     * Prikaz admin dashboard-a
     */
    public function dashboard()
    {
        $user = auth()->user();
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';
        $isPlatformSuperadmin = $user->role && $user->role->name === 'superadmin';
        $competitionPrograms = $isCompetitionAdmin ? $this->getCompetitionProgramsOverview() : null;

        // Statistike za admin dashboard
        $stats = [
            'total_competitions' => Competition::count(),
            'total_applications' => Application::count(),
            'total_commissions' => Commission::count(),
            'active_commissions' => Commission::where('status', 'active')->count(),
        ];

        // Dodatne statistike samo za superadmin i admin
        if (! $isCompetitionAdmin) {
            $stats['total_users'] = User::count();
            $stats['active_users'] = User::where('activation_status', 'active')->count();
            $stats['total_tenders'] = Tender::count();
            $stats['total_contracts'] = Contract::count();
            $stats['total_reports'] = Report::count();
        }

        // Najnoviji korisnici (samo za superadmin i admin)
        $recent_users = null;
        if (! $isCompetitionAdmin) {
            $recent_users = User::latest()->take(10)->get();
        }

        // Najnovije prijave na konkurse
        $recent_applications = Application::with('user', 'competition')
            ->latest()
            ->take(10)
            ->get();

        // Aktivni konkursi sa trajanjem
        $active_competitions = Competition::where('status', 'published')
            ->orderBy('published_at', 'desc')
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recent_users',
            'recent_applications',
            'isCompetitionAdmin',
            'isPlatformSuperadmin',
            'active_competitions',
            'competitionPrograms'
        ));
    }

    /**
     * Lista svih korisnika
     */
    public function users()
    {
        // Proveri da li je konkurs_admin - oni nemaju pristup upravljanju korisnicima
        $user = auth()->user();
        if ($user->role && $user->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }

        $users = User::with('role')->latest()->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Prikaz određenog korisnika
     */
    public function showUser(User $user)
    {
        // Proveri da li je konkurs_admin
        $currentUser = auth()->user();
        if ($currentUser->role && $currentUser->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }

        $user->load('role');

        return view('admin.users.show', compact('user'));
    }

    /**
     * Forma za izmjenu korisnika
     */
    public function editUser(User $user)
    {
        // Proveri da li je konkurs_admin
        $currentUser = auth()->user();
        if ($currentUser->role && $currentUser->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }

        $user->load('role');
        $roles = Role::assignableForUsersAdministration();
        $mmspTestAccess = app(MmspTestAccessService::class);
        $mmspTestAccessAllowed = $mmspTestAccess->allows($user);
        $mmspTestAccessLatest = $mmspTestAccess->latest($user);

        return view('admin.users.edit', compact(
            'user',
            'roles',
            'mmspTestAccessAllowed',
            'mmspTestAccessLatest',
        ));
    }

    /**
     * Ažuriranje korisnika
     */
    public function updateUser(Request $request, User $user)
    {
        // Proveri da li je konkurs_admin
        $currentUser = auth()->user();
        if ($currentUser->role && $currentUser->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }
        $this->assertUsersAdministrationMayMutate($user);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:50',
            'role_id' => 'required|exists:roles,id',
            'activation_status' => 'required|in:active,deactivated',
            'password' => 'nullable|min:8|confirmed',
            'mmsp_test_access' => 'sometimes|boolean',
        ]);

        $this->assertRoleIdAssignableViaUsersAdministration((int) $validated['role_id']);

        $requestedGrant = $request->exists('mmsp_test_access')
            ? $request->boolean('mmsp_test_access')
            : null;
        if ($requestedGrant !== null) {
            $actorRole = $currentUser->role?->name;
            if (! in_array($actorRole, ['admin', 'superadmin'], true)) {
                abort(403, 'MMSP testni pristup mogu mijenjati samo administrator i superadministrator.');
            }
        }


        try {
            DB::transaction(function () use ($user, $currentUser, $validated, $requestedGrant) {
                $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $locked->load('role');
                $this->assertUsersAdministrationMayMutate($locked);
                $previousRole = $locked->role?->name;
                $locked = app(UserNameService::class)->update(
                    $locked, $validated['first_name'], $validated['last_name'], true, $validated['phone'] ?? null
                );
                $locked->email = $validated['email'];
                $locked->role_id = $validated['role_id'];
                $locked->activation_status = $validated['activation_status'];

                if (! empty($validated['password'])) {
                    $locked->password = Hash::make($validated['password']);
                }

                if (! $locked->save()) {
                    throw new CanonicalIdentityWriteException('Account changes were not saved.');
                }

                app(MmspTestAccessService::class)->reconcile(
                    $locked,
                    $currentUser,
                    $previousRole,
                    $requestedGrant,
                );
            });
        } catch (IdentityMutationDeniedException|IdentityUseGateException|CanonicalIdentityReadException|JmbEncryptedReadException $e) {
            return back()->withErrors(['first_name' => 'Ime nije sačuvano. Identitet nije dostupan ili izmjena nije dozvoljena.'])->withInput();
        } catch (CanonicalIdentityWriteException) {
            return back()->withErrors(['phone' => 'Ažuriranje identiteta nije uspjelo.'])->withInput();
        }

        $user->refresh();

        if ($user->activation_status === 'active') {
            app(ModeratorEligibilityResolver::class)
                ->resolveForUser($user);
        }

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Korisnik je uspješno ažuriran.');
    }

    /**
     * Deaktivacija korisnika
     */
    public function deactivateUser(User $user)
    {
        // Proveri da li je konkurs_admin
        $currentUser = auth()->user();
        if ($currentUser->role && $currentUser->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }
        $this->assertUsersAdministrationMayMutate($user);
        $user->activation_status = 'deactivated';
        $user->save();

        return redirect()->back()->with('success', 'Korisnik je deaktiviran.');
    }

    /**
     * Aktivacija korisnika
     */
    public function activateUser(User $user)
    {
        // Proveri da li je konkurs_admin
        $currentUser = auth()->user();
        if ($currentUser->role && $currentUser->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju korisnicima.');
        }
        $this->assertUsersAdministrationMayMutate($user);
        $user->activation_status = 'active';
        $user->save();

        app(ModeratorEligibilityResolver::class)
            ->resolveForUser($user);

        return redirect()->back()->with('success', 'Korisnik je aktiviran.');
    }

    /**
     * Lista svih konkursa
     */
    public function competitions(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);
        $commissionId = null;

        // Ako je član komisije, prikaži samo konkurse dodijeljene njegovoj komisiji
        if (! $isAdmin && $this->isCommissionMember()) {
            $commissionId = $this->getCommissionIdForMember();
            if (! $commissionId) {
                abort(403, 'Nemate pristup upravljanju konkursima.');
            }
        }

        $tab = $request->get('tab', 'active'); // 'active', 'archive' ili 'all'
        $type = $request->get('type');
        $allowedTypes = array_keys($this->getCompetitionProgramDefinitions());
        if ($type && ! in_array($type, $allowedTypes, true)) {
            $type = null;
        }
        $typeLabel = $this->getCompetitionTypeLabel($type);

        $applyTypeFilter = function ($query) use ($type) {
            if ($type) {
                $query->where('type', $type);
            }
        };

        if ($tab === 'archive') {
            if (! $isAdmin) {
                $commissionMember = CommissionMember::activeMembershipForUser($user->id);
                $commissionMember?->loadMissing('commission');

                $commission = $commissionMember?->commission;
                $isMandateActive = $commission
                    && $commission->status === 'active'
                    && now()->between($commission->start_date, $commission->end_date);

                if (! $isMandateActive) {
                    abort(403, 'Arhiva konkursa je dostupna članovima komisije samo tokom trajanja mandata.');
                }
            }

            // Arhiva - završeni konkursi (closed ili completed)
            $query = $this->competitionsListingQuery($isAdmin)
                ->whereIn('status', ['closed', 'completed']);

            if (! $isAdmin && $commissionId) {
                $query->where('commission_id', $commissionId);
            }

            $applyTypeFilter($query);

            $competitions = $query->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->orderBy('created_at', 'desc')
                ->paginate(20)
                ->appends(['tab' => $tab, 'type' => $type]);
        } elseif ($tab === 'all') {
            // Svi konkursi (bez obzira na status)
            $query = $this->competitionsListingQuery($isAdmin);

            if (! $isAdmin && isset($commissionId)) {
                $query->where('commission_id', $commissionId);
            }

            $applyTypeFilter($query);

            $competitions = $query->orderBy('created_at', 'desc')
                ->paginate(20)
                ->appends(['tab' => $tab, 'type' => $type]);
        } else {
            // Aktivni konkursi (draft, published)
            $query = $this->competitionsListingQuery($isAdmin)
                ->whereIn('status', ['draft', 'published']);

            if (! $isAdmin && isset($commissionId)) {
                $query->where('commission_id', $commissionId);
            }

            $applyTypeFilter($query);

            $competitions = $query->orderBy('created_at', 'desc')
                ->paginate(20)
                ->appends(['tab' => $tab, 'type' => $type]);
        }

        if (! $isAdmin) {
            $this->applyCommissionVisibleApplicationCounts($competitions);
        }

        $featuredCompetition = $type ? $this->getFeaturedCompetitionForProgram($type) : null;

        return view('admin.competitions.index', compact('competitions', 'tab', 'isAdmin', 'type', 'typeLabel', 'featuredCompetition'));
    }

    /**
     * Arhiva konkursa (dostupna administratoru konkursa i članovima komisije)
     */
    public function competitionsArchive(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        $query = $this->competitionsListingQuery($isAdmin)
            ->whereIn('status', ['closed', 'completed'])
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderBy('created_at', 'desc');

        if (! $isAdmin) {
            $commissionMember = CommissionMember::activeMembershipForUser($user->id);
            $commissionMember?->loadMissing('commission');

            $commission = $commissionMember?->commission;
            $isMandateActive = $commission
                && $commission->status === 'active'
                && now()->between($commission->start_date, $commission->end_date);

            if (! $isMandateActive) {
                abort(403, 'Arhiva konkursa je dostupna članovima komisije samo tokom trajanja mandata.');
            }

            $query->where('commission_id', $commission->id);
        }

        $competitions = $query->paginate(20);

        if (! $isAdmin) {
            $this->applyCommissionVisibleApplicationCounts($competitions);
        }

        return view('competitions.archive', compact('competitions'));
    }

    /**
     * Forma za kreiranje novog konkursa
     */
    public function createCompetition()
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        // Predsjednik komisije ne može kreirati konkurse
        if (! $isAdmin) {
            abort(403, 'Nemate dozvolu za kreiranje konkursa.');
        }

        $commissions = Commission::where('status', 'active')->orderBy('year', 'desc')->get();
        $isPlatformSuperadmin = $user->role && $user->role->name === 'superadmin';
        $presetType = request('type');
        $allowedTypes = array_keys($this->getCompetitionProgramDefinitions());
        if (! $presetType || ! in_array($presetType, $allowedTypes, true)) {
            $presetType = null;
        }

        return view('admin.competitions.create', compact('commissions', 'presetType', 'isPlatformSuperadmin'));
    }

    /**
     * Snimanje novog konkursa
     */
    public function storeCompetition(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        // Predsjednik komisije ne može kreirati konkurse
        if (! $isAdmin) {
            abort(403, 'Nemate dozvolu za kreiranje konkursa.');
        }

        $isOmladinsko = $request->input('type') === CompetitionAnnualInstance::PROFILE_OMLADINSKO;
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => CompetitionProfileResolver::validationRule(),
            'up_number' => 'required|string|max:255',
            'year' => 'required|integer|min:2020|max:2100',
            'budget' => $isOmladinsko ? 'required|numeric|gt:0' : 'required|numeric|min:0',
            'start_date' => 'nullable|date',
            'commission_id' => 'nullable|exists:commissions,id',
        ], [
            'title.required' => 'Naziv konkursa je obavezan.',
            'type.required' => 'Tip konkursa je obavezan.',
            'up_number.required' => 'UP broj konkursa je obavezan.',
            'year.required' => 'Godina je obavezna.',
            'budget.required' => 'Budžet je obavezan.',
            'budget.gt' => CompetitionAnnualInstance::MSG_BUDGET_NOT_POSITIVE,
            'commission_id.exists' => 'Izabrana komisija ne postoji.',
        ]);

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'year' => $validated['year'],
            'budget' => $validated['budget'],
            'commission_id' => $validated['commission_id'] ?? null,
            'deadline_days' => 20,
            'status' => 'draft',
            'is_test' => $this->explicitTestFlagForCreate($request),
        ];

        if (! empty($validated['commission_id'])) {
            $assignedCommission = Commission::with('competitions')->find($validated['commission_id']);
            $mixError = $assignedCommission
                ? CommissionProfileConfig::conflictWithAssignedCompetitions($assignedCommission, (string) $validated['type'])
                : null;
            if ($mixError) {
                return back()->withErrors(['commission_id' => $mixError])->withInput();
            }
        }

        if ($isOmladinsko) {
            $data['call_number'] = CompetitionAnnualInstance::CALL_FIRST;
            $data['annual_budget'] = $validated['budget'];
        }

        if (! empty($validated['start_date'])) {
            $start = \Carbon\Carbon::parse($validated['start_date']);
            $data['start_date'] = $start->toDateString();
            $data['end_date'] = $start->copy()->addDays(20)->toDateString();
        }

        try {
            $competition = DB::transaction(function () use ($data, $validated, $isOmladinsko) {
                $competition = Competition::create($data);

                if ($isOmladinsko) {
                    app(CompetitionAnnualInstance::class)->validateFirstCall($competition);
                    $competition->update(['competition_number' => $validated['up_number']]);
                } else {
                    $datePart = $competition->created_at->format('Ymd');
                    $sameDay = Competition::where('id', '!=', $competition->id)
                        ->whereDate('created_at', $competition->created_at->toDateString())
                        ->get();
                    $maxN = 0;
                    foreach ($sameDay as $c) {
                        if ($c->competition_number && preg_match('/^\d{8}(\d+)$/', $c->competition_number, $m)) {
                            $n = (int) $m[1];
                            if ($n > $maxN) {
                                $maxN = $n;
                            }
                        }
                    }
                    $competition->update(['competition_number' => $datePart.($maxN + 1)]);
                }

                UpNumber::create([
                    'competition_id' => $competition->id,
                    'number' => $validated['up_number'],
                ]);

                return $competition->fresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors([
                'error' => $isOmladinsko
                    ? CompetitionAnnualInstance::MSG_FIRST_ALREADY_EXISTS
                    : CompetitionAnnualInstance::MSG_INVALID_INSTANCE,
            ])->withInput();
        } catch (QueryException $e) {
            if ($this->isCompetitionCallNumberUniqueViolation($e)) {
                return back()->withErrors([
                    'error' => CompetitionAnnualInstance::MSG_FIRST_ALREADY_EXISTS,
                ])->withInput();
            }
            throw $e;
        } catch (DomainException $e) {
            return back()->withErrors([
                'error' => app(CompetitionAnnualInstance::class)->userFacingMessage($e),
            ])->withInput();
        }

        // Ako je konkursu odmah dodijeljena komisija, obavijesti članove komisije
        if ($competition->commission_id && $competition->commission) {
            $this->notifyCommissionMembersAboutCompetition($competition->commission, $competition);
        }

        return redirect()->route('admin.competitions.show', $competition)
            ->with('success', 'Konkurs je uspješno kreiran.');
    }

    /**
     * Forma za ručno kreiranje drugog Poziva profila mladih.
     */
    public function createSecondCall(Competition $competition)
    {
        $this->assertCompetitionAdminRole();

        $instance = app(CompetitionAnnualInstance::class);
        $reason = $instance->secondCallCreationBlockReason($competition);

        if ($reason !== null) {
            return redirect()->route('admin.competitions.show', $competition)
                ->withErrors(['error' => $reason]);
        }

        $commissions = Commission::where('status', 'active')->orderBy('year', 'desc')->get();
        $confirmedAllocation = $instance->confirmedAllocation($competition);
        $remainingAfterFirst = $instance->remainingAfterFirst((string) $competition->type, (int) $competition->year);
        $typeLabel = $this->getCompetitionTypeLabel($competition->type);
        $isSecondCallForm = true;
        $firstCall = $competition;
        $actor = auth()->user();
        $isPlatformSuperadmin = $actor && $actor->role && $actor->role->name === 'superadmin';

        return view('admin.competitions.create', compact(
            'commissions',
            'isSecondCallForm',
            'firstCall',
            'confirmedAllocation',
            'remainingAfterFirst',
            'typeLabel',
            'isPlatformSuperadmin'
        ));
    }

    /**
     * Čuvanje drugog Poziva profila mladih kao novog nacrta.
     */
    public function storeSecondCall(Request $request, Competition $competition)
    {
        $this->assertCompetitionAdminRole();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'up_number' => 'required|string|max:255',
            'budget' => 'required|numeric|gt:0',
            'start_date' => 'nullable|date',
            'commission_id' => 'nullable|exists:commissions,id',
        ], [
            'title.required' => 'Naziv konkursa je obavezan.',
            'up_number.required' => 'UP broj konkursa je obavezan.',
            'budget.required' => 'Budžet je obavezan.',
            'budget.gt' => CompetitionAnnualInstance::MSG_BUDGET_NOT_POSITIVE,
            'commission_id.exists' => 'Izabrana komisija ne postoji.',
        ]);

        if (! empty($validated['commission_id'])) {
            $assignedCommission = Commission::with('competitions')->find($validated['commission_id']);
            $mixError = $assignedCommission
                ? CommissionProfileConfig::conflictWithAssignedCompetitions($assignedCommission, (string) $competition->type)
                : null;
            if ($mixError) {
                return back()->withErrors(['commission_id' => $mixError])->withInput();
            }
        }

        $instance = app(CompetitionAnnualInstance::class);

        try {
            $second = DB::transaction(function () use ($request, $validated, $competition, $instance) {
                $first = Competition::query()
                    ->whereKey($competition->id)
                    ->lockForUpdate()
                    ->first();

                if (! $first) {
                    throw new DomainException(CompetitionAnnualInstance::MSG_INVALID_INSTANCE);
                }

                $reason = $instance->secondCallCreationBlockReason($first);
                if ($reason !== null) {
                    throw new DomainException($reason);
                }

                $data = [
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'type' => $first->type,
                    'year' => $first->year,
                    'call_number' => CompetitionAnnualInstance::CALL_SECOND,
                    'annual_budget' => $first->annual_budget,
                    'budget' => $validated['budget'],
                    'commission_id' => $validated['commission_id'] ?? null,
                    'deadline_days' => 20,
                    'status' => 'draft',
                    'competition_number' => $validated['up_number'],
                    'is_test' => $this->explicitTestFlagForCreate($request),
                ];

                if (! empty($validated['start_date'])) {
                    $start = \Carbon\Carbon::parse($validated['start_date']);
                    $data['start_date'] = $start->toDateString();
                    $data['end_date'] = $start->copy()->addDays(20)->toDateString();
                }

                $draft = new Competition($data);
                $instance->assertCallNumberAllowed(CompetitionAnnualInstance::CALL_SECOND, (string) $first->type);
                $instance->validateSecondCall($draft);

                $created = Competition::create($data);
                UpNumber::create([
                    'competition_id' => $created->id,
                    'number' => $validated['up_number'],
                ]);

                return $created->fresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors([
                'error' => CompetitionAnnualInstance::MSG_CONCURRENT_SECOND_CALL,
            ])->withInput();
        } catch (QueryException $e) {
            if ($this->isCompetitionCallNumberUniqueViolation($e)) {
                return back()->withErrors([
                    'error' => CompetitionAnnualInstance::MSG_CONCURRENT_SECOND_CALL,
                ])->withInput();
            }
            throw $e;
                } catch (DomainException $e) {
            return back()->withErrors([
                'error' => $instance->userFacingMessage($e),
            ])->withInput();
        }

        if ($second->commission_id && $second->commission) {
            $this->notifyCommissionMembersAboutCompetition($second->commission, $second);
        }

        return redirect()->route('admin.competitions.show', $second)
            ->with('success', 'Drugi Poziv je uspješno kreiran kao nacrt.');
    }

    /**
     * Prikaz određenog konkursa
     */
    public function showCompetition(Competition $competition)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);
        $isSuperAdmin = $user->role && in_array($user->role->name, ['admin', 'superadmin']);
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';

        // Ako nije admin, proveri da li je član komisije i da li je konkurs dodijeljen njegovoj komisiji
        if (! $isAdmin && ! $this->isCommissionMemberForCompetition($competition)) {
            abort(403, 'Nemate pristup ovom konkursu.');
        }

        // Proveri da li je predsjednik komisije (za prikaz dodatnih opcija)
        $isChairman = $this->isCommissionChairmanForCompetition($competition);

        // Proveri da li je član komisije
        $isCommissionMember = $this->isCommissionMemberForCompetition($competition);

        $competition->loadCount('applications');
        $competition->load(['commission', 'upNumber']);

        $typeLabel = $this->getCompetitionTypeLabel($competition->type);
        $isKomisijaView = $isCommissionMember && ! $isAdmin && ! $isCompetitionAdmin;

        // Članovi komisije ne mogu vidjeti draft prijave; prijave su im vidljive tek nakon isteka roka za prijavljivanje.
        // Ženska prijava ostaje bez pojedinačnog prikaza dok stvarni rok ne istekne, uključujući administratorske uloge.
        $applicationsQuery = $competition->applications();
        $zenskoContentLocked = ZenskoPreDeadlineContentGate::individualContentIsLocked($competition);

        if ($zenskoContentLocked) {
            $applicationsQuery->whereRaw('1 = 0');
        } else {
            $applicationsQuery->with(['user', 'businessPlan']);
        }

        if (! $zenskoContentLocked && $isCommissionMember && ! $isAdmin) {
            $applicationsQuery->where('status', '!=', 'draft');
            // Prijave su komisiji vidljive tek nakon isteka roka za prijavljivanje (20 dana)
            if (! $competition->isCanonicalTestPreview()
                && ! $competition->isApplicationDeadlinePassed()
                && ! in_array($competition->status, ['closed', 'completed'])) {
                $applicationsQuery->whereRaw('1 = 0'); // prazna lista
            }
        }

        $applications = $applicationsQuery->latest()->paginate(20);

        // Proveri da li je deadline prošao (za prikaz dugmeta "Zatvori konkurs")
        $deadline = $competition->deadline;
        $isDeadlinePassed = $deadline && now()->isAfter($deadline);

        // Rang lista:
        // - za zaključene konkurse (closed/completed) dostupna je i konkurs_admin roli kao read-only
        // - za ostale statuse ostaje stara logika (kada je rang lista formirana)
        $showRankingLink = in_array($competition->status, ['closed', 'completed'])
            ? ($isSuperAdmin || $isChairman || $isCommissionMember || $isCompetitionAdmin)
            : (($isSuperAdmin || $isChairman || $isCommissionMember) && $competition->isRankingFormed());

        $omladinskoAnnualOverview = $this->omladinskoAnnualOverviewForShow($competition);

        $canonicalCommissionOverview = $isAdmin && $competition->type === CompetitionProfileResolver::TYPE_CANONICAL
            ? app(CanonicalCommissionAdministrationService::class)->overview($competition)
            : null;

        $testApplicationPhase = $competition->isCanonicalTestPreview()
            ? app(CanonicalTestApplicationPhaseService::class)->presentation($competition, $user)
            : null;

        return view('admin.competitions.show', array_merge(
            compact('competition', 'applications', 'isAdmin', 'isSuperAdmin', 'isCompetitionAdmin', 'isChairman', 'isCommissionMember', 'isDeadlinePassed', 'showRankingLink', 'typeLabel', 'isKomisijaView', 'canonicalCommissionOverview', 'testApplicationPhase'),
            $omladinskoAnnualOverview
        ));
    }

    /**
     * Forma za izmjenu konkursa
     */
    public function editCompetition(Competition $competition)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        // Proveri da li je konkurs završen
        if (in_array($competition->status, ['closed', 'completed'])) {
            abort(403, 'Ne možete izmeniti završeni konkurs.');
        }

        // Ako nije admin, proveri da li je predsjednik komisije i da li je konkurs dodijeljen njegovoj komisiji
        if (! $isAdmin && ! $this->isCommissionChairmanForCompetition($competition)) {
            abort(403, 'Nemate dozvolu za izmjenu ovog konkursa.');
        }

        $commissions = Commission::where('status', 'active')->orderBy('year', 'desc')->get();
        $isPlatformSuperadmin = $user->role && $user->role->name === 'superadmin';

        return view('admin.competitions.edit', compact('competition', 'commissions', 'isAdmin', 'isPlatformSuperadmin'));
    }

    /**
     * Ažuriranje konkursa
     */
    public function updateCompetition(Request $request, Competition $competition)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        // Proveri da li je konkurs završen
        if (in_array($competition->status, ['closed', 'completed'])) {
            abort(403, 'Ne možete izmeniti završeni konkurs.');
        }

        // Ako nije admin, proveri da li je predsjednik komisije i da li je konkurs dodijeljen njegovoj komisiji
        if (! $isAdmin && ! $this->isCommissionChairmanForCompetition($competition)) {
            abort(403, 'Nemate dozvolu za izmjenu ovog konkursa.');
        }

        $requestedStatus = $request->input('status');
        if (
            ($competition->type === 'zensko' || $request->input('type') === 'zensko')
            && in_array($requestedStatus, ['completed', 'closed'], true)
        ) {
            return back()->withErrors([
                'status' => 'Konkurs ženskog preduzetništva zatvara se kroz radnju za zatvaranje konkursa.',
            ])->withInput();
        }

        $isOmladinsko = $competition->isOmladinskoProfile();
        if ($isOmladinsko) {
            $competition->loadMissing('upNumber');
        }
        $isPublishedOmladinsko = $isOmladinsko && $competition->status !== 'draft';
        $budgetRule = $isOmladinsko ? 'required|numeric|gt:0' : 'required|numeric|min:0';

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => CompetitionProfileResolver::validationRule(),
            'up_number' => 'required|string|max:255',
            'year' => 'required|integer|min:2020|max:2100',
            'budget' => $budgetRule,
            'start_date' => 'nullable|date',
            'status' => 'required|in:draft,published,completed',
            'commission_id' => 'nullable|exists:commissions,id',
            'is_test_preview' => 'nullable|boolean',
        ], [
            'title.required' => 'Naziv konkursa je obavezan.',
            'type.required' => 'Tip konkursa je obavezan.',
            'up_number.required' => 'UP broj konkursa je obavezan.',
            'year.required' => 'Godina je obavezna.',
            'budget.required' => 'Budžet je obavezan.',
            'budget.gt' => CompetitionAnnualInstance::MSG_BUDGET_NOT_POSITIVE,
            'commission_id.exists' => 'Izabrana komisija ne postoji.',
        ]);

        if ($isOmladinsko) {
            $lockErrors = $this->omladinskoLockedFieldErrors($competition, $validated);
            if ($lockErrors !== []) {
                return back()->withErrors($lockErrors)->withInput();
            }

            $validated['type'] = $competition->type;
            $validated['year'] = $competition->isSecondCall() || $isPublishedOmladinsko
                ? $competition->year
                : $validated['year'];
            if ($isPublishedOmladinsko) {
                $validated['budget'] = $competition->budget;
                $validated['up_number'] = $competition->upNumber?->number ?? $validated['up_number'];
            }
            if ($competition->isSecondCall()) {
                $validated['year'] = $competition->year;
            }
        }

        $policy = CompetitionProfileResolver::resolve($validated['type']);
        if (
            $validated['status'] === 'published'
            && $competition->status !== 'published'
            && ($policy->isFailClosed() || $competition->profile()->isFailClosed())
        ) {
            return back()->withErrors([
                'status' => 'Objava nije dozvoljena za ovaj profil.',
            ])->withInput();
        }

        if (
            $validated['status'] === 'published'
            && $competition->status !== 'published'
            && $policy->publicationMode() === CompetitionProfilePolicy::PUBLICATION_GUARDED
        ) {
            return back()->withErrors([
                'status' => 'Objava je moguća samo kroz službenu akciju objave.',
            ])->withInput();
        }

        if (
            $validated['status'] === 'completed'
            && ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL || $validated['type'] === CompetitionProfileResolver::TYPE_CANONICAL)
        ) {
            return back()->withErrors([
                'status' => 'Kanonski Poziv se zatvara samo nakon objave potpisane formalne Odluke, kroz kanonsko zatvaranje.',
            ])->withInput();
        }

        $lifecycle = app(PublishedCallLifecycleLock::class);
        $lifecycleErrors = $lifecycle->editErrors($competition, $validated);
        if ($lifecycleErrors !== []) {
            return back()->withErrors($lifecycleErrors)->withInput();
        }
        $windowLocked = $lifecycle->locks($competition) && $competition->status !== 'draft';

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'year' => $validated['year'],
            'budget' => $validated['budget'],
            'status' => $validated['status'],
            'commission_id' => $validated['commission_id'] ?? null,
            'deadline_days' => $windowLocked ? $competition->deadline_days : 20,
        ];

        // Test-preview je dozvoljen isključivo za kanonski MMSP nacrt i samo administratorskim ulogama.
        if ($validated['type'] === CompetitionProfileResolver::TYPE_CANONICAL) {
            $data['is_test_preview'] = $isAdmin && $validated['status'] === 'draft'
                ? $request->boolean('is_test_preview')
                : (bool) $competition->is_test_preview;

            if ($validated['status'] !== 'draft') {
                $data['is_test_preview'] = false;
            }
        } else {
            $data['is_test_preview'] = false;
        }

        if (app(CanonicalTestApplicationPhaseService::class)->editLeavesClosedPreview(
            $competition,
            $validated,
            (bool) ($data['is_test_preview'] ?? false),
        )) {
            return back()->withErrors([
                'is_test_preview' => CanonicalTestApplicationPhaseService::PREVIEW_LOCKED_MESSAGE,
            ])->withInput();
        }

        if ($isOmladinsko) {
            $data['call_number'] = $competition->call_number;
            $data['type'] = CompetitionAnnualInstance::PROFILE_OMLADINSKO;
            if ($competition->isFirstCall() && $competition->status === 'draft') {
                $data['annual_budget'] = $validated['budget'];
            } else {
                $data['annual_budget'] = $competition->annual_budget;
            }
            if ($competition->isSecondCall() || $isPublishedOmladinsko) {
                $data['year'] = $competition->year;
            }
            if ($isPublishedOmladinsko) {
                $data['budget'] = $competition->budget;
            }
        }

        // Ako vraćamo konkurs u status 'published' ili 'draft', poništi datum zatvaranja
        if (in_array($validated['status'], ['published', 'draft'])) {
            $data['closed_at'] = null;
        }

        if (! empty($validated['start_date'])) {
            $start = \Carbon\Carbon::parse($validated['start_date']);
            $data['start_date'] = $start->toDateString();
            $data['end_date'] = $start->copy()->addDays(20)->toDateString();
        }

        if ($competition->isCanonicalTestApplicationPhaseClosed()) {
            $submittedStart = $validated['start_date'] ?? null;
            $storedStart = $competition->start_date?->toDateString();
            $submittedStartDate = is_string($submittedStart) && $submittedStart !== ''
                ? \Carbon\Carbon::parse($submittedStart)->toDateString()
                : null;
            if ($submittedStartDate !== null && $submittedStartDate !== $storedStart) {
                return back()->withErrors([
                    'start_date' => CanonicalTestApplicationPhaseService::DATES_LOCKED_MESSAGE,
                ])->withInput();
            }

            $data['start_date'] = $storedStart;
            $data['end_date'] = $competition->end_date?->toDateString();
            $data['deadline_days'] = $competition->deadline_days;
        }

        $oldCommissionId = $competition->commission_id;
        $newCommissionId = isset($validated['commission_id']) && $validated['commission_id'] !== ''
            ? (int) $validated['commission_id']
            : null;

        $assignmentError = $competition->commissionAssignmentChangeError($newCommissionId);
        if ($assignmentError) {
            return back()->withErrors(['commission_id' => $assignmentError])->withInput();
        }

        $profileConflict = $competition->commissionProfileConflictError($newCommissionId);
        if ($profileConflict) {
            return back()->withErrors(['commission_id' => $profileConflict])->withInput();
        }

        if ($isOmladinsko && $competition->status === 'draft') {
            $data['competition_number'] = $validated['up_number'];
        }

        if ($isOmladinsko) {
            $instance = app(CompetitionAnnualInstance::class);
            $pending = $competition->replicate();
            $pending->id = $competition->id;
            $pending->exists = true;
            $pending->fill($data);

            try {
                if ($competition->isFirstCall()) {
                    $instance->validateFirstCall($pending);
                } elseif ($competition->isSecondCall()) {
                    $instance->validateSecondCall($pending);
                    if ($validated['status'] === 'published') {
                        $publishReason = $instance->secondCallPublishBlockReason($pending);
                        if ($publishReason !== null) {
                            return back()->withErrors(['error' => $publishReason])->withInput();
                        }
                    }
                }
            } catch (DomainException $e) {
                return back()->withErrors([
                    'error' => $instance->userFacingMessage($e),
                ])->withInput();
            }
        }

        $wasOmladinskoDraft = $isOmladinsko && $competition->status === 'draft';
        $data['is_test'] = $this->resolvedTestFlag($request, $competition);

        $competition->update($data);

        if (! $isOmladinsko || $wasOmladinskoDraft) {
            $competition->upNumber()->updateOrCreate(
                ['competition_id' => $competition->id],
                ['number' => $validated['up_number']]
            );
        }

        // Ako je dodijeljena nova komisija, obavijesti članove te komisije
        $newCommissionId = $validated['commission_id'] ?? null;
        if ($newCommissionId && (int) $newCommissionId !== (int) $oldCommissionId) {
            $commission = Commission::with(['activeMembers.user'])->find($newCommissionId);
            if ($commission) {
                $this->notifyCommissionMembersAboutCompetition($commission, $competition);
            }
        }

        return redirect()->route('admin.competitions.show', $competition)
            ->with('success', 'Konkurs je uspješno ažuriran.');
    }

    /**
     * Objavljivanje konkursa
     */
    public function publishCompetition(Competition $competition, CallPublicationService $publisher)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);

        // Predsjednik komisije ne može objavljivati konkurse
        if (! $isAdmin) {
            abort(403, 'Nemate dozvolu za objavljivanje konkursa.');
        }

        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            $result = $publisher->publish($competition, $user);

            if (! $result->succeeded) {
                return redirect()->back()->withErrors(['error' => $result->error]);
            }

            return redirect()->back()->with('success', 'Konkurs je uspješno objavljen.');
        }

        if ($competition->profile()->isFailClosed()) {
            return redirect()->back()->withErrors(['error' => 'Objava nije dozvoljena za ovaj profil.']);
        }

        if ($competition->status !== 'draft') {
            return redirect()->back()->withErrors(['error' => 'Samo nacrti konkursa mogu biti objavljeni.']);
        }

        if ($competition->isOmladinskoProfile()) {
            $instance = app(CompetitionAnnualInstance::class);
            try {
                if ($competition->isFirstCall()) {
                    $instance->validateFirstCall($competition);
                } elseif ($competition->isSecondCall()) {
                    $publishReason = $instance->secondCallPublishBlockReason($competition);
                    if ($publishReason !== null) {
                        return redirect()->back()->withErrors(['error' => $publishReason]);
                    }
                } else {
                    return redirect()->back()->withErrors([
                        'error' => CompetitionAnnualInstance::MSG_INVALID_INSTANCE,
                    ]);
                }
            } catch (DomainException $e) {
                return redirect()->back()->withErrors([
                    'error' => $instance->userFacingMessage($e),
                ]);
            }
        }

        $now = now();
        $updateData = [
            'status' => 'published',
            'published_at' => $now,
            'deadline_days' => 20,
        ];

        // Ako nije postavljen start_date, postavi ga na danas
        if (! $competition->start_date) {
            $updateData['start_date'] = $now->toDateString();
            $updateData['end_date'] = $now->copy()->addDays(20)->toDateString();
        } else {
            // Ako je start_date postavljen (bio to današnji ili budući),
            // end_date mora biti 20 dana od tog start_date
            $updateData['end_date'] = $competition->start_date->copy()->addDays(20)->toDateString();
        }

        $competition->update($updateData);

        $redirect = redirect()->back()->with('success', 'Konkurs je uspješno objavljen.');
        if ($competition->isOmladinskoProfile() && ! $competition->fresh()->hasCompleteValidCommission()) {
            $redirect->with('commission_incomplete_warning', CommissionProfileConfig::OMLADINSKO_INCOMPLETE_PUBLISH_WARNING);
        }

        return $redirect;
    }

    /**
     * Zatvaranje konkursa
     */
    public function closeCompetition(Competition $competition)
    {
        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            $result = app(\App\Services\Competitions\Decision\CanonicalCloseService::class)->close($competition, auth()->user());

            return $result->succeeded
                ? redirect()->back()->with('success', 'Poziv je zatvoren i arhiviran.')
                : redirect()->back()->withErrors(['error' => $result->error]);
        }

        if ($competition->type === 'zensko') {
            return $this->finishZenskoClose(
                app(ZenskoDecisionProposalCloseService::class)->close($competition, auth()->user())
            );
        }

        // KN-FS-003 §15.4.1: zatvaranje je isključivo poslovna radnja Predsjednika Komisije.
        if (! $this->isCommissionChairmanForCompetition($competition)) {
            abort(403, 'Nemate dozvolu za zatvaranje konkursa. Samo predsjednik komisije može zatvarati konkurse.');
        }

        // Proveri da li je deadline prošao - konkurs se ne može zatvoriti dok je još otvoren za prijave
        $deadline = $competition->deadline;
        $isDeadlinePassed = $deadline && now()->isAfter($deadline);

        if (! $isDeadlinePassed) {
            return redirect()->back()
                ->withErrors(['error' => 'Ne možete zatvoriti konkurs dok je još otvoren za prijave. Rok za prijave mora prvo isteći.']);
        }

        // Konkurs se može zatvoriti tek nakon što predsjednik generiše odluku (donese zaključak za sve prijave)
        if (! $competition->hasChairmanCompletedDecisions()) {
            return redirect()->back()
                ->withErrors(['error' => 'Ne možete zatvoriti konkurs prije nego što donesete zaključak za sve prijave i generišete odluku o dodjeli sredstava.']);
        }

        if ($competition->isOmladinskoProfile()) {
            return $this->closeOmladinskoCompetition($competition);
        }

        // Jednak broj bodova ne nameće primaoca sredstava. Ostaje kontrola obrazloženja iste faze.
        $equalScoreBlock = app(\App\Services\Competitions\ZpEqualScoreAllocationGuard::class)
            ->blockReason($competition);
        if ($equalScoreBlock !== null) {
            return redirect()->back()->withErrors(['error' => $equalScoreBlock]);
        }

        // Proveri da li postoje prijave koje nisu ocijenjene
        $submittedApplications = $competition->applications()
            ->where('status', 'submitted')
            ->get();

        if ($submittedApplications->count() > 0) {
            // Proveri da li sve prijave imaju ocjene od svih članova komisije
            $commission = $competition->commission;
            if ($commission) {
                $activeMembers = $commission->activeMembers()->get();
                $activeMemberIds = $activeMembers->pluck('id');

                foreach ($submittedApplications as $application) {
                    // Ako je deadline prošao, provjeri da li je prijava kompletna
                    $isIncomplete = false;
                    if ($isDeadlinePassed) {
                        // Provjeri da li prijava ima biznis plan i da li je obrazac kompletan
                        // Napomena: Provjera dokumenata je uklonjena - predsjednik komisije će odbiti prijavu ako nedostaju dokumenti kroz formu za ocjenjivanje
                        $hasBusinessPlan = $application->businessPlan !== null;
                        $isObrazacComplete = $application->isObrazacComplete();

                        // Ako prijava nije kompletna (nema biznis plan ili obrazac nije kompletan), tretiraj je kao nepotpunu
                        if (! $hasBusinessPlan || ! $isObrazacComplete) {
                            $isIncomplete = true;

                            // Automatski postavi status na 'rejected' za nepotpune prijave nakon isteka deadline-a
                            if ($application->status === 'submitted') {
                                $application->update([
                                    'status' => 'rejected',
                                    'rejection_reason' => 'Prijava je nepotpuna (nedostaje biznis plan ili obrazac nije kompletan) i rok za prijave je istekao.',
                                ]);
                            }
                        }
                    }

                    // Ako prijava nije nepotpuna, provjeri da li je ocijenjena
                    if (! $isIncomplete) {
                        $evaluatedByMemberIds = $application->evaluationScores()
                            ->whereIn('commission_member_id', $activeMemberIds)
                            ->pluck('commission_member_id');

                        // Ako neki član komisije nije ocijenio prijavu, preusmeri na formu za ocjenjivanje
                        $missingEvaluations = $activeMemberIds->diff($evaluatedByMemberIds);
                        if ($missingEvaluations->count() > 0) {
                            return redirect()->route('evaluation.index', ['competition_id' => $competition->id])
                                ->withErrors(['error' => 'Ne možete zatvoriti konkurs dok postoje prijave koje nisu ocijenjene od svih članova komisije. Molimo prvo ocijenite sve prijave.']);
                        }
                    }
                }
            }
        }

        // Ako je deadline prošao, draft prijave ostaju draft (samo za pregled).
        // Ne prelaze automatski u rejected.

        // Zamrzni rang pozicije u trenutku zatvaranja konkursa,
        // da arhiva uvijek prikaže isti poredak kao zaključena rang lista.
        $competition->load('commission');

        if ($competition->isOmladinskoProfile()) {
            $youthCloseBlock = app(\App\Services\CanonicalIndividualScoringService::class)
                ->youthCloseFreezeBlockReason($competition);
            if ($youthCloseBlock !== null) {
                return redirect()->back()->withErrors(['error' => $youthCloseBlock]);
            }
        } else {
            $rankableApplications = $competition->applications()
                ->with(['evaluationScores', 'eliminatoryCheck', 'prigovor'])
                ->get()
                ->filter(function ($application) {
                    if ($application->isEliminatedFromScoring()) {
                        return false;
                    }

                    if ($application->evaluationScores->count() === 0) {
                        return false;
                    }

                    return $application->meetsMinimumScore();
                });

            // KN-FS-003 §14.6: freeze shared competition ranks (not unique 1..n / id tie-break).
            app(\App\Services\CanonicalIndividualScoringService::class)
                ->assignAboveLineRankingPositions($rankableApplications);
        }

        $competition->update([
            'status' => 'completed',
            'closed_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Konkurs je uspješno zatvoren. Status konkursa je Završen.');
    }

    /**
     * PM zatvaranje. Sve provjere koje mogu odbiti zatvaranje rade se prije
     * upisa statusa prijava. Upis je u istoj transakciji kao i završetak konkursa.
     */
    private function closeOmladinskoCompetition(Competition $competition)
    {
        $store = app(YouthDecisionDocumentStore::class);

        try {
            return DB::transaction(function () use ($competition, $store) {
                $locked = Competition::query()->whereKey($competition->id)->lockForUpdate()->first();
                if ($locked === null || ! $locked->isOmladinskoProfile()) {
                    return redirect()->back()->withErrors([
                        'error' => 'Zatvaranje konkursa trenutno nije moguće jer stanje konkursa nije moglo biti ponovo pročitano.',
                    ]);
                }

                if (in_array($locked->status, ['closed', 'completed'], true)) {
                    return redirect()->back()->with('success', 'Konkurs je uspješno zatvoren. Status konkursa je Završen.');
                }

                if (! $locked->hasChairmanCompletedDecisions()) {
                    return redirect()->back()
                        ->withErrors(['error' => 'Ne možete zatvoriti konkurs prije nego što donesete zaključak za sve prijave i generišete odluku o dodjeli sredstava.']);
                }

                $youthCloseBlock = app(\App\Services\CanonicalIndividualScoringService::class)
                    ->youthCloseFreezeBlockReason($locked);
                if ($youthCloseBlock !== null) {
                    return redirect()->back()->withErrors(['error' => $youthCloseBlock]);
                }

                try {
                    $document = $store->latestValidDocument($locked);
                } catch (YouthDecisionDocumentStoreException $exception) {
                    if ($exception->getMessage() !== YouthDecisionDocumentStore::HASH_MISMATCH) {
                        throw $exception;
                    }
                    $document = null;
                }

                if ($document === null) {
                    return redirect()->back()->withErrors(['error' => YouthDecisionDocumentStore::CLOSE_BLOCKED]);
                }

                $lockedDocument = YouthDecisionDocument::query()->whereKey($document->id)->lockForUpdate()->first();
                if ($lockedDocument === null || (int) $lockedDocument->competition_id !== (int) $locked->id) {
                    return redirect()->back()->withErrors(['error' => YouthDecisionDocumentStore::CLOSE_BLOCKED]);
                }

                try {
                    $confirmed = $store->latestValidDocument($locked);
                } catch (YouthDecisionDocumentStoreException $exception) {
                    if ($exception->getMessage() !== YouthDecisionDocumentStore::HASH_MISMATCH) {
                        throw $exception;
                    }
                    $confirmed = null;
                }

                if ($confirmed === null || (int) $confirmed->id !== (int) $lockedDocument->id) {
                    return redirect()->back()->withErrors(['error' => YouthDecisionDocumentStore::CLOSE_BLOCKED]);
                }

                $submittedApplications = $locked->applications()
                    ->where('status', 'submitted')
                    ->get();
                $toReject = [];
                $commission = $locked->commission;
                if ($submittedApplications->count() > 0 && $commission) {
                    $activeMemberIds = $commission->activeMembers()->get()->pluck('id');
                    foreach ($submittedApplications as $application) {
                        $hasBusinessPlan = $application->businessPlan !== null;
                        $isObrazacComplete = $application->isObrazacComplete();
                        if (! $hasBusinessPlan || ! $isObrazacComplete) {
                            if ($application->status === 'submitted') {
                                $toReject[] = $application;
                            }

                            continue;
                        }

                        $evaluatedByMemberIds = $application->evaluationScores()
                            ->whereIn('commission_member_id', $activeMemberIds)
                            ->pluck('commission_member_id');
                        if ($activeMemberIds->diff($evaluatedByMemberIds)->count() > 0) {
                            return redirect()->route('evaluation.index', ['competition_id' => $locked->id])
                                ->withErrors(['error' => 'Ne možete zatvoriti konkurs dok postoje prijave koje nisu ocijenjene od svih članova komisije. Molimo prvo ocijenite sve prijave.']);
                        }
                    }
                }

                foreach ($toReject as $application) {
                    $application->update([
                        'status' => 'rejected',
                        'rejection_reason' => 'Prijava je nepotpuna (nedostaje biznis plan ili obrazac nije kompletan) i rok za prijave je istekao.',
                    ]);
                }

                $locked->update([
                    'status' => 'completed',
                    'closed_at' => now(),
                ]);

                return redirect()->back()->with('success', 'Konkurs je uspješno zatvoren. Status konkursa je Završen.');
            });
        } catch (YouthDecisionDocumentStoreException) {
            return redirect()->back()->withErrors([
                'error' => 'Zatvaranje konkursa trenutno nije moguće jer sačuvana Word odluka nije mogla biti provjerena.',
            ]);
        }
    }

    private function finishZenskoClose(ZenskoDecisionProposalCloseResult $result)
    {
        if ($result->abortStatus !== null) {
            abort($result->abortStatus, (string) $result->abortMessage);
        }

        if ($result->redirectRoute !== null) {
            return redirect()
                ->route($result->redirectRoute, $result->redirectParameters)
                ->withErrors(['error' => $result->error]);
        }

        if (! $result->succeeded) {
            return redirect()->back()->withErrors(['error' => $result->error]);
        }

        return redirect()->back()->with('success', 'Konkurs je uspješno zatvoren. Status konkursa je Završen.');
    }

    /**
     * Izričita oznaka testnog konkursa. Naziv, datum i ID je ne određuju.
     */
    private function explicitTestFlagForCreate(Request $request): bool
    {
        $user = auth()->user();
        if (! $user || ! $user->role || $user->role->name !== 'superadmin') {
            return false;
        }

        return $request->boolean('is_test');
    }

    private function resolvedTestFlag(Request $request, Competition $competition): bool
    {
        if (! $request->exists('is_test')) {
            return (bool) $competition->is_test;
        }

        $posted = $request->boolean('is_test');
        if ($posted === (bool) $competition->is_test) {
            return $posted;
        }

        $user = auth()->user();
        if (! $user || ! $user->role || $user->role->name !== 'superadmin') {
            abort(403, 'Samo super administrator može označiti konkurs kao testni.');
        }

        if ($competition->status !== 'draft') {
            abort(422, 'Oznaka testnog konkursa ne može se mijenjati nakon objavljivanja.');
        }

        return $posted;
    }

    /**
     * Brisanje konkursa
     */
    public function destroyCompetition(Competition $competition)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';

        if (in_array($competition->status, ['closed', 'completed'], true)) {
            abort(403, 'Arhivirani konkurs ne može da se obriše redovnim brisanjem. Zatvoren ili završen konkurs ostaje u arhivi.');
        }

        $deleteBlockReason = app(PublishedCallLifecycleLock::class)->deleteBlockReason($competition);
        if ($deleteBlockReason !== null) {
            abort(403, $deleteBlockReason);
        }

        // Ako nije admin i nije konkurs_admin, proveri da li je predsjednik komisije i da li je konkurs dodijeljen njegovoj komisiji
        if (! $isAdmin && ! $this->isCommissionChairmanForCompetition($competition)) {
            abort(403, 'Nemate dozvolu za brisanje ovog konkursa.');
        }

        // Proveri da li ima prijava (samo za aktivne konkurse, ali ne blokiraj konkurs_admin)
        if (! in_array($competition->status, ['closed', 'completed']) && $competition->applications()->count() > 0 && ! $isCompetitionAdmin) {
            return redirect()->back()->withErrors(['error' => 'Ne možete obrisati konkurs koji već ima prijave.']);
        }

        $competition->delete();

        return redirect()->route('admin.competitions.index')
            ->with('success', 'Konkurs je uspješno obrisan.');
    }

    /**
     * Lista svih prijava
     */
    public function applications(Request $request)
    {
        // Proveri da li je konkurs_admin - oni nemaju pristup upravljanju aplikacijama
        $user = auth()->user();
        if ($user->role && $user->role->name === 'konkurs_admin') {
            abort(403, 'Nemate pristup upravljanju aplikacijama.');
        }

        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'superadmin']);
        $isKomisija = $user->role && $user->role->name === 'komisija';

        $query = Application::with(['user', 'competition', 'evaluationScores']);

        if ($isAdmin) {
            $lockedZenskoCompetitionIds = ZenskoPreDeadlineContentGate::lockedCompetitionIds();
            if ($lockedZenskoCompetitionIds !== []) {
                $query->whereNotIn('competition_id', $lockedZenskoCompetitionIds);
            }
        }

        // Filtriranje po statusu
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Članovi komisije ne mogu vidjeti draft prijave; prijave su im vidljive tek nakon isteka roka za prijavljivanje
        if ($isKomisija && ! $isAdmin) {
            $query->where('status', '!=', 'draft');
            $commissionId = $this->getCommissionIdForMember();
            if ($commissionId) {
                $competitionIdsVisible = Competition::where('commission_id', $commissionId)->get()
                    ->filter(fn ($c) => in_array($c->status, ['closed', 'completed']) || $c->isApplicationDeadlinePassed())
                    ->pluck('id');
                $query->whereIn('competition_id', $competitionIdsVisible);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filtriranje po konkursu
        if ($request->has('competition_id') && $request->competition_id !== '') {
            $query->where('competition_id', $request->competition_id);
        }

        // Pretraga po nazivu biznis plana
        if ($request->has('search') && $request->search !== '') {
            $query->where('business_plan_name', 'like', '%'.$request->search.'%');
        }

        $applications = $query->latest()->paginate(20);
        $competitions = Competition::where('status', 'published')->orWhere('status', 'closed')->get();

        return view('admin.applications.index', compact('applications', 'competitions'));
    }

    /**
     * Prikaz određene prijave (admin)
     */
    public function showApplication(Application $application)
    {
        $user = auth()->user();
        $isAdmin = $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin']);
        $roleName = $user->role ? $user->role->name : null;
        $competition = $application->competition;

        if ($competition && ZenskoPreDeadlineContentGate::individualContentIsLocked($competition)) {
            abort(403, ZenskoPreDeadlineContentGate::INDIVIDUAL_CONTENT_LOCKED_MESSAGE);
        }

        if ($roleName === 'konkurs_admin'
            && $competition
            && $competition->type === 'zensko'
            && ! in_array($competition->status, ['closed', 'completed'], true)) {
            abort(403, 'Administrator konkursa može pregledati obrasce samo za arhivirane konkurse.');
        }

        // Ako nije admin, proveri da li je član komisije i da li je prijava vezana za konkurs dodijeljen njegovoj komisiji
        if (! $isAdmin) {
            $competition = $application->competition;
            if (! $competition || ! $this->isCommissionMemberForCompetition($competition)) {
                abort(403, 'Nemate pristup ovoj prijavi.');
            }

            // Članovi komisije mogu vidjeti samo prijave koje su podnesene (status 'submitted' ili viši)
            // Ne mogu vidjeti draft prijave
            if ($application->status === 'draft') {
                abort(403, 'Prijava još nije podnesena. Članovi komisije mogu vidjeti prijavu tek nakon što korisnik klikne na "Podnesi prijavu".');
            }
            // Prijave su komisiji vidljive tek nakon isteka roka za prijavljivanje (20 dana).
            // Izuzetak je isključivo MMSP draft sa uključenim testnim preview režimom.
            $competition = $application->competition;
            if ($competition
                && ! $competition->isCanonicalTestPreview()
                && ! in_array($competition->status, ['closed', 'completed'])
                && ! $competition->isApplicationDeadlinePassed()) {
                abort(403, 'Prijave su komisiji vidljive tek nakon isteka roka za prijavljivanje na konkurs (20 dana). Do tada prijave nisu dostupne za pregled ni ocjenjivanje.');
            }
        }

        $application->load(['user', 'competition', 'businessPlan', 'documents', 'evaluationScores.commissionMember', 'contract', 'reports', 'eliminatoryCheck', 'eliminatoryNotice', 'prigovor']);

        if ($application->isCanonicalProfile()) {
            $application->load(['canonicalApplicantForm', 'canonicalInvestmentPlan', 'finalClaim']);
        }

        return view('admin.applications.show', compact('application'));
    }

    /**
     * Lista svih komisija
     */
    public function commissions()
    {
        $commissions = Commission::withCount('members')
            ->withCount('activeMembers')
            ->orderBy('year', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.commissions.index', compact('commissions'));
    }

    /**
     * Forma za kreiranje nove komisije
     */
    public function createCommission(Request $request)
    {
        $targetCompetition = $request->filled('competition_id')
            ? Competition::find($request->integer('competition_id'))
            : null;

        $commissionFormTypes = [];
        foreach (CommissionProfileConfig::sharedFormTypeLabels() as $type => $label) {
            if (CommissionProfileConfig::for($type)->providesCommission) {
                $commissionFormTypes[$type] = $label;
            }
        }

        $selectedCompetitionType = null;
        $postedType = old('competition_type', $request->query('competition_type'));
        if (is_string($postedType) && isset($commissionFormTypes[$postedType])) {
            $selectedCompetitionType = $postedType;
        }

        if ($selectedCompetitionType === null && $targetCompetition) {
            $targetType = $targetCompetition->type;
            if (is_string($targetType) && isset($commissionFormTypes[$targetType])) {
                $selectedCompetitionType = $targetType;
            }
        }

        $isOmladinskoCommissionForm = $selectedCompetitionType === CommissionProfileConfig::PROFILE_OMLADINSKO;
        $isCanonicalCommissionForm = $selectedCompetitionType === CommissionProfileConfig::PROFILE_CANONICAL;
        $isThreeSeatCommissionForm = CommissionProfileConfig::usesThreeSeatSharedForm($selectedCompetitionType);

        $competitions = collect();
        if ($selectedCompetitionType !== null) {
            $competitions = Competition::whereIn('status', ['draft', 'published'])
                ->where('type', $selectedCompetitionType)
                ->with('commission')
                ->orderBy('year', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('admin.commissions.create', compact(
            'competitions',
            'targetCompetition',
            'isOmladinskoCommissionForm',
            'isCanonicalCommissionForm',
            'isThreeSeatCommissionForm',
            'selectedCompetitionType',
            'commissionFormTypes'
        ));
    }

    /**
     * Snimanje nove komisije
     */
    public function storeCommission(Request $request)
    {
        // Automatski izračunaj datum završetka (1 godina od početka)
        $startDate = $request->input('start_date');
        $endDate = null;
        if ($startDate) {
            $start = \Carbon\Carbon::parse($startDate);
            $endDate = $start->copy()->addYears(1)->format('Y-m-d');
            $request->merge(['end_date' => $endDate]);
        }

        // Proveri da li se email-ovi ponavljaju između članova
        $emails = [];
        $membersData = $request->input('members', []);

        // Filtriraj samo popunjene članove (koji imaju email)
        $filledMembers = [];
        foreach ($membersData as $index => $member) {
            if (! empty($member['email'])) {
                $filledMembers[$index] = $member;
                $email = strtolower($member['email']);

                // Proveri da li se email ponavlja između članova
                if (in_array($email, $emails)) {
                    return back()->withErrors(['members.'.$index.'.email' => 'E-mail se ne može ponavljati između članova komisije.'])->withInput();
                }

                $emails[] = $email;
            }
        }

        $requestedCompetitionIds = collect($request->input('competition_ids', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $requestedProfile = CommissionProfileConfig::assertSupportedStoredProfile($request->input('competition_type'));
        if ($requestedProfile['error']) {
            return back()->withErrors(['competition_type' => $requestedProfile['error']])->withInput();
        }

        $assignmentError = CommissionProfileConfig::selectedCompetitionsMatchProfile(
            $requestedCompetitionIds,
            $requestedProfile['type']
        );
        if ($assignmentError) {
            return back()->withErrors(['competition_ids' => $assignmentError])->withInput();
        }

        $isThreeSeatForm = CommissionProfileConfig::usesThreeSeatSharedForm($requestedProfile['type']);
        $profileConfig = CommissionProfileConfig::for($requestedProfile['type']);
        $maxMembers = $profileConfig->seatCount;
        $lastMemberIndex = $maxMembers - 1;
        $incompleteMessage = CommissionProfileConfig::incompleteCreateMessage($requestedProfile['type']);
        $invalidSeatMessage = CommissionProfileConfig::invalidSeatMessage($requestedProfile['type']);
        $memberTypeRejectedMessage = CommissionProfileConfig::memberTypeRejectedMessage($requestedProfile['type']);
        $presidentCountMessage = CommissionProfileConfig::presidentCountMessage($requestedProfile['type']);
        $pmMemberTypes = [];

        if ($isThreeSeatForm) {
            foreach ($membersData as $index => $member) {
                if (empty($member['email'])) {
                    continue;
                }
                $seat = isset($member['canonical_seat_no']) && $member['canonical_seat_no'] !== ''
                    ? (int) $member['canonical_seat_no']
                    : 0;
                if ((int) $index >= 3 || ($seat !== 0 && ! $profileConfig->allowsSeat($seat))) {
                    return back()->withErrors([
                        'members.'.$index.'.canonical_seat_no' => $invalidSeatMessage,
                    ])->withInput();
                }
                if (array_key_exists('member_type', $member) && $member['member_type'] !== null && $member['member_type'] !== '') {
                    return back()->withErrors([
                        'members.'.$index.'.member_type' => $memberTypeRejectedMessage,
                    ])->withInput();
                }
            }
        }

        for ($seat = 0; $seat <= $lastMemberIndex; $seat++) {
            if (empty($membersData[$seat]['email'])) {
                return back()->withErrors(['members' => $incompleteMessage])->withInput();
            }
        }

        $pmMemberTypes = [];
        if ($requestedProfile['type'] === CommissionProfileConfig::PROFILE_OMLADINSKO) {
            $appliedFunctions = $this->applyPmOrganizationalFunctions($membersData);
            if ($appliedFunctions['error']) {
                return back()->withErrors($appliedFunctions['error'])->withInput();
            }
            $membersData = $appliedFunctions['members'];
            $pmMemberTypes = $appliedFunctions['types'];
            $request->merge(['members' => $membersData]);
        }

        if ($requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL) {
            $appliedFunctions = $this->applyMmspArticle7Functions($membersData);
            if ($appliedFunctions['error']) {
                return back()->withErrors($appliedFunctions['error'])->withInput();
            }
            $membersData = $appliedFunctions['members'];
            $request->merge(['members' => $membersData]);
        }

        if (count($filledMembers) !== $maxMembers) {
            return back()->withErrors(['members' => $incompleteMessage])->withInput();
        }

        $rules = [
            'name' => 'required|string|max:255',
            'year' => 'required|integer|min:2020|max:2100',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'members' => 'required|array|size:'.$maxMembers,
            'competition_type' => 'required|in:'.implode(',', CommissionProfileConfig::SUPPORTED_STORED_PROFILES),
            'competition_ids' => 'nullable|array',
            'competition_ids.*' => 'exists:competitions,id',
        ];

        for ($i = 0; $i <= $lastMemberIndex; $i++) {
            $rules["members.{$i}.name"] = 'required|string|max:255';
            $rules["members.{$i}.email"] = 'required|email|max:255';
            $rules["members.{$i}.password"] = 'nullable|string|min:8';
            $rules["members.{$i}.position"] = 'required|in:predsjednik,clan';
            $rules["members.{$i}.organization"] = $requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL
                ? 'required|string|max:255'
                : 'nullable|string|max:255';
            if ($requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL) {
                $rules["members.{$i}.mmsp_function"] = 'required|in:predsjednik,sekretar,spoljasnji';
                $rules["members.{$i}.external_category"] = 'nullable|in:udruzenje,biznis,akademska_zajednica';
                $rules["members.{$i}.canonical_seat"] = 'required|in:predsjednik,sekretar,spoljasnji';
            }
            if ($isThreeSeatForm) {
                $rules["members.{$i}.canonical_seat_no"] = 'required|integer|in:1,2,3';
            } else {
                $rules["members.{$i}.member_type"] = 'required|in:opstina,udruzenje,zene_mreza';
            }
        }

        $messages = [
            'name.required' => 'Naziv komisije je obavezan.',
            'year.required' => 'Godina je obavezna.',
            'start_date.required' => 'Datum početka je obavezan.',
            'end_date.required' => 'Datum završetka je obavezan.',
            'end_date.after' => 'Datum završetka mora biti posle datuma početka.',
            'members.required' => $incompleteMessage,
            'members.size' => $incompleteMessage,
            'members.max' => CommissionProfileConfig::membersMaxMessage($requestedProfile['type']),
            'competition_type.required' => CommissionProfileConfig::PROFILE_REQUIRED_MESSAGE,
            'competition_type.in' => CommissionProfileConfig::UNSUPPORTED_PROFILE_ASSIGNMENT_MESSAGE,
            'competition_ids.*.exists' => CommissionProfileConfig::UNKNOWN_COMPETITION_ASSIGNMENT_MESSAGE,
        ];

        for ($i = 0; $i <= $lastMemberIndex; $i++) {
            $messages["members.{$i}.name.required"] = 'Ime i prezime člana je obavezno.';
            $messages["members.{$i}.email.required"] = 'E-mail člana je obavezan.';
            $messages["members.{$i}.email.email"] = 'E-mail člana mora biti validan.';
            $messages["members.{$i}.password.min"] = 'Password člana mora imati minimum 8 karaktera.';
            $messages["members.{$i}.position.required"] = 'Pozicija člana je obavezna.';
            $messages["members.{$i}.member_type.required"] = 'Tip člana je obavezan.';
            $messages["members.{$i}.canonical_seat_no.required"] = 'Kanonsko mjesto člana je obavezno.';
            $messages["members.{$i}.canonical_seat_no.in"] = $invalidSeatMessage;
            $messages["members.{$i}.organization.required"] = CommissionProfileConfig::MMSP_ORGANIZATION_REQUIRED_MESSAGE;
            $messages["members.{$i}.organization.required_if"] = 'Organizacija je obavezna za člana iz udruženja.';
            $messages["members.{$i}.mmsp_function.required"] = CommissionProfileConfig::MMSP_FUNCTION_INCOMPLETE_MESSAGE;
            $messages["members.{$i}.mmsp_function.in"] = CommissionProfileConfig::MMSP_FUNCTION_INVALID_MESSAGE;
        }

        $validated = $request->validate($rules, $messages);

        // Custom validacija: organizacija je obavezna za člana iz udruženja ako je član popunjen
        if (! $isThreeSeatForm && ! empty($validated['members'][3]['email']) &&
            isset($validated['members'][3]['member_type']) &&
            $validated['members'][3]['member_type'] === 'udruzenje' &&
            empty($validated['members'][3]['organization'])) {
            return back()->withErrors(['members.3.organization' => 'Organizacija je obavezna za člana iz udruženja.'])->withInput();
        }

        // Custom validacija: password je obavezan samo za nove email adrese
        foreach ($validated['members'] as $index => $memberData) {
            if (empty($memberData['email'])) {
                continue;
            }

            $normalizedEmail = strtolower($memberData['email']);
            $userExists = User::where('email', $normalizedEmail)->exists();
            if (! $userExists && empty($memberData['password'])) {
                return back()->withErrors([
                    "members.{$index}.password" => 'Password člana je obavezan za novi e-mail.',
                ])->withInput();
            }
        }

        if ($isThreeSeatForm) {
            $usedSeats = [];
            foreach ($validated['members'] as $index => $memberData) {
                if (empty($memberData['email'])) {
                    continue;
                }
                $seat = (int) ($memberData['canonical_seat_no'] ?? 0);
                if (! $profileConfig->allowsSeat($seat)) {
                    return back()->withErrors([
                        "members.{$index}.canonical_seat_no" => $invalidSeatMessage,
                    ])->withInput();
                }
                if (isset($usedSeats[$seat])) {
                    return back()->withErrors([
                        "members.{$index}.canonical_seat_no" => CommissionProfileConfig::DUPLICATE_SEAT_MESSAGE,
                    ])->withInput();
                }
                $usedSeats[$seat] = true;
            }

            $presidentCount = 0;
            foreach ($validated['members'] as $memberData) {
                if (empty($memberData['email'])) {
                    continue;
                }
                if (($memberData['position'] ?? '') === 'predsjednik') {
                    $presidentCount++;
                }
            }
            if ($presidentCount !== 1) {
                return back()->withErrors([
                    'members' => $presidentCountMessage,
                ])->withInput();
            }
        }

        if (! empty($validated['competition_ids']) && is_array($validated['competition_ids'])) {
            $targets = Competition::whereIn('id', $validated['competition_ids'])->get();
            foreach ($targets as $assignedCompetition) {
                if ($assignedCompetition->commission_id === null) {
                    continue;
                }

                return back()->withErrors([
                    'competition_ids' => CommissionProfileConfig::COMPETITION_ALREADY_ASSIGNED_MESSAGE,
                ])->withInput();
            }
        }

        $komisijaRole = Role::where('name', 'komisija')->first();
        if (! $komisijaRole) {
            return back()->withErrors(['error' => 'Rola "komisija" ne postoji u sistemu.'])->withInput();
        }

        $appointmentMailCopy = CommissionAppointmentMailCopy::fromStoredCommissionProfile($requestedProfile['type']);

        [$commission, $createdMembers, $createdMemberModels, $usersNeedingVerification] = DB::transaction(function () use (
            $validated,
            $endDate,
            $isThreeSeatForm,
            $requestedProfile,
            $komisijaRole,
            $pmMemberTypes
        ) {
            $createdMembers = 0;
            $createdMemberModels = [];
            $usersNeedingVerification = [];

            $commissionAttributes = [
                'name' => $validated['name'],
                'year' => $validated['year'],
                'start_date' => $validated['start_date'],
                'end_date' => $endDate ?? $validated['end_date'],
                'status' => 'active',
                'profile_type' => $requestedProfile['type'],
            ];
            if ($requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL) {
                $commissionAttributes = array_merge(
                    $commissionAttributes,
                    $this->canonicalMandateFromStartDate($validated['start_date'])
                );
            }
            $commission = Commission::create($commissionAttributes);

            foreach ($validated['members'] as $index => $memberData) {
                if (empty($memberData['name']) || empty($memberData['email'])) {
                    continue;
                }

                $normalizedEmail = strtolower($memberData['email']);
                $user = User::where('email', $normalizedEmail)->first();

                if (! $user) {
                    $user = User::create([
                        'name' => $memberData['name'],
                        'email' => $normalizedEmail,
                        'password' => Hash::make($memberData['password']),
                        'role_id' => $komisijaRole->id,
                        'activation_status' => 'active',
                    ]);
                    $usersNeedingVerification[] = $user;
                }

                $member = CommissionMember::create([
                    'commission_id' => $commission->id,
                    'user_id' => $user->id,
                    'name' => $memberData['name'],
                    'position' => $memberData['position'],
                    'member_type' => $requestedProfile['type'] === CommissionProfileConfig::PROFILE_OMLADINSKO
                        ? ($pmMemberTypes[$index] ?? null)
                        : ($isThreeSeatForm ? null : ($memberData['member_type'] ?? null)),
                    'organization' => $memberData['organization'] ?? null,
                    'canonical_seat_no' => $isThreeSeatForm ? (int) $memberData['canonical_seat_no'] : null,
                    'canonical_seat' => $requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL
                        ? ($memberData['canonical_seat'] ?? null)
                        : null,
                    'external_category' => $requestedProfile['type'] === CommissionProfileConfig::PROFILE_CANONICAL
                        ? (($memberData['external_category'] ?? null) ?: null)
                        : null,
                    'status' => 'active',
                ]);

                $createdMemberModels[] = $member;
                $createdMembers++;
            }

            \App\Support\CommissionCanonicalSeat::persistForCommission($commission->fresh('members'));

            if (! empty($validated['competition_ids']) && is_array($validated['competition_ids'])) {
                Competition::whereIn('id', $validated['competition_ids'])
                    ->update(['commission_id' => $commission->id]);
            }

            return [$commission, $createdMembers, $createdMemberModels, $usersNeedingVerification];
        });

        foreach ($usersNeedingVerification as $user) {
            $this->sendEmailVerificationToCommissionMember($user);
        }

        foreach ($createdMemberModels as $member) {
            $user = $member->user ?? User::find($member->user_id);
            if (! $user || ! $user->email) {
                continue;
            }
            try {
                Mail::to($user->email)->send(new CommissionMemberAdded($member, $appointmentMailCopy));
            } catch (\Throwable $e) {
                // Ne prekidaj tok zbog mail greške
            }
        }

        if (! empty($validated['competition_ids']) && is_array($validated['competition_ids'])) {
            $assignedCompetitions = Competition::whereIn('id', $validated['competition_ids'])->get();
            foreach ($assignedCompetitions as $assignedCompetition) {
                $this->notifyCommissionMembersAboutCompetition($commission, $assignedCompetition);
            }
        }

        $message = "Komisija sa {$createdMembers} članova je uspješno kreirana.";

        if (! empty($validated['competition_ids']) && is_array($validated['competition_ids'])) {
            $count = count($validated['competition_ids']);
            $message .= $count == 1
                ? ' Dodijeljen 1 konkurs ovoj komisiji.'
                : " Dodijeljeno {$count} konkursa ovoj komisiji.";
        }

        return redirect()->route('admin.commissions.show', $commission)
            ->with('success', $message);
    }

    /**
     * Prikaz određene komisije
     */
    public function showCommission(Commission $commission)
    {
        $commission->load(['members.user', 'competitions']);
        $users = User::whereHas('role', function ($query) {
            $query->where('name', 'komisija');
        })->get();

        $existingProfile = CommissionProfileConfig::storedCanonicalFormType($commission);
        $hasStoredProfile = $existingProfile['type'] !== null;
        $isOmladinskoCommission = CommissionProfileConfig::usesThreeSeatSharedForm($existingProfile['type']);
        $isPmYouthCommission = $existingProfile['type'] === CommissionProfileConfig::PROFILE_OMLADINSKO;
        $allowsSharedMembershipMutation = $hasStoredProfile;
        $commissionSeatCount = $hasStoredProfile
            ? CommissionProfileConfig::for($existingProfile['type'])->seatCount
            : 0;
        $compositionSlots = $hasStoredProfile
            ? $this->buildCommissionCompositionSlots($commission)
            : [];
        $mmspHoles = $this->mmspMembershipHoles($commission);
        $mmspOpenHoles = $mmspHoles['holes'];
        $mmspHolesAmbiguous = $mmspHoles['ambiguous'];

        return view('admin.commissions.show', compact(
            'commission',
            'users',
            'compositionSlots',
            'isOmladinskoCommission',
            'isPmYouthCommission',
            'allowsSharedMembershipMutation',
            'commissionSeatCount',
            'hasStoredProfile',
            'mmspOpenHoles',
            'mmspHolesAmbiguous'
        ));
    }

    /**
     * Strukturirani sastav komisije po slotovima 1–5 (+ zamjene).
     */
    protected function buildCommissionCompositionSlots(Commission $commission): array
    {
        $profile = $commission->assignedProfileType();
        if ($profile === CommissionProfileConfig::PROFILE_CANONICAL) {
            $slotLabels = [
                1 => null,
                2 => null,
                3 => null,
            ];
        } elseif ($profile === CommissionProfileConfig::PROFILE_OMLADINSKO) {
            $slotLabels = [
                1 => null,
                2 => null,
                3 => null,
            ];
        } elseif ($profile === CommissionProfileConfig::PROFILE_ZENSKO) {
            $slotLabels = [
                1 => '1. Predsjednik — Predstavnik Opštine Kotor',
                2 => '2. Član — Predstavnik Opštine Kotor (Sekretarijat)',
                3 => '3. Član — Predstavnik Opštine Kotor (Sekretarijat)',
                4 => '4. Član — Predstavnica udruženja preduzetnica / strukovnih udruženja / biznisa / akademske zajednice',
                5 => '5. Član — Predstavnica Ženske političke mreže',
            ];
        } else {
            return [];
        }

        $substitutes = $commission->members->filter(fn ($m) => ! empty($m->is_substitute));
        $slots = [];

        foreach ($slotLabels as $slotNumber => $label) {
            $regularMember = $this->resolveMemberByReplacementSlot($commission, $slotNumber, false);
            $activeSubstitute = $substitutes->first(
                fn ($m) => (int) ($m->replaces_member_number ?? 0) === $slotNumber && $m->status === 'active'
            );
            if ($profile === CommissionProfileConfig::PROFILE_CANONICAL) {
                $regulars = $commission->members->filter(function (CommissionMember $member) use ($slotNumber) {
                    return empty($member->is_substitute) && (int) $member->canonical_seat_no === $slotNumber;
                });
                $regularMember = $activeSubstitute
                    ? ($regulars->first(fn (CommissionMember $member) => (int) $member->replaced_by_member_id === (int) $activeSubstitute->id)
                        ?? $regulars->first(fn (CommissionMember $member) => $member->status !== 'active'))
                    : $regulars->first(fn (CommissionMember $member) => $member->status === 'active');
            }

            $functionMember = $activeSubstitute ?? $regularMember;
            if ($profile === CommissionProfileConfig::PROFILE_OMLADINSKO) {
                $label = $this->pmCommissionFunctionLabel($functionMember);
            } elseif ($profile === CommissionProfileConfig::PROFILE_CANONICAL) {
                $label = CommissionProfileConfig::mmspFunctionLabel($functionMember);
            }

            $slots[] = [
                'number' => $slotNumber,
                'label' => $label,
                'detail' => match ($profile) {
                    CommissionProfileConfig::PROFILE_OMLADINSKO => $this->pmCommissionFunctionDetail($functionMember),
                    CommissionProfileConfig::PROFILE_CANONICAL => CommissionProfileConfig::mmspFunctionDetail($functionMember),
                    default => null,
                },
                'regular_member' => $regularMember,
                'active_substitute' => $activeSubstitute,
            ];
        }

        if ($profile === CommissionProfileConfig::PROFILE_CANONICAL) {
            $roleOrder = [
                CanonicalCommissionGovernance::ROLE_PREDSJEDNIK => 0,
                CanonicalCommissionGovernance::ROLE_SEKRETAR => 1,
                CanonicalCommissionGovernance::ROLE_SPOLJASNJI => 2,
            ];
            usort($slots, function (array $left, array $right) use ($roleOrder) {
                $leftMember = $left['active_substitute'] ?? $left['regular_member'];
                $rightMember = $right['active_substitute'] ?? $right['regular_member'];
                $leftSeat = $leftMember instanceof CommissionMember ? (string) $leftMember->canonical_seat : '';
                $rightSeat = $rightMember instanceof CommissionMember ? (string) $rightMember->canonical_seat : '';
                $leftRank = $roleOrder[$leftSeat] ?? 9;
                $rightRank = $roleOrder[$rightSeat] ?? 9;

                return $leftRank <=> $rightRank ?: $left['number'] <=> $right['number'];
            });
        }

        return $slots;
    }

    /**
     * PM funkcija slijedi sačuvani position i member_type, ne redni broj mjesta.
     */
    protected function pmCommissionFunctionLabel(?CommissionMember $member): string
    {
        return CommissionProfileConfig::pmFunctionLabel($member?->position, $member?->member_type);
    }

    protected function pmCommissionFunctionDetail(?CommissionMember $member): ?string
    {
        return CommissionProfileConfig::pmFunctionDetail(
            $member?->position,
            $member?->member_type,
            $member?->organization
        );
    }

    /**
     * @return array{position: string, member_type: string}|null
     */
    protected function mapPmFunction(mixed $function): ?array
    {
        return match ($function) {
            'predsjednik' => ['position' => 'predsjednik', 'member_type' => 'opstina'],
            'sekretar' => ['position' => 'clan', 'member_type' => 'opstina'],
            'clan' => ['position' => 'clan', 'member_type' => 'udruzenje'],
            default => null,
        };
    }

    /**
     * Novo PM formiranje traži izričit pm_function za sva tri člana.
     * member_type nastaje samo iz te funkcije. Klijentski pm_member_type se odbacuje.
     *
     * @param  array<int|string, mixed>  $members
     * @return array{members: array<int|string, mixed>, types: array<int|string, string>, error: array<string, string>|null}
     */
    protected function applyPmOrganizationalFunctions(array $members): array
    {
        $mappedMembers = $members;
        $present = [];
        $filledIndexes = [];
        foreach ($members as $index => $member) {
            if (! is_array($member) || empty($member['email'])) {
                continue;
            }
            $filledIndexes[] = $index;
            unset($mappedMembers[$index]['pm_member_type']);
            $function = $member['pm_function'] ?? null;
            if (! is_string($function) || $function === '') {
                continue;
            }
            $present[$index] = $function;
        }

        if (count($filledIndexes) !== 3 || count($present) !== 3) {
            return [
                'members' => $members,
                'types' => [],
                'error' => ['members' => CommissionProfileConfig::PM_FUNCTION_INCOMPLETE_MESSAGE],
            ];
        }

        $counts = ['predsjednik' => 0, 'sekretar' => 0, 'clan' => 0];
        $types = [];
        foreach ($present as $index => $function) {
            $mapped = $this->mapPmFunction($function);
            if ($mapped === null || ! array_key_exists($function, $counts)) {
                return [
                    'members' => $members,
                    'types' => [],
                    'error' => ['members.'.$index.'.pm_function' => CommissionProfileConfig::PM_FUNCTION_INVALID_MESSAGE],
                ];
            }
            $counts[$function]++;
            $mappedMembers[$index]['position'] = $mapped['position'];
            $types[$index] = $mapped['member_type'];
        }

        if ($counts['predsjednik'] !== 1 || $counts['sekretar'] !== 1 || $counts['clan'] !== 1) {
            return [
                'members' => $members,
                'types' => [],
                'error' => ['members' => CommissionProfileConfig::PM_FUNCTION_INCOMPLETE_MESSAGE],
            ];
        }

        return ['members' => $mappedMembers, 'types' => $types, 'error' => null];
    }

    /**
     * MMSP formiranje traži izričit mmsp_function. Uloga ide u canonical_seat.
     * position predsjednik ostaje jedini izvor predsjedničkih ovlašćenja; sekretar i član ostaju clan.
     * member_type se ne upisuje. Postojeći red sa praznim canonical_seat se ovdje ne dira.
     *
     * @param  array<int|string, mixed>  $members
     * @return array{members: array<int|string, mixed>, error: array<string, string>|null}
     */
    protected function applyMmspArticle7Functions(array $members): array
    {
        $filledIndexes = [];
        foreach ($members as $index => $member) {
            if (! is_array($member) || empty($member['email'])) {
                continue;
            }
            $filledIndexes[] = (int) $index;
        }
        sort($filledIndexes);
        if ($filledIndexes !== [0, 1, 2]) {
            return [
                'members' => $members,
                'error' => ['members' => CommissionProfileConfig::MMSP_FUNCTION_INCOMPLETE_MESSAGE],
            ];
        }

        $assignments = [
            0 => [CanonicalCommissionGovernance::ROLE_PREDSJEDNIK, 'predsjednik', 1, CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
            1 => [CanonicalCommissionGovernance::ROLE_SEKRETAR, 'clan', 2, CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
            2 => [CanonicalCommissionGovernance::ROLE_SPOLJASNJI, 'clan', 3, CommissionProfileConfig::MMSP_ASSOCIATION_AFFILIATION],
        ];
        $mappedMembers = $members;

        foreach ($assignments as $index => [$role, $position, $seatNo, $organization]) {
            $category = $mappedMembers[$index]['external_category'] ?? null;
            if (is_string($category)) {
                $category = trim($category);
                $category = $category === '' ? null : $category;
            } elseif ($category !== null) {
                return [
                    'members' => $members,
                    'error' => ['members.'.$index.'.external_category' => CanonicalCommissionGovernance::EXTERNAL_CATEGORY_MESSAGE],
                ];
            }

            if ($role !== CanonicalCommissionGovernance::ROLE_SPOLJASNJI && $category !== null) {
                return [
                    'members' => $members,
                    'error' => ['members.'.$index.'.external_category' => CanonicalCommissionGovernance::MUNICIPAL_CATEGORY_MESSAGE],
                ];
            }
            if ($role === CanonicalCommissionGovernance::ROLE_SPOLJASNJI
                && $category !== null
                && ! in_array($category, CanonicalCommissionGovernance::EXTERNAL_CATEGORIES, true)) {
                return [
                    'members' => $members,
                    'error' => ['members.'.$index.'.external_category' => CanonicalCommissionGovernance::EXTERNAL_CATEGORY_MESSAGE],
                ];
            }

            $mappedMembers[$index]['mmsp_function'] = $role;
            $mappedMembers[$index]['position'] = $position;
            $mappedMembers[$index]['canonical_seat'] = $role;
            $mappedMembers[$index]['canonical_seat_no'] = $seatNo;
            $submittedOrganization = trim((string) ($members[$index]['organization'] ?? ''));
            $mappedMembers[$index]['organization'] = $role === CanonicalCommissionGovernance::ROLE_SPOLJASNJI && $submittedOrganization !== ''
                ? $submittedOrganization
                : $organization;
            $mappedMembers[$index]['external_category'] = null;
        }

        return ['members' => $mappedMembers, 'error' => null];
    }

    /**
     * Forma za izmjenu komisije
     */
    public function editCommission(Commission $commission)
    {
        $commission->load(['members', 'competitions']);
        $existingProfile = CommissionProfileConfig::storedCanonicalFormType($commission);
        $isOmladinskoCommission = CommissionProfileConfig::usesThreeSeatSharedForm($existingProfile['type']);
        $isPmYouthCommission = $existingProfile['type'] === CommissionProfileConfig::PROFILE_OMLADINSKO;
        $hasStoredProfile = $existingProfile['type'] !== null;
        $allowsSharedMembershipMutation = $hasStoredProfile;
        $supportedTypes = in_array($existingProfile['type'], CommissionProfileConfig::SUPPORTED_STORED_PROFILES, true)
            ? [$existingProfile['type']]
            : [];

        $competitions = $supportedTypes === []
            ? collect()
            : Competition::query()
                ->whereIn('type', $supportedTypes)
                ->where(function ($query) use ($commission) {
                    $query->whereIn('status', ['draft', 'published'])
                        ->orWhere('commission_id', $commission->id);
                })
                ->with('commission')
                ->orderBy('year', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

        return view('admin.commissions.edit', compact(
            'commission',
            'competitions',
            'isOmladinskoCommission',
            'isPmYouthCommission',
            'allowsSharedMembershipMutation',
            'hasStoredProfile'
        ));
    }

    /**
     * Ažuriranje komisije
     */
    public function updateCommission(Request $request, Commission $commission)
    {
        // Automatski izračunaj datum završetka (1 godina od početka)
        $startDate = $request->input('start_date');
        $endDate = null;
        if ($startDate) {
            $start = \Carbon\Carbon::parse($startDate);
            $endDate = $start->copy()->addYears(1)->format('Y-m-d');
            $request->merge(['end_date' => $endDate]);
        }

        $existingProfile = CommissionProfileConfig::storedCanonicalFormType($commission);
        if ($existingProfile['error']) {
            return back()->withErrors(['competition_type' => $existingProfile['error']])->withInput();
        }

        $forgedType = $request->input('competition_type');
        if ($forgedType !== null && $forgedType !== '') {
            if ((string) $forgedType !== $existingProfile['type']) {
                return back()->withErrors([
                    'competition_type' => CommissionProfileConfig::PROFILE_CHANGE_REJECTED_MESSAGE,
                ])->withInput();
            }
        }
        $request->request->remove('competition_type');

        $requestedCompetitionIds = collect($request->input('competition_ids', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $assignmentError = CommissionProfileConfig::selectedCompetitionsMatchProfile(
            $requestedCompetitionIds,
            $existingProfile['type']
        );
        if ($assignmentError) {
            return back()->withErrors(['competition_ids' => $assignmentError])->withInput();
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'year' => 'required|integer|min:2020|max:2100',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'status' => 'required|in:active,inactive',
            'competition_ids' => 'nullable|array',
            'competition_ids.*' => 'exists:competitions,id',
        ], [
            'competition_ids.*.exists' => CommissionProfileConfig::UNKNOWN_COMPETITION_ASSIGNMENT_MESSAGE,
        ]);

        $validated['end_date'] = $endDate ?? $validated['end_date'];
        $mandateUpdate = $commission->isCanonicalProfile()
            ? $this->canonicalMandateUpdate($commission, $validated['start_date'])
            : [];

        $newIds = collect($validated['competition_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all();
        $currentlyAssigned = Competition::where('commission_id', $commission->id)->get();

        foreach ($currentlyAssigned as $assignedCompetition) {
            if (in_array((int) $assignedCompetition->id, $newIds, true)) {
                continue;
            }
            $assignmentError = $assignedCompetition->commissionAssignmentChangeError(null);
            if ($assignmentError) {
                return back()->withErrors(['competition_ids' => $assignmentError])->withInput();
            }
        }

        $targets = Competition::whereIn('id', $newIds)->get();
        foreach ($targets as $assignedCompetition) {
            $assignmentError = $assignedCompetition->commissionAssignmentChangeError((int) $commission->id);
            if ($assignmentError) {
                return back()->withErrors(['competition_ids' => $assignmentError])->withInput();
            }
        }

        DB::transaction(function () use ($commission, $validated, $newIds, $mandateUpdate) {
            $commission->update(array_merge([
                'name' => $validated['name'],
                'year' => $validated['year'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $validated['status'],
            ], $mandateUpdate));

            Competition::where('commission_id', $commission->id)
                ->update(['commission_id' => null]);

            Competition::whereIn('id', $newIds)
                ->update(['commission_id' => $commission->id]);
        });

        $assignedCompetitions = Competition::whereIn('id', $newIds)->get();
        foreach ($assignedCompetitions as $assignedCompetition) {
            $this->notifyCommissionMembersAboutCompetition($commission->fresh('activeMembers.user'), $assignedCompetition);
        }

        return redirect()->route('admin.commissions.show', $commission)
            ->with('success', 'Komisija je uspješno ažurirana.');
    }

    /**
     * MMSP mandate follows the shared form: the administrator enters the start date,
     * and the end is the policy anniversary. Youth and women's commissions are unchanged.
     *
     * @return array{mandate_starts_at: \Carbon\CarbonImmutable, mandate_ends_at: ?\Carbon\CarbonImmutable}
     */
    protected function canonicalMandateFromStartDate(string $startDate): array
    {
        $policy = app(CanonicalCommissionGovernance::class)->policy();
        $start = \Carbon\CarbonImmutable::parse($startDate, $policy->publicationTimezone())->startOfDay();

        return [
            'mandate_starts_at' => $start,
            'mandate_ends_at' => $policy->commissionMandateEndsAt($start),
        ];
    }

    /**
     * @return array{mandate_starts_at?: \Carbon\CarbonImmutable, mandate_ends_at?: ?\Carbon\CarbonImmutable}
     */
    protected function canonicalMandateUpdate(Commission $commission, string $startDate): array
    {
        $policy = app(CanonicalCommissionGovernance::class)->policy();
        $incoming = \Carbon\CarbonImmutable::parse($startDate, $policy->publicationTimezone())->startOfDay();
        $stored = $commission->mandate_starts_at
            ? \Carbon\CarbonImmutable::parse($commission->mandate_starts_at)->timezone($policy->publicationTimezone())->startOfDay()
            : null;
        if ($stored !== null && $stored->equalTo($incoming) && $commission->mandate_ends_at !== null) {
            return [];
        }

        return $this->canonicalMandateFromStartDate($startDate);
    }

    /**
     * Brisanje komisije
     */
    public function destroyCommission(Commission $commission)
    {
        if ($commission->isCanonicalProfile()) {
            $block = MmspCommissionMembershipGuard::commissionDeleteBlockReason($commission);
            if ($block !== null) {
                return back()->withErrors(['error' => $block]);
            }
        }

        // Brisanje komisije će automatski obrisati sve članove komisije zbog cascade delete
        // Takođe, treba proveriti da li postoje ocjene povezane sa ovom komisijom
        $commissionName = $commission->name;

        $commission->delete();

        return redirect()->route('admin.commissions.index')
            ->with('success', "Komisija '{$commissionName}' je uspješno obrisana.");
    }

    /**
     * Dodavanje člana komisije
     */
    public function addCommissionMember(Request $request, Commission $commission)
    {
        if ($commission->isCanonicalProfile()) {
            if ($request->input('member_type') === 'zamjenski') {
                return $this->addCanonicalSubstitute($request, $commission);
            }

            return $this->addCanonicalCommissionMember($request, $commission);
        }

        $isSubstituteRequest = $request->input('member_type') === 'zamjenski';
        $mandateInactiveMessage = $isSubstituteRequest
            ? 'Mandat komisije nije aktivan. Nije moguće dodavanje zamjenskog člana.'
            : 'Mandat komisije nije aktivan. Nije moguće dodavanje člana.';

        // Dozvoliti dodavanje članova samo dok mandat traje (aktivna komisija + datum u periodu)
        if ($commission->status !== 'active' || now()->lt($commission->start_date) || now()->gt($commission->end_date)) {
            return back()->withErrors(['error' => $mandateInactiveMessage])->withInput();
        }

        $commission->loadMissing(['members', 'competitions']);
        $existingProfile = CommissionProfileConfig::storedCanonicalFormType($commission);
        if ($existingProfile['error']) {
            return back()->withErrors(['error' => $existingProfile['error']])->withInput();
        }
        $isOmladinskoCommission = $existingProfile['type'] === CommissionProfileConfig::PROFILE_OMLADINSKO;
        $allowedSubstituteSlots = $isOmladinskoCommission ? '1,2,3' : '1,2,3,4,5';
        $maxRegulars = $isOmladinskoCommission ? 3 : 5;
        $mappedPmFunction = null;
        if ($isOmladinskoCommission && ! $isSubstituteRequest) {
            $mappedPmFunction = $this->mapPmFunction($request->input('pm_function'));
            if ($mappedPmFunction === null) {
                return back()->withErrors([
                    'pm_function' => CommissionProfileConfig::PM_FUNCTION_INVALID_MESSAGE,
                ])->withInput();
            }
            $request->merge(['position' => $mappedPmFunction['position']]);
        }

        $rules = [
            'user_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'email' => 'nullable|required_without:user_id|email|max:255',
            'password' => 'nullable|string|min:8',
            'position' => 'required|string|max:255',
            'organization' => 'nullable|string|max:255',
            'replaces_member_number' => 'nullable|required_if:member_type,zamjenski|integer|in:'.$allowedSubstituteSlots,
        ];
        if ($isOmladinskoCommission) {
            $rules['member_type'] = 'nullable|in:zamjenski';
            $rules['canonical_seat_no'] = 'nullable|required_unless:member_type,zamjenski|integer|in:1,2,3';
        } else {
            $rules['member_type'] = 'required|in:opstina,udruzenje,zene_mreza,zamjenski';
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Ime i prezime je obavezno.',
            'email.required_without' => 'E-mail je obavezan ako član ne postoji u sistemu.',
            'email.email' => 'E-mail mora biti validan.',
            'password.min' => 'Password mora imati minimum 8 karaktera.',
            'position.required' => 'Pozicija je obavezna.',
            'member_type.required' => 'Tip člana je obavezan.',
            'replaces_member_number.required_if' => 'Za zamjenskog člana morate navesti koga mijenja.',
            'replaces_member_number.in' => $isOmladinskoCommission
                ? CommissionProfileConfig::INVALID_YOUTH_SEAT_MESSAGE
                : 'Zamjenski član može mijenjati predsjednika ili člana 2, 3, 4, 5.',
            'canonical_seat_no.in' => CommissionProfileConfig::INVALID_YOUTH_SEAT_MESSAGE,
            'canonical_seat_no.required_unless' => 'Kanonsko mjesto člana je obavezno.',
        ]);

        $hasSubstituteMember = $commission->hasActiveSubstitute();
        $regularMembersCount = $commission->members->reject(fn ($m) => ! empty($m->is_substitute))->count();

        if (($validated['member_type'] ?? null) === 'zamjenski') {
            if ($hasSubstituteMember) {
                return back()->withErrors(['error' => 'Komisija može imati samo jednog aktivnog zamjenskog člana.'])->withInput();
            }
        } else {
            if ($regularMembersCount >= $maxRegulars) {
                return back()->withErrors([
                    'error' => $isOmladinskoCommission
                        ? 'Komisija mladih može imati najviše 3 redovna člana.'
                        : 'Komisija može imati najviše 5 redovnih članova.',
                ])->withInput();
            }
        }

        $isSubstitute = ($validated['member_type'] ?? null) === 'zamjenski';
        $replacedMember = null;
        $canonicalSeat = null;
        if ($isSubstitute) {
            $replacesNumber = (int) ($validated['replaces_member_number'] ?? 0);
            if ($isOmladinskoCommission && ! in_array($replacesNumber, [1, 2, 3], true)) {
                return back()->withErrors([
                    'replaces_member_number' => CommissionProfileConfig::INVALID_YOUTH_SEAT_MESSAGE,
                ])->withInput();
            }

            $replacedMember = $this->resolveMemberByReplacementSlot($commission, $replacesNumber, true);
            if (! $replacedMember) {
                return back()->withErrors([
                    'replaces_member_number' => 'Izabrani član/predsjednik trenutno nije aktivan ili ne postoji.',
                ])->withInput();
            }

            $validated['position'] = $replacedMember->position;
            $canonicalSeat = $replacesNumber;
            if ($isOmladinskoCommission) {
                $validated['member_type'] = $replacedMember->member_type;
            } else {
                $replacementRoleMap = [
                    1 => 'opstina',
                    2 => 'opstina',
                    3 => 'opstina',
                    4 => 'udruzenje',
                    5 => 'zene_mreza',
                ];
                $validated['member_type'] = $replacementRoleMap[$replacesNumber];
                if ($validated['member_type'] === 'udruzenje' && empty($validated['organization'])) {
                    return back()->withErrors(['organization' => 'Organizacija je obavezna kada zamjenski član mijenja člana iz udruženja.'])->withInput();
                }
            }
        } elseif ($isOmladinskoCommission) {
            $canonicalSeat = (int) ($validated['canonical_seat_no'] ?? 0);
            if (! in_array($canonicalSeat, [1, 2, 3], true)) {
                return back()->withErrors([
                    'canonical_seat_no' => CommissionProfileConfig::INVALID_YOUTH_SEAT_MESSAGE,
                ])->withInput();
            }
            $seatTaken = $commission->members
                ->where('status', 'active')
                ->contains(fn ($m) => (int) $m->canonicalSeatNumber() === $canonicalSeat);
            if ($seatTaken) {
                return back()->withErrors([
                    'canonical_seat_no' => CommissionProfileConfig::DUPLICATE_SEAT_MESSAGE,
                ])->withInput();
            }
            $duplicateFunction = $commission->members->contains(function ($member) use ($mappedPmFunction) {
                if (! empty($member->is_substitute) || $member->status !== 'active') {
                    return false;
                }
                if ($mappedPmFunction['position'] === 'predsjednik') {
                    return $member->position === 'predsjednik';
                }

                return $member->position === 'clan' && $member->member_type === $mappedPmFunction['member_type'];
            });
            if ($duplicateFunction) {
                return back()->withErrors([
                    'pm_function' => CommissionProfileConfig::PM_DUPLICATE_FUNCTION_MESSAGE,
                ])->withInput();
            }
            $validated['member_type'] = $mappedPmFunction['member_type'];
        }

        // Ako je izabran postojeći korisnik, koristi njegov ID
        $userId = $validated['user_id'] ?? null;
        $normalizedEmail = isset($validated['email']) && $validated['email'] !== '' ? strtolower($validated['email']) : null;

        // Ako nije izabran postojeći korisnik, provjeri da li korisnik već postoji po e-mailu
        if (! $userId) {
            if ($normalizedEmail) {
                $existingUser = User::where('email', $normalizedEmail)->first();
                if ($existingUser) {
                    $userId = $existingUser->id;
                }
            }
        }

        $duplicateMemberError = $this->validateCommissionMemberUserUniqueness(
            $commission,
            $userId,
            $normalizedEmail,
            $isSubstitute ? $replacedMember : null
        );
        if ($duplicateMemberError) {
            return back()->withErrors($duplicateMemberError)->withInput();
        }

        // Ako korisnik i dalje ne postoji, kreiraj novog (ali tada mora postojati password)
        if (! $userId) {
            // Pronađi rolu za komisiju
            $komisijaRole = Role::where('name', 'komisija')->first();
            if (! $komisijaRole) {
                return back()->withErrors(['error' => 'Rola "komisija" ne postoji u sistemu.'])->withInput();
            }

            if (empty($validated['password'])) {
                return back()->withErrors([
                    'password' => 'Password je obavezan kada korisnik ne postoji u sistemu.',
                ])->withInput();
            }

            // Kreiraj User nalog za člana komisije
            $user = User::create([
                'name' => $validated['name'],
                'email' => $normalizedEmail,
                'password' => Hash::make($validated['password']),
                'role_id' => $komisijaRole->id,
                'activation_status' => 'active',
            ]);

            $this->sendEmailVerificationToCommissionMember($user);

            $userId = $user->id;
        }

        $member = DB::transaction(function () use ($commission, $userId, $validated, $isSubstitute, $replacedMember, $canonicalSeat) {
            if ($isSubstitute && $replacedMember) {
                $replacedMember->update(['status' => 'inactive']);
            }

            return CommissionMember::create([
                'commission_id' => $commission->id,
                'user_id' => $userId,
                'name' => $validated['name'],
                'position' => $validated['position'],
                'member_type' => $validated['member_type'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'is_substitute' => $isSubstitute,
                'replaces_member_number' => $isSubstitute ? (int) $validated['replaces_member_number'] : null,
                'canonical_seat_no' => $canonicalSeat,
                'status' => 'active',
            ]);
        });

        \App\Support\CommissionCanonicalSeat::persistForCommission($commission->fresh('members'));

        // Pošalji e-mail o imenovanju u komisiju
        $targetUser = $member->user;
        if ($targetUser && $targetUser->email) {
            $this->sendEmailVerificationToCommissionMember($targetUser);

            try {
                $replacedForMail = null;
                if ($isSubstitute && $replacedMember) {
                    $replacedForMail = $replacedMember;
                }
                $appointmentMailCopy = CommissionAppointmentMailCopy::fromStoredCommissionProfile(
                    $commission->profile_type
                );
                Mail::to($targetUser->email)->send(new CommissionMemberAdded($member, $appointmentMailCopy, $replacedForMail));
            } catch (\Throwable $e) {
                // Ne prekidaj tok zbog mail greške
            }
        }

        $successMessage = $isSubstitute
            ? 'Zamjenski član komisije je uspješno dodat.'
            : 'Član komisije je uspješno dodat.';

        return back()->with('success', $successMessage);
    }

    /**
     * Privremena zamjena po obrascu mladih. Upražnjenost i novi član nastaju u istoj transakciji.
     * Akt o imenovanju i datum imenovanja ostaju prazni.
     */
    protected function addCanonicalSubstitute(Request $request, Commission $commission)
    {
        if ($commission->status !== 'active' || now()->lt($commission->start_date) || now()->gt($commission->end_date)) {
            return back()->withErrors([
                'error' => 'Mandat komisije nije aktivan. Nije moguće dodavanje zamjenskog člana.',
            ])->withInput();
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'nullable|string|min:8',
            'organization' => 'nullable|string|max:255',
            'replaces_member_number' => 'required|integer|in:1,2,3',
        ], [
            'name.required' => 'Ime i prezime je obavezno.',
            'email.required' => 'E-mail je obavezan ako član ne postoji u sistemu.',
            'email.email' => 'E-mail mora biti validan.',
            'password.min' => 'Password mora imati minimum 8 karaktera.',
            'replaces_member_number.required' => 'Za zamjenskog člana morate navesti koga mijenja.',
            'replaces_member_number.in' => CanonicalCommissionGovernance::SEAT_INVALID_MESSAGE,
        ]);

        $commission->loadMissing('members');
        $seatNo = (int) $validated['replaces_member_number'];
        $holders = $commission->members->filter(function (CommissionMember $member) use ($seatNo) {
            return empty($member->is_substitute)
                && $member->status === 'active'
                && (int) $member->canonical_seat_no === $seatNo;
        })->values();
        $replaced = $holders->count() === 1 ? $holders->first() : null;
        if ($replaced === null || ! in_array($replaced->canonical_seat, CanonicalCommissionGovernance::ROLES, true)) {
            return back()->withErrors([
                'replaces_member_number' => CommissionProfileConfig::MMSP_HOLE_AMBIGUOUS_MESSAGE,
            ])->withInput();
        }

        $organization = trim((string) ($validated['organization'] ?? ''));
        if ($organization === '') {
            $organization = $replaced->canonical_seat === CanonicalCommissionGovernance::ROLE_SPOLJASNJI
                ? CommissionProfileConfig::MMSP_ASSOCIATION_AFFILIATION
                : CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION;
        }

        $normalizedEmail = strtolower($validated['email']);
        $existingUser = User::where('email', $normalizedEmail)->first();
        if ($existingUser === null && empty($validated['password'])) {
            return back()->withErrors([
                'password' => 'Password je obavezan kada korisnik ne postoji u sistemu.',
            ])->withInput();
        }

        $actor = $request->user();
        try {
            $member = DB::transaction(function () use ($commission, $existingUser, $validated, $normalizedEmail, $replaced, $organization, $actor) {
                $user = $existingUser;
                if ($user === null) {
                    $komisijaRole = Role::where('name', 'komisija')->first();
                    if (! $komisijaRole) {
                        throw new \RuntimeException('Rola "komisija" ne postoji u sistemu.');
                    }
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => $normalizedEmail,
                        'password' => Hash::make($validated['password']),
                        'role_id' => $komisijaRole->id,
                        'activation_status' => 'active',
                    ]);
                }

                return app(CanonicalCommissionMembershipService::class)->recordAdministrativeSubstitute(
                    $replaced,
                    $user,
                    trim($validated['name']),
                    $organization,
                    $actor,
                );
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['error' => $exception->getMessage()])->withInput();
        }

        $targetUser = $member->user;
        if ($targetUser && $targetUser->email) {
            $this->sendEmailVerificationToCommissionMember($targetUser);
            try {
                Mail::to($targetUser->email)->send(new CommissionMemberAdded(
                    $member,
                    CommissionAppointmentMailCopy::fromStoredCommissionProfile($commission->profile_type),
                    $replaced
                ));
            } catch (\Throwable $e) {
                // Ne prekidaj tok zbog mail greške
            }
        }

        return back()->with('success', 'Zamjenski član komisije je uspješno dodat.');
    }

    /**
     * Popunjava prazno MMSP mjesto. Ne evidentira pravni akt i ne dira članove sa istorijom.
     * Stari obrazac sa member_type ostaje odbijen.
     */
    protected function addCanonicalCommissionMember(Request $request, Commission $commission)
    {
        if ($request->filled('member_type') || $request->filled('position') || $request->filled('mmsp_function') || $request->filled('external_category')) {
            return back()->withErrors([
                'error' => CommissionProfileConfig::CANONICAL_LEGACY_FORM_MESSAGE,
            ])->withInput();
        }

        if ($commission->status !== 'active' || now()->lt($commission->start_date) || now()->gt($commission->end_date)) {
            return back()->withErrors([
                'error' => 'Mandat komisije nije aktivan. Nije moguće dodavanje člana.',
            ])->withInput();
        }

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'email' => 'nullable|required_without:user_id|email|max:255',
            'password' => 'nullable|string|min:8',
            'organization' => 'nullable|string|max:255',
            'canonical_seat_no' => 'nullable|integer|in:1,2,3',
        ], [
            'name.required' => 'Ime i prezime je obavezno.',
            'email.required_without' => 'E-mail je obavezan ako član ne postoji u sistemu.',
            'email.email' => 'E-mail mora biti validan.',
            'password.min' => 'Password mora imati minimum 8 karaktera.',
            'canonical_seat_no.in' => CanonicalCommissionGovernance::SEAT_INVALID_MESSAGE,
        ]);

        $holes = $this->mmspMembershipHoles($commission);
        $open = collect($holes['holes']);
        if ($open->isEmpty()) {
            return back()->withErrors([
                'error' => 'Komisija je popunjena.',
            ])->withInput();
        }
        $requestedSeat = isset($validated['canonical_seat_no']) ? (int) $validated['canonical_seat_no'] : null;
        if ($requestedSeat === null && $open->count() === 1) {
            $requestedSeat = (int) $open->first()['seat_no'];
        }
        $hole = $open->first(fn (array $candidate) => (int) $candidate['seat_no'] === $requestedSeat);
        if ($hole === null) {
            return back()->withErrors([
                'canonical_seat_no' => 'Izaberite upražnjeno mjesto.',
            ])->withInput();
        }
        $seatNo = (int) $hole['seat_no'];
        $function = $hole['role'];
        $submittedOrganization = trim((string) ($validated['organization'] ?? ''));
        $organization = $function === CanonicalCommissionGovernance::ROLE_SPOLJASNJI && $submittedOrganization !== ''
            ? $submittedOrganization
            : $hole['organization'];
        $category = null;

        $userId = $validated['user_id'] ?? null;
        $normalizedEmail = isset($validated['email']) && $validated['email'] !== ''
            ? strtolower($validated['email'])
            : null;
        if (! $userId && $normalizedEmail) {
            $existingUser = User::where('email', $normalizedEmail)->first();
            if ($existingUser) {
                $userId = $existingUser->id;
            }
        }

        $duplicateMemberError = $this->validateCommissionMemberUserUniqueness(
            $commission,
            $userId,
            $normalizedEmail
        );
        if ($duplicateMemberError) {
            return back()->withErrors($duplicateMemberError)->withInput();
        }

        if (! $userId) {
            $komisijaRole = Role::where('name', 'komisija')->first();
            if (! $komisijaRole) {
                return back()->withErrors(['error' => 'Rola "komisija" ne postoji u sistemu.'])->withInput();
            }
            if (empty($validated['password'])) {
                return back()->withErrors([
                    'password' => 'Password je obavezan kada korisnik ne postoji u sistemu.',
                ])->withInput();
            }
            $user = User::create([
                'name' => $validated['name'],
                'email' => $normalizedEmail,
                'password' => Hash::make($validated['password']),
                'role_id' => $komisijaRole->id,
                'activation_status' => 'active',
            ]);
            $this->sendEmailVerificationToCommissionMember($user);
            $userId = $user->id;
        }

        $member = CommissionMember::create([
            'commission_id' => $commission->id,
            'user_id' => $userId,
            'name' => trim($validated['name']),
            'position' => $function === CanonicalCommissionGovernance::ROLE_PREDSJEDNIK ? 'predsjednik' : 'clan',
            'member_type' => null,
            'organization' => $organization,
            'is_substitute' => false,
            'canonical_seat_no' => $seatNo,
            'canonical_seat' => $function,
            'external_category' => $category,
            'status' => 'active',
        ]);

        \App\Support\CommissionCanonicalSeat::persistForCommission($commission->fresh('members'));

        $targetUser = $member->user;
        if ($targetUser && $targetUser->email) {
            $this->sendEmailVerificationToCommissionMember($targetUser);
            try {
                Mail::to($targetUser->email)->send(new CommissionMemberAdded(
                    $member,
                    CommissionAppointmentMailCopy::fromStoredCommissionProfile($commission->profile_type)
                ));
            } catch (\Throwable $e) {
                // Ne prekidaj tok zbog mail greške
            }
        }

        return back()->with('success', 'Član komisije je uspješno dodat.');
    }

    /**
     * Slanje obavještenja članovima komisije da su dodijeljeni na određeni konkurs
     */
    protected function notifyCommissionMembersAboutCompetition(Commission $commission, Competition $competition): void
    {
        $commission->loadMissing(['activeMembers.user']);

        foreach ($commission->activeMembers as $member) {
            if (! $member->user || ! $member->user->email) {
                continue;
            }

            try {
                Mail::to($member->user->email)->send(
                    new CommissionAssignedToCompetition($member, $competition)
                );
            } catch (\Throwable $e) {
                // Ne prekidaj tok zbog problema sa slanjem e-maila
            }
        }
    }

    /**
     * Forma za potpisivanje izjava
     */
    public function signDeclarations(CommissionMember $member)
    {
        if (! $member->commission?->isCanonicalProfile()) {
            LegacyCommissionFlowGuard::abortUnlessCommissionAllowed($member->commission);
        }

        return view('admin.commissions.sign-declarations', compact('member'));
    }

    /**
     * Snimanje potpisanih izjava
     */
    public function storeDeclarations(Request $request, CommissionMember $member)
    {
        if (! $member->commission?->isCanonicalProfile()) {
            LegacyCommissionFlowGuard::abortUnlessCommissionAllowed($member->commission);
        }

        $validated = $request->validate([
            'confidentiality_declaration' => 'required|string',
            'conflict_of_interest_declaration' => 'required|string',
        ], [
            'confidentiality_declaration.required' => 'Izjava o tajnosti je obavezna.',
            'conflict_of_interest_declaration.required' => 'Izjava o sukobu interesa je obavezna.',
        ]);

        $member->update([
            'confidentiality_declaration' => $validated['confidentiality_declaration'],
            'conflict_of_interest_declaration' => $validated['conflict_of_interest_declaration'],
            'declarations_signed_at' => now(),
        ]);

        return redirect()->route('admin.commissions.show', $member->commission)
            ->with('success', 'Izjave su uspješno potpisane.');
    }

    /**
     * Ispravka imena, organizacije i e-maila člana MMSP komisije.
     * Ne mijenja mjesto, ulogu, status, ocjene ni vezu sa drugim nalogom.
     */
    public function updateCanonicalMemberDetails(Request $request, CommissionMember $member)
    {
        $commission = $member->commission;
        if ($commission === null || ! $commission->isCanonicalProfile()) {
            return back()->withErrors([
                'error' => CommissionProfileConfig::CANONICAL_LEGACY_FORM_MESSAGE,
            ])->withInput();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            '_member_id' => ['required', 'integer', 'in:'.$member->id],
        ], [
            'name.required' => 'Ime i prezime člana je obavezno.',
            'email.required' => 'E-mail člana je obavezan.',
            'email.email' => 'E-mail člana mora biti validan.',
        ]);

        $member->load('user');
        $user = $member->user;
        $name = trim($validated['name']);
        $submittedOrganization = trim((string) ($validated['organization'] ?? ''));
        $storedOrganization = trim((string) $member->organization);
        if ($name === '') {
            return back()->withErrors(['name' => 'Ime i prezime člana je obavezno.'])->withInput();
        }
        if ($submittedOrganization === '' && $storedOrganization !== '') {
            return back()->withErrors([
                'organization' => CommissionProfileConfig::MMSP_ORGANIZATION_REQUIRED_MESSAGE,
            ])->withInput();
        }
        $organization = $submittedOrganization !== '' ? $submittedOrganization : $member->organization;

        if ($user === null) {
            $member->update([
                'name' => $name,
                'organization' => $organization,
            ]);

            return back()->withErrors([
                'email' => CommissionProfileConfig::MMSP_EMAIL_NO_ACCOUNT_MESSAGE,
            ])->withInput();
        }

        $normalizedEmail = strtolower(trim($validated['email']));
        $currentEmail = strtolower((string) $user->email);
        $emailChanges = $normalizedEmail !== $currentEmail;
        $sharedAccount = CommissionMember::query()
            ->where('user_id', $user->id)
            ->where('id', '!=', $member->id)
            ->exists();

        if ($emailChanges && User::query()->where('email', $normalizedEmail)->where('id', '!=', $user->id)->exists()) {
            $member->update([
                'name' => $name,
                'organization' => $organization,
            ]);

            return back()->withErrors([
                'email' => CommissionProfileConfig::MMSP_EMAIL_OTHER_ACCOUNT_MESSAGE,
            ])->withInput();
        }

        if ($emailChanges && $sharedAccount) {
            $member->update([
                'name' => $name,
                'organization' => $organization,
            ]);

            return back()->withErrors([
                'email' => CommissionProfileConfig::MMSP_EMAIL_SHARED_ACCOUNT_MESSAGE,
            ])->withInput();
        }

        DB::transaction(function () use ($member, $user, $name, $organization, $emailChanges, $normalizedEmail, $sharedAccount) {
            $member->update([
                'name' => $name,
                'organization' => $organization,
            ]);

            if ($sharedAccount) {
                return;
            }

            $user->name = $name;
            if ($emailChanges) {
                $user->email = $normalizedEmail;
            }
            $user->save();
        });

        return back()->with('success', 'Podaci člana komisije su sačuvani.');
    }

    /**
     * Ažuriranje statusa člana komisije
     */
    public function updateMemberStatus(Request $request, CommissionMember $member)
    {
        if (! empty($member->is_substitute)) {
            return back()->withErrors([
                'error' => 'Status zamjenskog člana nije moguće mijenjati ručno. Uklonite zamjenskog člana da biste završili zamjenu.',
            ]);
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive,resigned,dismissed',
        ]);

        $member->update(['status' => $validated['status']]);
        if ($member->commission?->isCanonicalProfile() && $validated['status'] !== 'active') {
            $member->update([
                'canonical_active_user_id' => null,
                'canonical_active_seat' => null,
                'canonical_active_seat_no' => null,
            ]);
        }

        return back()->with('success', 'Status člana je uspješno ažuriran.');
    }

    /**
     * Brisanje člana komisije
     */
    public function deleteMember(CommissionMember $member)
    {
        $commission = $member->commission;
        if ($commission->isCanonicalProfile()) {
            if (! empty($member->is_substitute)) {
                if ($commission->isEvaluationInProgressOnAnyCompetition()) {
                    return redirect()->route('admin.commissions.show', $commission)
                        ->withErrors([
                            'error' => 'Uklanjanje zamjenskog člana nije dozvoljeno usred ocjenjivanja prijava na konkurs.',
                        ]);
                }
                if ($this->canonicalSubstituteReplacesPresident($member) && $this->canonicalSubstituteDecisionInProgress($commission)) {
                    return redirect()->route('admin.commissions.show', $commission)
                        ->withErrors([
                            'error' => 'Uklanjanje zamjenskog predsjednika nije dozvoljeno usred donošenja odluka na konkursu.',
                        ]);
                }
                try {
                    app(CanonicalCommissionMembershipService::class)->removeAdministrativeSubstitute($member);
                } catch (\RuntimeException $exception) {
                    return redirect()->route('admin.commissions.show', $commission)
                        ->withErrors(['error' => $exception->getMessage()]);
                }

                return redirect()->route('admin.commissions.show', $commission)
                    ->with('success', 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.');
            }

            $seat = (int) ($member->canonical_seat_no ?: $member->replaces_member_number);
            if ($seat > 0 && $commission->hasActiveSubstituteForSlot($seat)) {
                return redirect()->route('admin.commissions.show', $commission)
                    ->withErrors([
                        'error' => 'Prvo uklonite zamjenskog člana da biste vratili redovnog člana.',
                    ]);
            }

            if (MmspCommissionMembershipGuard::preservesHistoryOnDelete($member)) {
                $member->update([
                    'status' => 'inactive',
                    'canonical_active_user_id' => null,
                    'canonical_active_seat' => null,
                    'canonical_active_seat_no' => null,
                ]);

                return redirect()->route('admin.commissions.show', $commission)
                    ->with('success', 'Član komisije je uspješno obrisan.');
            }

            DB::transaction(function () use ($member) {
                $member->delete();
            });

            return redirect()->route('admin.commissions.show', $commission)
                ->with('success', 'Član komisije je uspješno obrisan.');
        }
        $commission->loadMissing(['members', 'competitions']);

        $isSubstitute = ! empty($member->is_substitute);

        if (! $isSubstitute) {
            $memberSlot = $this->getMemberReplacementSlot($commission, $member);
            if ($memberSlot && $commission->hasActiveSubstituteForSlot($memberSlot)) {
                return redirect()->route('admin.commissions.show', $commission)
                    ->withErrors([
                        'error' => 'Prvo uklonite zamjenskog člana da biste vratili redovnog člana.',
                    ]);
            }
        }

        if ($isSubstitute && $commission->isEvaluationInProgressOnAnyCompetition()) {
            return redirect()->route('admin.commissions.show', $commission)
                ->withErrors([
                    'error' => 'Uklanjanje zamjenskog člana nije dozvoljeno usred ocjenjivanja prijava na konkurs.',
                ]);
        }

        if ($isSubstitute) {
            $replacementSlot = (int) ($member->replaces_member_number ?? 0);
            if ($replacementSlot === 1 && $commission->isDecisionMakingInProgressOnAnyCompetition()) {
                return redirect()->route('admin.commissions.show', $commission)
                    ->withErrors([
                        'error' => 'Uklanjanje zamjenskog predsjednika nije dozvoljeno usred donošenja odluka na konkursu.',
                    ]);
            }
        }

        DB::transaction(function () use ($member, $commission, $isSubstitute) {
            $replacementSlot = (int) ($member->replaces_member_number ?? 0);

            $member->delete();

            // Ako je obrisan zamjenski član, aktiviraj nazad originalnog člana kojeg je mijenjao.
            if ($isSubstitute && $replacementSlot > 0) {
                $replacedMember = $this->resolveMemberByReplacementSlot($commission, $replacementSlot, false);
                if ($replacedMember && $replacedMember->status !== 'active') {
                    $replacedMember->update(['status' => 'active']);
                }
            }
        });

        $successMessage = $isSubstitute
            ? 'Zamjenski član komisije je uspješno uklonjen. Redovni član je vraćen u aktivni status.'
            : 'Član komisije je uspješno obrisan.';

        return redirect()->route('admin.commissions.show', $commission)
            ->with('success', $successMessage);
    }

    /**
     * Predsjednik se prepoznaje po sačuvanoj MMSP funkciji, ne po broju mjesta.
     */
    protected function canonicalSubstituteReplacesPresident(CommissionMember $substitute): bool
    {
        if ($substitute->canonical_seat === CanonicalCommissionGovernance::ROLE_PREDSJEDNIK) {
            return true;
        }

        return CommissionMember::query()
            ->where('replaced_by_member_id', $substitute->id)
            ->where('canonical_seat', CanonicalCommissionGovernance::ROLE_PREDSJEDNIK)
            ->exists();
    }

    /**
     * MMSP odluka traje dok je rang-lista formirana i Poziv nije zatvoren.
     * hasChairmanCompletedDecisions() za kanonski profil ostaje neizmijenjen.
     */
    protected function canonicalSubstituteDecisionInProgress(Commission $commission): bool
    {
        $commission->loadMissing('competitions');

        return $commission->competitions->contains(function (Competition $competition) {
            if (in_array($competition->status, ['closed', 'completed'], true)) {
                return false;
            }

            return $competition->isRankingFormed();
        });
    }

    /**
     * @return array{ambiguous: bool, holes: list<array{seat_no: int, role: string, organization: string}>}
     */
    protected function mmspMembershipHoles(Commission $commission): array
    {
        if (! $commission->isCanonicalProfile()) {
            return ['ambiguous' => false, 'holes' => []];
        }

        $commission->loadMissing('members');
        $occupied = [];
        foreach ($commission->members as $member) {
            if ($member->status !== 'active') {
                continue;
            }
            $seat = (int) $member->canonical_seat_no;
            if ($seat < 1 && ! empty($member->is_substitute)) {
                $seat = (int) $member->replaces_member_number;
            }
            if ($seat >= 1 && $seat <= 3) {
                $occupied[$seat] = true;
            }
        }

        $standard = [
            1 => [CanonicalCommissionGovernance::ROLE_PREDSJEDNIK, CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
            2 => [CanonicalCommissionGovernance::ROLE_SEKRETAR, CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION],
            3 => [CanonicalCommissionGovernance::ROLE_SPOLJASNJI, CommissionProfileConfig::MMSP_ASSOCIATION_AFFILIATION],
        ];
        $activeRoles = [];
        foreach ($commission->members as $member) {
            if ($member->status !== 'active' || ! in_array($member->canonical_seat, CanonicalCommissionGovernance::ROLES, true)) {
                continue;
            }
            $activeRoles[$member->canonical_seat] = true;
        }
        $openSeats = [];
        foreach ($standard as $seat => $assignment) {
            if (! isset($occupied[$seat])) {
                $openSeats[] = $seat;
            }
        }
        $assigned = [];
        foreach ($openSeats as $seat) {
            $previous = $commission->members
                ->filter(function (CommissionMember $member) use ($seat) {
                    return empty($member->is_substitute)
                        && (int) $member->canonical_seat_no === $seat
                        && in_array($member->canonical_seat, CanonicalCommissionGovernance::ROLES, true);
                })
                ->sortByDesc('id')
                ->first();
            if ($previous === null || isset($activeRoles[$previous->canonical_seat])) {
                continue;
            }
            $assigned[$seat] = [
                'role' => $previous->canonical_seat,
                'organization' => $this->mmspOrganizationForRole($previous->canonical_seat, $previous->organization),
            ];
            $activeRoles[$previous->canonical_seat] = true;
        }
        $holes = [];
        foreach ($openSeats as $seat) {
            if (isset($assigned[$seat])) {
                $role = $assigned[$seat]['role'];
                $organization = $assigned[$seat]['organization'];
            } else {
                [$role, $organization] = $standard[$seat];
                if (isset($activeRoles[$role])) {
                    foreach (CanonicalCommissionGovernance::ROLES as $candidate) {
                        if (! isset($activeRoles[$candidate])) {
                            $role = $candidate;
                            $organization = $this->mmspOrganizationForRole($candidate, null);
                            break;
                        }
                    }
                }
                $activeRoles[$role] = true;
            }
            $holes[] = [
                'seat_no' => $seat,
                'role' => $role,
                'organization' => $organization,
            ];
        }

        return ['ambiguous' => false, 'holes' => $holes];
    }

    protected function mmspOrganizationForRole(string $role, ?string $stored): string
    {
        $stored = trim((string) $stored);
        if ($stored !== '') {
            return $stored;
        }

        return $role === CanonicalCommissionGovernance::ROLE_SPOLJASNJI
            ? CommissionProfileConfig::MMSP_ASSOCIATION_AFFILIATION
            : CommissionProfileConfig::MMSP_MUNICIPAL_AFFILIATION;
    }

    /**
     * Pronalazi redovnog člana na logičkom mjestu 1-5.
     * 1 = predsjednik, 2/3 = opština članovi (redosled po ID), 4 = udruženje, 5 = ženska mreža
     */
    protected function resolveMemberByReplacementSlot(Commission $commission, int $slot, bool $onlyActive = true): ?CommissionMember
    {
        $commission->loadMissing('members');

        if (CommissionProfileConfig::usesThreeSeatSharedForm($commission->assignedProfileType())) {
            return $commission->members
                ->filter(function (CommissionMember $member) use ($slot, $onlyActive) {
                    if (! empty($member->is_substitute)) {
                        return false;
                    }
                    if ($onlyActive && $member->status !== 'active') {
                        return false;
                    }

                    return (int) $member->canonicalSeatNumber() === $slot;
                })
                ->sortBy('id')
                ->first();
        }

        $members = $commission->members()
            ->where(function ($q) {
                $q->whereNull('is_substitute')->orWhere('is_substitute', false);
            })
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('id')
            ->get();

        if ($slot === 1) {
            return $members->first(fn ($m) => $m->position === 'predsjednik');
        }

        if ($slot === 2) {
            return $members
                ->filter(fn ($m) => $m->position === 'clan' && $m->member_type === 'opstina')
                ->values()
                ->get(0);
        }

        if ($slot === 3) {
            return $members
                ->filter(fn ($m) => $m->position === 'clan' && $m->member_type === 'opstina')
                ->values()
                ->get(1);
        }

        if ($slot === 4) {
            return $members->first(fn ($m) => $m->position === 'clan' && $m->member_type === 'udruzenje');
        }

        if ($slot === 5) {
            return $members->first(fn ($m) => $m->position === 'clan' && $m->member_type === 'zene_mreza');
        }

        return null;
    }

    /**
     * Pronalazi logički slot (1–5) za redovnog člana komisije.
     */
    protected function getMemberReplacementSlot(Commission $commission, CommissionMember $member): ?int
    {
        if (! empty($member->is_substitute)) {
            return null;
        }

        $maxSlot = $commission->assignedProfileType() === 'omladinsko' ? 3 : 5;
        for ($slot = 1; $slot <= $maxSlot; $slot++) {
            $resolved = $this->resolveMemberByReplacementSlot($commission, $slot, false);
            if ($resolved && $resolved->id === $member->id) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * Pošalji mail za verifikaciju email adrese članu komisije ako još nije verifikovana.
     */
    protected function sendEmailVerificationToCommissionMember(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            // Ne prekidaj tok zbog mail greške
        }
    }

    /**
     * Provjerava da korisnik nije već aktivan član iste komisije niti osoba koju zamjenjuje.
     *
     * @return array<string, string>|null
     */
    protected function validateCommissionMemberUserUniqueness(
        Commission $commission,
        ?int $userId,
        ?string $email,
        ?CommissionMember $replacedMember = null
    ): ?array {
        $message = ['error' => 'Ovaj korisnik je već član komisije.'];

        if ($userId) {
            $isActiveMember = CommissionMember::where('commission_id', $commission->id)
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->exists();

            if ($isActiveMember) {
                return $message;
            }

            if ($replacedMember && (int) $replacedMember->user_id === (int) $userId) {
                return $message;
            }
        }

        if ($email) {
            $existingUser = User::where('email', strtolower($email))->first();
            if ($existingUser) {
                $isActiveMember = CommissionMember::where('commission_id', $commission->id)
                    ->where('user_id', $existingUser->id)
                    ->where('status', 'active')
                    ->exists();

                if ($isActiveMember) {
                    return $message;
                }

                if ($replacedMember && (int) $replacedMember->user_id === (int) $existingUser->id) {
                    return $message;
                }
            }
        }

        return null;
    }

    /**
     * Rang lista prijava za konkurs
     */
    public function rankingList(Competition $competition)
    {
        if ($competition->isOmladinskoProfile()) {
            abort(403, \App\Services\CanonicalIndividualScoringService::YOUTH_ADMIN_RANKING_ROUTE_MESSAGE);
        }

        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            abort(403, \App\Services\CanonicalIndividualScoringService::CANONICAL_ADMIN_RANKING_ROUTE_MESSAGE);
        }

        $competition->load('upNumber');

        $user = auth()->user();
        $isSuperAdmin = $user->role && in_array($user->role->name, ['admin', 'superadmin']);
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';
        $isChairman = $this->isCommissionChairmanForCompetition($competition);
        $isCommissionMember = $this->isCommissionMemberForCompetition($competition);
        $isArchiveReadonlyAccess = $isCompetitionAdmin && in_array($competition->status, ['closed', 'completed']);

        // Administrator konkursa može pristupiti rang listi samo za zaključene konkurse (read-only arhiva)
        if ($isCompetitionAdmin && ! $isArchiveReadonlyAccess) {
            abort(403, 'Administrator konkursa nema pristup rang listi.');
        }

        // Ako nije superadmin ili predsjednik komisije, proveri da li je član komisije
        if (! $isSuperAdmin && ! $isChairman && ! $isArchiveReadonlyAccess) {
            if (! $isCommissionMember) {
                abort(403, 'Nemate pristup ovom konkursu.');
            }
            // Članovi komisije mogu vidjeti rang listu kada je formirana (svi su ocjenili sve prijave),
            // ili kada je konkurs zatvoren, ili kada je rok za prijave istekao
            $canAccessRanking = $competition->isRankingFormed()
                || in_array($competition->status, ['closed', 'completed'])
                || ($competition->status === 'published' && $competition->isApplicationDeadlinePassed());
            if (! $canAccessRanking) {
                abort(403, 'Rang lista je dostupna članovima komisije kada svi članovi ocjene sve prijave, kada je konkurs zatvoren ili kada je rok za prijave istekao.');
            }
        }

        if ($competition->isCommissionProcessingBlocked()) {
            abort(403, Competition::COMMISSION_PROCESSING_BLOCKED_MESSAGE);
        }

        $resultsLock = app(\App\Services\CanonicalIndividualScoringService::class)
            ->commissionPreliminaryResultsLockMessage($competition);
        if ($resultsLock !== null) {
            abort(403, $resultsLock);
        }

        if ($competition->type === 'zensko'
            && ! in_array($competition->status, ['closed', 'completed'], true)) {
            app(\App\Services\CanonicalIndividualScoringService::class)
                ->persistApplicationAggregatesIfCycleComplete($competition);
        }

        // Učitaj sve prijave za ovaj konkurs. ŽP upis, kada je već dospio,
        // izvršen je iznad i ponovljen poziv ga ne mijenja. Zatvoren konkurs
        // ostaje netaknut. Upit ispod samo čita sačuvane vrijednosti.
        $allApplications = Application::where('competition_id', $competition->id)
            ->with(['user', 'businessPlan', 'evaluationScores', 'eliminatoryCheck', 'prigovor'])
            ->get()
            ->map(function ($application) {
                $application->has_evaluations = $application->evaluationScores->count() > 0;
                $application->evaluation_count = $application->evaluationScores->count();

                return $application;
            });

        $visibleApplications = $allApplications
            ->filter(function ($application) {
                if ($application->isEliminatedFromScoring()) {
                    return false;
                }
                if (! $application->has_evaluations) {
                    return false;
                }

                return true;
            });

        $commission = $competition->commission;

        $isArchivedCompetition = in_array($competition->status, ['closed', 'completed']);

        // Prikaz koristi već upisane ranking_position i final_score.
        // Ovaj dio ne računa rezervni redni broj.
        if ($isArchivedCompetition) {
            $applications = $visibleApplications
                ->filter(fn ($app) => $app->meetsMinimumScore())
                ->sort(fn ($a, $b) => \App\Support\EqualScoreDisplayOrder::compareRanked($a, $b))
                ->values();

            $belowLineApplications = $visibleApplications
                ->filter(fn ($app) => ! $app->meetsMinimumScore())
                ->sort(function ($a, $b) {
                    return \App\Support\EqualScoreDisplayOrder::compareByScore(
                        $a,
                        $b,
                        (string) ($a->final_score ?? '0'),
                        (string) ($b->final_score ?? '0'),
                        2,
                    );
                })
                ->values();
        } else {
            // Iznad crte: 30+ bodova, poredak iz ciklusa finalizacije (bez upisa na GET)
            $applications = $visibleApplications
                ->filter(fn ($app) => $app->meetsMinimumScore())
                ->sort(fn ($a, $b) => \App\Support\EqualScoreDisplayOrder::compareRanked($a, $b))
                ->values();

            $belowLineApplications = $visibleApplications
                ->filter(fn ($app) => ! $app->meetsMinimumScore())
                ->sort(function ($a, $b) {
                    return \App\Support\EqualScoreDisplayOrder::compareByScore(
                        $a,
                        $b,
                        (string) ($a->final_score ?? '0'),
                        (string) ($b->final_score ?? '0'),
                        2,
                    );
                })
                ->values();
        }

        // Izračunaj ukupan budžet i preostali budžet
        $totalBudget = $competition->budget ?? 0;
        $usedBudget = $applications->sum('approved_amount');
        $remainingBudget = $totalBudget - $usedBudget;

        // Članovi komisije za potpis (predsjednik prvi, zatim članovi)
        $commissionMembers = $commission ? $commission->members()
            ->where('status', 'active')
            ->orderByRaw("CASE WHEN position = 'predsjednik' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->with('user')
            ->get() : collect();

        $decisionEnteredBy = $commissionMembers->firstWhere('position', 'predsjednik')?->name ?? 'Predsjednik komisije';

        return view('admin.competitions.ranking', compact('competition', 'applications', 'belowLineApplications', 'totalBudget', 'usedBudget', 'remainingBudget', 'isSuperAdmin', 'isCompetitionAdmin', 'isChairman', 'isCommissionMember', 'commissionMembers', 'decisionEnteredBy'));
    }

    /**
     * Odabir dobitnika
     */
    public function selectWinners(Request $request, Competition $competition)
    {
        if ($competition->isOmladinskoProfile()) {
            abort(403, \App\Services\Competitions\YouthAllocationDraftService::WOMEN_SELECT_WINNERS_CLOSED_MESSAGE);
        }

        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            abort(403, \App\Services\CanonicalIndividualScoringService::CANONICAL_OUTCOME_NOT_ACTIVE_MESSAGE);
        }

        $user = auth()->user();
        $isSuperAdmin = $user->role && in_array($user->role->name, ['admin', 'superadmin']);
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';
        $isChairman = $this->isCommissionChairmanForCompetition($competition);

        // Opcija B: nakon finalnog završetka konkursa nema izmjena rang liste/odobrenih iznosa
        if ($competition->status === 'completed') {
            return back()->withErrors([
                'error' => 'Rang lista je zaključena. Nakon završetka konkursa izmjene nijesu dozvoljene.',
            ]);
        }

        // Samo superadmin i predsjednik komisije mogu odabirati dobitnike
        if ($isCompetitionAdmin || (! $isSuperAdmin && ! $isChairman)) {
            abort(403, 'Nemate dozvolu za odabir dobitnika. Samo predsjednik komisije može odabirati dobitnike.');
        }

        if ($competition->isCommissionProcessingBlocked()) {
            abort(403, Competition::COMMISSION_PROCESSING_BLOCKED_MESSAGE);
        }

        $resultsLock = app(\App\Services\CanonicalIndividualScoringService::class)
            ->commissionPreliminaryResultsLockMessage($competition);
        if ($resultsLock !== null) {
            abort(403, $resultsLock);
        }

        // Prikupi odabrane dobitnike iz forme
        $winnersData = [];
        foreach ($request->all() as $key => $value) {
            if (strpos($key, 'winners[') === 0 && strpos($key, '][selected]') !== false) {
                preg_match('/winners\[(\d+)\]/', $key, $matches);
                if (! empty($matches[1]) && $value == '1') {
                    $appId = $matches[1];
                    $approvedAmount = $request->input("winners[{$appId}][approved_amount]");
                    if ($approvedAmount && $approvedAmount > 0) {
                        $winnersData[] = [
                            'application_id' => $appId,
                            'approved_amount' => (float) $approvedAmount,
                        ];
                    }
                }
            }
        }

        if (empty($winnersData)) {
            return back()->withErrors(['error' => 'Morate odabrati najmanje jednog dobitnika sa odobrenim iznosom.'])->withInput();
        }

        $totalBudget = $competition->budget ?? 0;
        $usedBudget = Application::where('competition_id', $competition->id)
            ->where('status', 'approved')
            ->sum('approved_amount');

        foreach ($winnersData as $winner) {
            $application = Application::find($winner['application_id']);

            if (! $application || $application->competition_id !== $competition->id) {
                continue;
            }

            // Proveri da li je iznos validan
            $requestedAmountCap = $application->requested_amount ?? $winner['approved_amount'];
            $approvedAmount = min(
                $winner['approved_amount'],
                $requestedAmountCap,
                $totalBudget - $usedBudget
            );

            if ($approvedAmount > 0) {
                $application->update([
                    'approved_amount' => $approvedAmount,
                    'status' => 'approved',
                ]);

                $usedBudget += $approvedAmount;
            }
        }

        // Oznaci sve ostale kao odbijene
        Application::where('competition_id', $competition->id)
            ->where('status', 'evaluated')
            ->whereNull('approved_amount')
            ->update(['status' => 'rejected']);

        return redirect()->route('admin.competitions.ranking', $competition)
            ->with('success', 'Dobitnici sredstava su uspješno odabrani.');
    }

    /**
     * Generisanje Odluke
     */
    public function generateDecision(Competition $competition)
    {
        if ($competition->isOmladinskoProfile()) {
            abort(403, \App\Services\Competitions\YouthAllocationDraftService::WOMEN_PREDLOG_CLOSED_MESSAGE);
        }

        if ($competition->type === CompetitionProfileResolver::TYPE_CANONICAL) {
            abort(403, \App\Services\CanonicalIndividualScoringService::CANONICAL_OUTCOME_NOT_ACTIVE_MESSAGE);
        }

        $user = auth()->user();
        $isSuperAdmin = $user->role && in_array($user->role->name, ['admin', 'superadmin']);
        $isCompetitionAdmin = $user->role && $user->role->name === 'konkurs_admin';
        $isChairman = $this->isCommissionChairmanForCompetition($competition);
        $isCommissionMember = $this->isCommissionMemberForCompetition($competition);
        $isArchivedCompetition = in_array($competition->status, ['closed', 'completed']);
        $isArchiveViewer = $isArchivedCompetition && ($isCompetitionAdmin || $isCommissionMember);

        // Za aktivne konkurse: samo superadmin i predsjednik komisije.
        // Za arhivirane konkurse: read-only uvid imaju i konkurs_admin i članovi komisije.
        if (! $isSuperAdmin && ! $isChairman && ! $isArchiveViewer) {
            abort(403, 'Nemate dozvolu za generisanje odluke. Samo predsjednik komisije može generisati odluku.');
        }

        if ($this->closedZenskoHasStoredProposal($competition)) {
            return $this->renderStoredZenskoDecision($competition, $isSuperAdmin, $isChairman);
        }

        if ($competition->isCommissionProcessingBlocked()) {
            abort(403, Competition::COMMISSION_PROCESSING_BLOCKED_MESSAGE);
        }

        $resultsLock = app(\App\Services\CanonicalIndividualScoringService::class)
            ->commissionPreliminaryResultsLockMessage($competition);
        if ($resultsLock !== null) {
            abort(403, $resultsLock);
        }

        // Aktivni tok: Predlog tek nakon završenih predsjedničkih odluka (KN-FS-003 §15.1 / §14.11).
        // Arhivirani konkurs: read-only pregled već formiranog Predloga ostaje dostupan archive viewer-ima.
        if (! $isArchiveViewer && ! $competition->hasChairmanCompletedDecisions()) {
            abort(403, 'Predlog odluke nije dostupan dok predsjednik ne donese zaključak za sve relevantne prijave.');
        }

        // §13.6 minimal gate: equal-score allocation must respect započinjanje prednost (ŽP only).
        if (! $isArchiveViewer) {
            $equalScoreBlock = app(\App\Services\Competitions\ZpEqualScoreAllocationGuard::class)
                ->blockReason($competition);
            if ($equalScoreBlock !== null) {
                return redirect()
                    ->route('admin.competitions.ranking', $competition)
                    ->withErrors(['error' => $equalScoreBlock]);
            }

            $identityBlock = $this->decisionIdentityBlockMessage($competition);
            if ($identityBlock !== null) {
                return redirect()
                    ->route('admin.competitions.ranking', $competition)
                    ->withErrors(['error' => $identityBlock]);
            }
        }

        $documentData = app(\App\Services\Competitions\CompetitionDecisionDocumentBuilder::class)
            ->build($competition);

        return view('admin.competitions.decision', array_merge($documentData, [
            'isSuperAdmin' => $isSuperAdmin,
            'isChairman' => $isChairman,
            'legacyDecisionNotice' => $this->legacyZenskoDecisionNotice($competition),
        ]));
    }

    private function closedZenskoHasStoredProposal(Competition $competition): bool
    {
        return $competition->type === 'zensko'
            && in_array($competition->status, ['closed', 'completed'], true)
            && $competition->zensko_decision_proposal_snapshot_id !== null;
    }

    private function legacyZenskoDecisionNotice(Competition $competition): ?string
    {
        if ($competition->type !== 'zensko' || ! in_array($competition->status, ['closed', 'completed'], true)) {
            return null;
        }

        if ($competition->zensko_decision_proposal_snapshot_id !== null) {
            return null;
        }

        return ZenskoDecisionProposalHtmlReader::LEGACY_NOTICE;
    }

    /**
     * Sačuvani HTML dolazi samo iz čitača koji je provjerio snimak i SHA-256.
     * Zahtjev korisnika se ne prihvata kao sadržaj dokumenta.
     */
    private function renderStoredZenskoDecision(Competition $competition, bool $isSuperAdmin, bool $isChairman)
    {
        $storedDecisionHtml = null;
        $storedDecisionError = null;

        try {
            $storedDecisionHtml = app(ZenskoDecisionProposalHtmlReader::class)->read($competition);
        } catch (ZenskoDecisionProposalReadException $exception) {
            $storedDecisionError = $exception->getMessage();
        }

        return view('admin.competitions.decision', [
            'competition' => $competition,
            'isSuperAdmin' => $isSuperAdmin,
            'isChairman' => $isChairman,
            'storedDecisionHtml' => $storedDecisionHtml,
            'storedDecisionError' => $storedDecisionError,
        ]);
    }

    private function decisionIdentityBlockMessage(Competition $competition): ?string
    {
        $winners = $competition->type === 'zensko'
            ? app(\App\Services\Competitions\CompetitionDecisionDocumentBuilder::class)
                ->articleOneApplications($competition)
            : Application::query()
                ->where('competition_id', $competition->id)
                ->whereNotNull('approved_amount')
                ->where('approved_amount', '>', 0)
                ->with(['user.identity.legalEntity'])
                ->orderBy('ranking_position')
                ->orderBy('id')
                ->get()
                ->sort(fn ($left, $right) => \App\Support\EqualScoreDisplayOrder::compareRanked($left, $right))
                ->values();

        $lines = [];
        foreach ($winners as $winner) {
            $reason = $winner->decisionIdentityBlockReason();
            if ($reason === null) {
                continue;
            }

            $label = filled($winner->business_plan_name)
                ? (string) $winner->business_plan_name
                : 'Prijava #'.$winner->id;
            $lines[] = $label.': '.$reason;
        }

        return $lines === [] ? null : implode(' ', $lines);
    }

    private function assertCompetitionAdminRole(): void
    {
        $user = auth()->user();
        $isAdmin = $user && $user->role && in_array($user->role->name, ['admin', 'konkurs_admin', 'superadmin'], true);

        if (! $isAdmin) {
            abort(403, 'Nemate dozvolu za ovu radnju.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function omladinskoAnnualOverviewForShow(Competition $competition): array
    {
        $empty = [
            'omladinskoShowAnnualPanel' => false,
            'omladinskoCanCreateSecondCall' => false,
            'omladinskoSecondCallBlockReason' => null,
            'omladinskoConfirmedAllocation' => null,
            'omladinskoRemainingAfterFirst' => null,
            'omladinskoSecondCall' => null,
        ];

        if (! $competition->isFirstCall()) {
            return $empty;
        }

        $instance = app(CompetitionAnnualInstance::class);
        $second = $instance->findSecondCall((string) $competition->type, (int) $competition->year);
        $reason = $instance->secondCallCreationBlockReason($competition);
        $allocation = null;
        $remaining = null;

        try {
            $allocation = $instance->confirmedAllocation($competition);
            $remaining = $instance->remainingAfterFirst((string) $competition->type, (int) $competition->year);
        } catch (DomainException $e) {
            $reason = $reason ?? $instance->userFacingMessage($e);
        }

        return [
            'omladinskoShowAnnualPanel' => true,
            'omladinskoCanCreateSecondCall' => $reason === null,
            'omladinskoSecondCallBlockReason' => $reason,
            'omladinskoConfirmedAllocation' => $allocation,
            'omladinskoRemainingAfterFirst' => $remaining,
            'omladinskoSecondCall' => $second,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string>
     */
    private function omladinskoLockedFieldErrors(Competition $competition, array $validated): array
    {
        $errors = [];
        $published = $competition->status !== 'draft';
        $lockInherited = $competition->isSecondCall() || $published;

        if (($validated['type'] ?? null) !== $competition->type) {
            $errors['type'] = 'Tip konkursa se ne može mijenjati.';
        }

        if ($lockInherited && (int) ($validated['year'] ?? 0) !== (int) $competition->year) {
            $errors['year'] = 'Godina se ne može mijenjati.';
        }

        if ($published && ! $this->decimalEquals($validated['budget'] ?? null, $competition->budget)) {
            $errors['budget'] = 'Budžet se ne može mijenjati nakon objave.';
        }

        if ($published) {
            $currentNumber = $competition->upNumber?->number;
            if ($currentNumber !== null && (string) ($validated['up_number'] ?? '') !== (string) $currentNumber) {
                $errors['up_number'] = 'Zavodni broj se ne može mijenjati nakon objave.';
            }
        }

        return $errors;
    }

    private function decimalEquals(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null || $left === '' || $right === '') {
            return $left === $right;
        }

        return bccomp(bcadd((string) $left, '0', 2), bcadd((string) $right, '0', 2), 2) === 0;
    }

    private function isCompetitionCallNumberUniqueViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = strtolower($e->getMessage());

        if ($driverCode !== 1062 && $sqlState !== '23000') {
            return false;
        }

        return str_contains($message, 'competitions_type_year_call_number_unique')
            || str_contains($message, 'type_year_call_number')
            || str_contains($message, 'duplicate');
    }
}
