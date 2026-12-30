@php
    $user = auth()->user();
    $isKkAdmin = $user && $user->role && $user->role->name === 'kk_admin';
    $isCompetitionAdmin = $user && $user->role && $user->role->name === 'konkurs_admin';
    $isKomisija = $user && $user->role && $user->role->name === 'komisija';
    $isKkSection = request()->routeIs(
        'cultural-calendar.*',
        'cultural-event-entries.*',
        'cultural-manifestations.*',
        'cultural-editorial-dashboard.*',
        'cultural-editorial-requests.*',
        'cultural-event-change-proposals.*',
        'cultural-locations.*',
        'cultural-categories.*',
        'cultural-tags.*',
        'cultural-organizers.*',
        'cultural-organizer-creation-requests.*',
        'cultural-moderator-requests.*',
        'cultural-moderator-workspace.*',
        'cultural-moderator-dashboard.*',
        'cultural-moderator-events.*',
        'cultural-moderator-manifestations.*',
        'cultural-moderator-proposals.*',
        'cultural-moderator-context.*'
    );

    // Public portal (`cultural-calendar.*`) vs editorial management: public and editorial
    // entrypoints use distinct labels and must not render together in one nav context.
    $isKkPublicPortalContext = request()->routeIs('cultural-calendar.*');
    $isKkEditorialPortalContext = $isKkAdmin && ! $isKkPublicPortalContext;
    $showPublicEventsNav = ! $isKkAdmin || $isKkPublicPortalContext;
    $showEditorialEventsNav = $isKkEditorialPortalContext;
    $showPublicManifestationsNav = ! $isKkAdmin || $isKkPublicPortalContext;
    $showEditorialManifestationsNav = $isKkEditorialPortalContext;

    // Shared KK nav link styles: red text, transparent fill, red tape on active/hover.
    $kkNavBtn = static function (bool $active): string {
        $tape = $active ? '#7a0f17' : 'transparent';

        return 'display:inline-flex;align-items:center;justify-content:flex-start;padding:8px 14px;border-radius:0;'
            .'background:transparent;color:#7a0f17;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;'
            ."border-bottom:3px solid {$tape};";
    };
    // Compact desktop sizing for moderator entrypoints (Kontrolna tabla + Moderiranje) — both <a>, shared style.
    $kkModeratorEntryBtn = static function (bool $active) use ($kkNavBtn): string {
        $tape = $active ? '#7a0f17' : 'transparent';

        return 'display:inline-flex;align-items:center;justify-content:center;padding:6px 10px;border-radius:0;'
            .'background:transparent;color:#7a0f17;font-size:11px;font-weight:600;text-decoration:none;white-space:nowrap;'
            ."border-bottom:3px solid {$tape};"
            .'box-sizing:border-box;line-height:1.2;min-height:32px;height:32px;';
    };
    $kkNavBtnMobile = static function (bool $active): string {
        $tape = $active ? '#7a0f17' : 'transparent';

        return 'display:block;width:100%;box-sizing:border-box;padding:10px 16px;border-radius:0;'
            .'background:transparent;color:#7a0f17;font-size:14px;font-weight:600;text-decoration:none;'
            ."border-bottom:3px solid {$tape};";
    };
    $kkModeratorGuideBtn = 'display:inline-flex;align-items:center;justify-content:center;padding:6px 10px;'
        .'background:#7a0f17;color:#ffffff;border:0;border-radius:0;cursor:pointer;'
        .'text-decoration:none;font-size:11px;font-weight:600;white-space:nowrap;min-height:32px;height:32px;box-sizing:border-box;';
    $kkLogoutBtn = 'display:inline-flex;align-items:center;justify-content:center;padding:6px 10px;'
        .'background:#374151;color:#ffffff;border:0;border-radius:0;cursor:pointer;'
        .'text-decoration:none;font-size:11px;font-weight:600;white-space:nowrap;min-height:32px;height:32px;box-sizing:border-box;';
    $kkLogoutBtnMobile = 'display:block;width:100%;box-sizing:border-box;padding:10px 16px;'
        .'background:#374151;color:#ffffff;border:0;border-radius:0;font-size:14px;'
        .'font-weight:600;text-decoration:none;text-align:left;cursor:pointer;';
    $kkModeratorGuideBtnMobile = 'display:block;width:100%;box-sizing:border-box;padding:10px 16px;'
        .'background:#7a0f17;color:#ffffff;border:0;border-radius:0;font-size:14px;'
        .'font-weight:600;text-decoration:none;text-align:left;';
    $moderatorGuideUrl = asset('pdf/'.rawurlencode('Moderator uputstvo.pdf'));

    // Moderator UX block (grant-based; not a platform role). Labels only — access stays in middleware.
    $isActiveModeratorUser = $user && \App\Support\CulturalModeratorEventAccess::isActiveModerator($user);
    $moderatorActiveOrganizer = null;
    $moderatorAvailableOrganizerCount = 0;
    if ($isActiveModeratorUser) {
        $moderatorActiveOrganizer = \App\Support\CulturalOrganizerContext::get($user);
        $moderatorAvailableOrganizerCount = \App\Support\CulturalOrganizerContext::availableOrganizers($user)->count();
    }
    $isModeratorContentNav = request()->routeIs(
        'cultural-moderator-events.*',
        'cultural-moderator-manifestations.*',
        'cultural-moderator-proposals.*'
    );
    $isModeratorHubNav = $isModeratorContentNav
        || request()->routeIs('cultural-moderator-workspace.*');
@endphp
<style>
    .kk-logout-link:hover,
    .kk-logout-link:focus {
        background: #1f2937 !important;
        color: #ffffff !important;
    }
    .kk-logout-link {
        border-radius: 0 !important;
    }
    .kk-moderator-guide-link {
        border-radius: 0 !important;
    }
    .kk-moderator-guide-link:hover,
    .kk-moderator-guide-link:focus {
        background: #5c0b11 !important;
        color: #ffffff !important;
        border-bottom-color: transparent !important;
        text-decoration: none !important;
    }
</style>
@if($isKkAdmin || $isKkSection)
{{-- Inline CSS: Tailwind purge often omits sm:flex-col, which collapsed both rows into one horizontal flex. --}}
<style>
    .kk-admin-nav-desktop { display: none; }
    .kk-admin-nav-row {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: flex-start;
        gap: 4px;
        width: auto;
        max-width: 100%;
        margin: 0;
        box-sizing: border-box;
        text-align: left;
    }
    .kk-admin-nav-desktop a,
    .kk-section-links a {
        border-radius: 0 !important;
        align-self: center;
        text-align: left;
        white-space: nowrap;
    }
    .kk-logout-link {
        align-self: center;
        text-align: left;
    }
    nav[data-kk-nav-context] .kk-nav-bar {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
        min-width: 0;
        overflow-x: hidden;
    }
    nav[data-kk-nav-context] .kk-nav-links,
    nav[data-kk-nav-context] .kk-nav-actions,
    nav[data-kk-nav-context] .kk-section-links,
    nav[data-kk-nav-context] .kk-admin-nav-desktop,
    nav[data-kk-nav-context] .kk-admin-nav-row,
    nav[data-kk-nav-context] [data-kk-nav-moderator-block] {
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 4px !important;
    }
    nav[data-kk-nav-context] .kk-nav-links {
        flex: 0 0 auto;
        min-width: max-content;
    }
    nav[data-kk-nav-context] .kk-nav-actions {
        flex: 1 1 auto;
        min-width: 0;
        justify-content: flex-end;
    }
    nav[data-kk-nav-context] [data-kk-nav-moderator-block] {
        min-width: 0;
        flex: 0 1 auto;
    }
    nav[data-kk-nav-context] .kk-nav-actions a,
    nav[data-kk-nav-context] .kk-nav-actions button,
    nav[data-kk-nav-context] [data-kk-nav-moderator-block] a {
        flex: 0 0 auto;
    }
    nav[data-kk-nav-context] .kk-nav-organizer {
        display: inline-block;
        min-width: 0;
        max-width: 11rem;
        flex: 1 1 auto;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
    }
    nav.kk-nav-collapsed .kk-admin-nav-desktop,
    nav.kk-nav-collapsed .kk-section-links,
    nav.kk-nav-collapsed .kk-nav-actions {
        display: none !important;
    }
    nav.kk-nav-collapsed [data-kk-nav-toggle-wrap] {
        display: flex !important;
    }
    nav.kk-nav-collapsed #kk-mobile-nav-menu.is-open {
        display: block !important;
    }
    .kk-admin-nav-row > a:first-child,
    .kk-section-links > a:first-child {
        padding-left: 0 !important;
    }
    .kk-editor-pending-nav {
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
        white-space: nowrap;
        gap: 2px;
    }
    .kk-editor-pending-inbox {
        position: relative;
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
    }
    .kk-editor-pending-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1.25rem;
        height: 1.25rem;
        padding: 0 5px;
        margin: 0;
        border: 0;
        border-radius: 0;
        background: #7a0f17;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        list-style: none;
        white-space: nowrap;
    }
    .kk-editor-pending-count::-webkit-details-marker,
    .kk-editor-pending-count::marker {
        display: none;
        content: '';
    }
    .kk-editor-pending-count:focus {
        outline: 2px solid #7a0f17;
        outline-offset: 2px;
    }
    .kk-editor-pending-panel {
        display: none;
        min-width: 16rem;
        max-width: min(22rem, calc(100vw - 16px));
        background: #ffffff;
        border: 1px solid #e5e7eb;
        box-shadow: 0 8px 20px rgba(17, 24, 39, 0.12);
        padding: 6px 0;
        z-index: 80;
    }
    .kk-editor-pending-inbox[open] > .kk-editor-pending-panel {
        display: block;
    }
    .kk-editor-pending-inbox--desktop[open] > .kk-editor-pending-panel {
        position: fixed;
    }
    .kk-editor-pending-inbox--mobile {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        width: 100%;
    }
    .kk-editor-pending-inbox--mobile .kk-editor-pending-count {
        align-self: flex-start;
        margin: 0 16px 6px;
    }
    .kk-editor-pending-inbox--mobile .kk-editor-pending-panel {
        position: static;
        max-width: none;
        width: 100%;
        box-shadow: none;
        border-left: 0;
        border-right: 0;
    }
    .kk-editor-pending-category {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        box-sizing: border-box;
        padding: 8px 12px !important;
        color: #7a0f17 !important;
        font-size: 12px !important;
        font-weight: 600;
        text-decoration: none;
        border-bottom: 0 !important;
        white-space: nowrap;
        background: transparent;
        cursor: pointer;
        align-self: stretch;
    }
    .kk-editor-pending-category:hover,
    .kk-editor-pending-category:focus,
    .kk-editor-pending-category:focus-visible {
        background: #fef2f2 !important;
        border-bottom-color: transparent !important;
        outline: none;
    }
    .kk-editor-pending-category:focus,
    .kk-editor-pending-category:focus-visible {
        box-shadow: inset 0 0 0 2px #7a0f17;
    }
    .kk-editor-pending-category-title {
        flex: 1 1 auto;
        min-width: 0;
    }
    .kk-editor-pending-category-meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex: 0 0 auto;
    }
    .kk-editor-pending-category strong {
        color: #991b1b;
        font-size: 13px;
    }
    .kk-editor-pending-category-arrow {
        color: #9f1239;
        font-size: 16px;
        font-weight: 400;
        line-height: 1;
        opacity: 0.7;
    }
    .kk-editor-pending-category:hover .kk-editor-pending-category-arrow,
    .kk-editor-pending-category:focus .kk-editor-pending-category-arrow,
    .kk-editor-pending-category:focus-visible .kk-editor-pending-category-arrow {
        opacity: 1;
    }
    .kk-editor-pending-nav-mobile {
        display: block;
        width: 100%;
    }
    .kk-editor-pending-nav-mobile > a {
        width: 100%;
    }
    .kk-section-links {
        justify-content: flex-start !important;
        margin-left: 0 !important;
    }
    .kk-admin-nav-desktop a:hover,
    .kk-admin-nav-desktop a:focus,
    .kk-section-links a:hover,
    .kk-section-links a:focus,
    #kk-mobile-nav-menu a:hover:not(.kk-moderator-guide-link),
    #kk-mobile-nav-menu a:focus:not(.kk-moderator-guide-link) {
        border-bottom-color: #7a0f17 !important;
    }
    @media (min-width: 640px) {
        .kk-admin-nav-desktop {
            display: flex;
            flex-direction: row;
            align-items: stretch;
            justify-content: flex-start;
            gap: 4px;
            margin-left: 0;
            flex: 0 0 auto;
            min-width: max-content;
            max-width: none;
            box-sizing: border-box;
        }
    }
</style>
@endif
<nav
    data-kk-mobile-nav-root
    @if($isKkEditorialPortalContext) data-kk-nav-context="editorial" @elseif($isKkSection) data-kk-nav-context="public" @endif
    @class([
        'bg-white border-b border-gray-100 print:hidden',
        'dark:bg-gray-800 dark:border-gray-700' => ! $isKkSection,
    ])
    @if($isKkAdmin || $isKkSection) style="overflow-x: hidden;" @endif
>
    <!-- Primary Navigation Menu -->
    <div @class([
        'mx-auto px-4 sm:px-6 lg:px-8',
        'kk-shell' => $isKkAdmin || $isKkSection,
        'max-w-7xl' => ! ($isKkAdmin || $isKkSection),
    ])>
        <div @class([
            'flex justify-between min-h-16',
            'kk-nav-bar' => $isKkAdmin || $isKkSection,
            'items-center' => $isKkAdmin || $isKkSection,
            'items-center flex-wrap gap-y-2 py-2' => ! ($isKkAdmin || $isKkSection),
        ]) @if($isKkAdmin || $isKkSection) data-kk-nav-bar @endif>
            <div @class([
                'flex justify-start',
                'kk-nav-links' => $isKkAdmin || $isKkSection,
                'min-w-0 flex-1' => ! ($isKkAdmin || $isKkSection),
                'items-center' => $isKkAdmin || $isKkSection,
                'items-center flex-wrap gap-y-2' => ! ($isKkAdmin || $isKkSection),
            ])>
                @unless($isKkAdmin || $isKkSection)
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ $isCompetitionAdmin ? route('admin.dashboard') : route('dashboard') }}">
                        <img src="{{ asset('img/logo.png') }}" alt="Digital Kotor" class="block h-10 w-auto">
                    </a>
                </div>
                @endunless

                <!-- Navigation Links -->
                @if($isKkAdmin)
                    {{-- Single-row desktop layout; editorial uses a smaller font so all items fit. --}}
                    <div
                        class="kk-admin-nav-desktop"
                        data-kk-nav-layout="one-row"
                        data-kk-nav-context="{{ $isKkPublicPortalContext ? 'public' : 'editorial' }}"
                    >
                        <div class="kk-admin-nav-row" data-kk-nav-row="1">
                            @if($isKkPublicPortalContext)
                                <a
                                    href="{{ route('cultural-calendar.index') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.index')) }}"
                                >Kalendar kulture</a>
                                <a
                                    href="{{ route('cultural-calendar.events') }}"
                                    data-kk-nav="events-public"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.events')) }}"
                                >Događaji</a>
                                <a
                                    href="{{ route('cultural-calendar.archive') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.archive')) }}"
                                >Arhiva događaja</a>
                                <a
                                    href="{{ route('cultural-calendar.manifestations') }}"
                                    data-kk-nav="mf-public"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.manifestations', 'cultural-calendar.manifestation')) }}"
                                >Manifestacije</a>
                                <span class="kk-editor-pending-nav">
                                    <a
                                        href="{{ route('cultural-editorial-dashboard.index') }}"
                                        data-kk-nav="bridge-editorial"
                                        style="{{ $kkNavBtn(request()->routeIs('cultural-editorial-dashboard.*')) }}"
                                    >Urednički portal</a>
                                    @include('layouts.partials.kk-editor-pending-inbox', ['variant' => 'desktop'])
                                </span>
                            @else
                                <a
                                    href="{{ route('cultural-calendar.index') }}"
                                    data-kk-nav="bridge-public"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.*')) }}"
                                >Kalendar kulture</a>
                                <span class="kk-editor-pending-nav">
                                    <a
                                        href="{{ route('cultural-editorial-dashboard.index') }}"
                                        data-kk-nav="kontrolna-tabla"
                                        style="{{ $kkNavBtn(request()->routeIs('cultural-editorial-dashboard.*')) }}"
                                    >Kontrolna tabla</a>
                                    @include('layouts.partials.kk-editor-pending-inbox', ['variant' => 'desktop'])
                                </span>
                                <a
                                    href="{{ route('cultural-event-entries.index') }}"
                                    data-kk-nav="events-editorial"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-event-entries.*')) }}"
                                >Upravljanje događajima</a>
                                <a
                                    href="{{ route('cultural-manifestations.index') }}"
                                    data-kk-nav="mf-editorial"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-manifestations.*')) }}"
                                >Upravljanje manifestacijama</a>
                                <a
                                    href="{{ route('cultural-locations.index') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-locations.*')) }}"
                                >Lokacije</a>
                                <a
                                    href="{{ route('cultural-categories.index') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-categories.*')) }}"
                                >Kategorije</a>
                                <a
                                    href="{{ route('cultural-tags.index') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-tags.*')) }}"
                                >Oznake</a>
                                <a
                                    href="{{ route('cultural-organizers.index') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-organizers.*')) }}"
                                >Organizatori</a>
                                <a
                                    href="{{ route('cultural-editorial-requests.index') }}"
                                    data-kk-nav="zahtjevi"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-editorial-requests.*', 'cultural-organizer-creation-requests.index', 'cultural-organizer-creation-requests.show', 'cultural-organizer-creation-requests.approve', 'cultural-organizer-creation-requests.reject', 'cultural-moderator-requests.index', 'cultural-moderator-requests.show', 'cultural-moderator-requests.approve', 'cultural-moderator-requests.reject')) }}"
                                >Zahtjevi</a>
                            @endif
                        </div>
                    </div>
                @elseif($isKkSection)
                    <div
                        class="hidden sm:flex sm:items-center sm:justify-start kk-section-links"
                        style="margin-left: 0; gap: 8px; flex: 0 1 auto; min-width: 0;"
                    >
                        <a
                            href="{{ route('cultural-calendar.index') }}"
                            style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.index')) }}"
                        >Kalendar kulture</a>
                        <a
                            href="{{ route('cultural-calendar.events') }}"
                            style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.events')) }}"
                        >Događaji</a>
                        <a
                            href="{{ route('cultural-calendar.archive') }}"
                            style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.archive')) }}"
                        >Arhiva događaja</a>
                        <a
                            href="{{ route('cultural-calendar.manifestations') }}"
                            style="{{ $kkNavBtn(request()->routeIs('cultural-calendar.manifestations', 'cultural-calendar.manifestation')) }}"
                        >Manifestacije</a>
                        @auth
                            @if(\App\Support\CulturalPortalAccess::isPlatformUserActive(auth()->user()))
                                <a
                                    href="{{ route('cultural-organizer-creation-requests.create') }}"
                                    style="{{ $kkNavBtn(request()->routeIs('cultural-organizer-creation-requests.create', 'cultural-organizer-creation-requests.store')) }}"
                                >Zahtjev za Organizatora</a>
                            @endif
                        @endauth
                    </div>
                @else
                <div class="hidden sm:ms-8 sm:flex sm:items-center sm:justify-start sm:gap-x-8">
                    @if($isCompetitionAdmin)
                        <x-nav-link :href="route('home')" :active="request()->routeIs('home')" aria-label="Početna stranica">
                            <x-icon-home />
                        </x-nav-link>
                        <x-nav-link :href="route('admin.commissions.index')" :active="request()->routeIs('admin.commissions.*')">
                            Komisije
                        </x-nav-link>
                        <x-nav-link :href="route('competitions.archive')" :active="request()->routeIs('competitions.archive')">
                            Arhiva konkursa
                        </x-nav-link>
                    @elseif($isKomisija)
                        <x-nav-link :href="route('home')" :active="request()->routeIs('home')" aria-label="Početna stranica">
                            <x-icon-home />
                        </x-nav-link>
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            Moj panel
                        </x-nav-link>
                        <x-nav-link :href="route('evaluation.index')" :active="request()->routeIs('evaluation.*')">
                            Ocjenjivanje
                        </x-nav-link>
                        <x-nav-link :href="route('competitions.archive')" :active="request()->routeIs('competitions.archive')">
                            Arhiva konkursa
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                            <x-icon-home class="w-5 h-5 inline-block align-text-bottom" style="margin-right: 4px;" />
                            Home
                        </x-nav-link>
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            Moj Panel
                        </x-nav-link>
                        <x-nav-link :href="route('payments.history')" :active="request()->routeIs('payments.history', 'payments.result', 'payments.confirmation.pdf')">
                            Moja e-Plaćanja
                        </x-nav-link>
                        @auth
                            @if(auth()->user()->role && (auth()->user()->role->name === 'superadmin' || auth()->user()->role->name === 'admin'))
                                <x-nav-link :href="route('admin.dashboard')" :active="request()->is('admin*') && ! request()->is('admin/e-placanje*')">
                                    Administracija
                                </x-nav-link>
                                <x-nav-link :href="route('admin.e-payments.payment-types.index')" :active="request()->is('admin/e-placanje*')">
                                    Katalog e-Plaćanja
                                </x-nav-link>
                            @endif
                        @endauth
                    @endif
                </div>
                @endif
            </div>

            <!-- Right cluster: moderator tools (compact) + guide + Odjava. No personal name for moderators/kk_admin. -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 shrink-0 kk-nav-actions" style="align-items:center; margin-left:auto; gap:8px;">
                @auth
                    @if($isActiveModeratorUser)
                        <span
                            data-kk-nav-moderator-block="1"
                            style="display:inline-flex;align-items:center;flex-wrap:nowrap;gap:4px;padding-right:8px;border-right:2px solid #e5e7eb;"
                        >
                            <a
                                href="{{ route('cultural-moderator-dashboard.index') }}"
                                data-kk-nav="kontrolna-tabla-moderator"
                                style="{{ $kkModeratorEntryBtn(request()->routeIs('cultural-moderator-dashboard.*')) }}"
                            >Kontrolna tabla</a>
                            <a
                                href="{{ route('cultural-moderator-workspace.index') }}"
                                data-kk-nav="moderiranje"
                                style="{{ $kkModeratorEntryBtn($isModeratorHubNav) }}"
                            >Moderiranje</a>
                            @if($moderatorActiveOrganizer)
                                <span
                                    data-kk-nav="active-organizer"
                                    class="kk-nav-organizer"
                                    style="display:inline-block;align-items:center;padding:4px 8px;border-radius:0;background:#f3f4f6;color:#111827;font-size:10px;font-weight:600;white-space:nowrap;max-width:11rem;overflow:hidden;text-overflow:ellipsis;vertical-align:middle;"
                                    title="Organizator: {{ $moderatorActiveOrganizer->naziv }}"
                                >{{ $moderatorActiveOrganizer->naziv }}</span>
                            @endif
                            @if($moderatorAvailableOrganizerCount > 1)
                                <a
                                    href="{{ route('cultural-moderator-workspace.index') }}"
                                    data-kk-nav="promijeni-organizatora"
                                    style="{{ $kkModeratorEntryBtn(request()->routeIs('cultural-moderator-workspace.*')) }}"
                                >Promijeni</a>
                            @endif
                        </span>
                        <a
                            href="{{ $moderatorGuideUrl }}"
                            class="kk-moderator-guide-link"
                            data-kk-nav="moderator-guide"
                            target="_blank"
                            rel="noopener noreferrer"
                            style="{{ $kkModeratorGuideBtn }}"
                        >Uputstvo</a>
                    @elseif(! $isKkAdmin)
                        <span @class(['text-sm text-gray-700', 'dark:text-gray-200' => ! $isKkSection]) style="display:inline-flex; align-items:center;">
                            @if(auth()->user()->role && auth()->user()->role->name === 'konkurs_admin')
                                Administrator konkursa
                            @else
                                {{ Auth::user()->name }}
                            @endif
                        </span>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" style="margin:0; display:flex; align-items:stretch;">
                        @csrf
                        <button
                            type="submit"
                            class="kk-logout-link"
                            style="{{ $kkLogoutBtn }}"
                        >
                            Odjava
                        </button>
                    </form>
                @else
                    @if($isKkSection)
                        <a
                            href="{{ route('login') }}"
                            data-kk-nav="prijava"
                            style="{{ $kkLogoutBtn }}"
                        >Prijava</a>
                    @endif
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden" data-kk-nav-toggle-wrap>
                <button
                    type="button"
                    data-kk-mobile-nav-toggle
                    aria-expanded="false"
                    aria-controls="kk-mobile-nav-menu"
                    aria-label="Navigacija"
                    @class([
                        'inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out',
                        'dark:text-gray-500 dark:hover:text-gray-400 dark:hover:bg-gray-900 dark:focus:bg-gray-900 dark:focus:text-gray-400' => ! $isKkSection,
                    ])
                >
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path data-kk-mobile-nav-icon="closed" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path data-kk-mobile-nav-icon="open" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="kk-mobile-nav-menu" data-kk-mobile-nav-menu class="hidden sm:hidden">
        <div class="pt-2 pb-3 px-2 space-y-2">
            @if($isKkAdmin || $isKkSection)
                @if(! $isKkAdmin || $isKkPublicPortalContext)
                    <a
                        href="{{ route('cultural-calendar.index') }}"
                        style="{{ $kkNavBtnMobile(request()->routeIs('cultural-calendar.index')) }}"
                    >Kalendar kulture</a>
                @endif
                @if($showPublicEventsNav)
                    <a
                        href="{{ route('cultural-calendar.events') }}"
                        data-kk-nav="events-public"
                        style="{{ $kkNavBtnMobile(request()->routeIs('cultural-calendar.events')) }}"
                    >Događaji</a>
                @endif
                @if(! $isKkAdmin || $isKkPublicPortalContext)
                    <a
                        href="{{ route('cultural-calendar.archive') }}"
                        style="{{ $kkNavBtnMobile(request()->routeIs('cultural-calendar.archive')) }}"
                    >Arhiva događaja</a>
                @endif
                @if($showPublicManifestationsNav)
                    <a
                        href="{{ route('cultural-calendar.manifestations') }}"
                        data-kk-nav="mf-public"
                        style="{{ $kkNavBtnMobile(request()->routeIs('cultural-calendar.manifestations', 'cultural-calendar.manifestation')) }}"
                    >Manifestacije</a>
                @endif
                    @if(! $isKkAdmin)
                        @auth
                            @if(\App\Support\CulturalPortalAccess::isPlatformUserActive(auth()->user()))
                                <a
                                    href="{{ route('cultural-organizer-creation-requests.create') }}"
                                    style="{{ $kkNavBtnMobile(request()->routeIs('cultural-organizer-creation-requests.create', 'cultural-organizer-creation-requests.store')) }}"
                                >Zahtjev za Organizatora</a>
                            @endif
                        @endauth
                    @endif
                    @if($isKkAdmin && $isKkPublicPortalContext)
                        <div class="kk-editor-pending-nav-mobile">
                            <a
                                href="{{ route('cultural-editorial-dashboard.index') }}"
                                data-kk-nav="bridge-editorial"
                                style="{{ $kkNavBtnMobile(request()->routeIs('cultural-editorial-dashboard.*')) }}"
                            >Urednički portal</a>
                            @include('layouts.partials.kk-editor-pending-inbox', ['variant' => 'mobile'])
                        </div>
                    @endif
                    @if($isKkAdmin && $isKkEditorialPortalContext)
                        <a
                            href="{{ route('cultural-calendar.index') }}"
                            data-kk-nav="bridge-public"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-calendar.*')) }}"
                        >Kalendar kulture</a>
                        <div class="kk-editor-pending-nav-mobile">
                            <a
                                href="{{ route('cultural-editorial-dashboard.index') }}"
                                data-kk-nav="kontrolna-tabla"
                                style="{{ $kkNavBtnMobile(request()->routeIs('cultural-editorial-dashboard.*')) }}"
                            >Kontrolna tabla</a>
                            @include('layouts.partials.kk-editor-pending-inbox', ['variant' => 'mobile'])
                        </div>
                        <a
                            href="{{ route('cultural-event-entries.index') }}"
                            data-kk-nav="events-editorial"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-event-entries.*')) }}"
                        >Upravljanje događajima</a>
                        <a
                            href="{{ route('cultural-manifestations.index') }}"
                            data-kk-nav="mf-editorial"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-manifestations.*')) }}"
                        >Upravljanje manifestacijama</a>
                        <a
                            href="{{ route('cultural-locations.index') }}"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-locations.*')) }}"
                        >Lokacije</a>
                        <a
                            href="{{ route('cultural-categories.index') }}"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-categories.*')) }}"
                        >Kategorije</a>
                        <a
                            href="{{ route('cultural-tags.index') }}"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-tags.*')) }}"
                        >Oznake</a>
                        <a
                            href="{{ route('cultural-organizers.index') }}"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-organizers.*')) }}"
                        >Organizatori</a>
                        <a
                            href="{{ route('cultural-editorial-requests.index') }}"
                            data-kk-nav="zahtjevi"
                            style="{{ $kkNavBtnMobile(request()->routeIs('cultural-editorial-requests.*', 'cultural-organizer-creation-requests.index', 'cultural-organizer-creation-requests.show', 'cultural-organizer-creation-requests.approve', 'cultural-organizer-creation-requests.reject', 'cultural-moderator-requests.index', 'cultural-moderator-requests.show', 'cultural-moderator-requests.approve', 'cultural-moderator-requests.reject')) }}"
                        >Zahtjevi</a>
                    @endif
                    @auth
                        @if($isActiveModeratorUser)
                            <div data-kk-nav-moderator-block="1" class="space-y-2">
                                <a
                                    href="{{ route('cultural-moderator-dashboard.index') }}"
                                    data-kk-nav="kontrolna-tabla-moderator"
                                    style="{{ $kkNavBtnMobile(request()->routeIs('cultural-moderator-dashboard.*')) }}"
                                >Kontrolna tabla</a>
                                <a
                                    href="{{ route('cultural-moderator-workspace.index') }}"
                                    data-kk-nav="moderiranje"
                                    style="{{ $kkNavBtnMobile($isModeratorHubNav) }}"
                                >Moderiranje</a>
                                @if($moderatorActiveOrganizer)
                                    <span
                                        data-kk-nav="active-organizer"
                                        style="display:block;width:100%;box-sizing:border-box;padding:10px 16px;border-radius:8px;background:#f3f4f6;color:#111827;font-size:12px;font-weight:600;"
                                        title="Organizator: {{ $moderatorActiveOrganizer->naziv }}"
                                    >{{ $moderatorActiveOrganizer->naziv }}</span>
                                @endif
                                @if($moderatorAvailableOrganizerCount > 1)
                                    <a
                                        href="{{ route('cultural-moderator-workspace.index') }}"
                                        data-kk-nav="promijeni-organizatora"
                                        style="{{ $kkNavBtnMobile(request()->routeIs('cultural-moderator-workspace.*')) }}"
                                    >Promijeni organizatora</a>
                                @endif
                            </div>
                        @endif
                    @endauth
                @elseif($isCompetitionAdmin)
                <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home')">
                    <x-icon-home class="w-5 h-5 inline-block align-text-bottom" style="margin-right: 4px;" />
                    Početna
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.commissions.index')" :active="request()->routeIs('admin.commissions.*')">
                    Komisije
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('competitions.archive')" :active="request()->routeIs('competitions.archive')">
                    Arhiva konkursa
                </x-responsive-nav-link>
            @elseif($isKomisija)
                <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home')">
                    <x-icon-home class="w-5 h-5 inline-block align-text-bottom" style="margin-right: 4px;" />
                    Početna
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Moj panel
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('evaluation.index')" :active="request()->routeIs('evaluation.*')">
                    Ocjenjivanje
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('competitions.archive')" :active="request()->routeIs('competitions.archive')">
                    Arhiva konkursa
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home')">
                    <x-icon-home class="w-5 h-5 inline-block align-text-bottom" style="margin-right: 4px;" />
                    Home
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Moj Panel
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('payments.history')" :active="request()->routeIs('payments.history', 'payments.result', 'payments.confirmation.pdf')">
                    Moja e-Plaćanja
                </x-responsive-nav-link>
                @auth
                    @if(auth()->user()->role && (auth()->user()->role->name === 'superadmin' || auth()->user()->role->name === 'admin'))
                        <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->is('admin*') && ! request()->is('admin/e-placanje*')">
                            Administracija
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('admin.e-payments.payment-types.index')" :active="request()->is('admin/e-placanje*')">
                            Katalog e-Plaćanja
                        </x-responsive-nav-link>
                    @endif
                @endauth
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div @class(['pt-4 pb-1 border-t border-gray-200', 'dark:border-gray-600' => ! $isKkSection])>
            @auth
                @unless($isActiveModeratorUser)
                <div class="px-4">
                    <div @class(['font-medium text-base text-gray-800', 'dark:text-gray-200' => ! $isKkSection])>
                        @if(auth()->user()->role && auth()->user()->role->name === 'konkurs_admin')
                            Administrator konkursa
                        @else
                            {{ Auth::user()->name }}
                        @endif
                    </div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
                @endunless

                <div class="mt-3 px-2 space-y-2">
                    @if($isActiveModeratorUser)
                        <a
                            href="{{ $moderatorGuideUrl }}"
                            class="kk-moderator-guide-link"
                            data-kk-nav="moderator-guide"
                            target="_blank"
                            rel="noopener noreferrer"
                            style="{{ $kkModeratorGuideBtnMobile }}"
                        >Uputstvo</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="kk-logout-link" style="{{ $kkLogoutBtnMobile }}">
                            Odjava
                        </button>
                    </form>
                </div>
            @else
                @if($isKkSection)
                    <div class="mt-3 px-2 space-y-2">
                        <a
                            href="{{ route('login') }}"
                            data-kk-nav="prijava"
                            style="{{ $kkLogoutBtnMobile }}"
                        >Prijava</a>
                    </div>
                @endif
            @endauth
        </div>
    </div>
</nav>
<script>
(function () {
    var root = document.querySelector('[data-kk-mobile-nav-root]');
    if (!root) {
        return;
    }

    var toggle = root.querySelector('[data-kk-mobile-nav-toggle]');
    var menu = root.querySelector('[data-kk-mobile-nav-menu]');
    if (!toggle || !menu) {
        return;
    }

    var iconClosed = root.querySelector('[data-kk-mobile-nav-icon="closed"]');
    var iconOpen = root.querySelector('[data-kk-mobile-nav-icon="open"]');

    function setOpen(open) {
        menu.classList.toggle('hidden', !open);
        menu.classList.toggle('block', open);
        menu.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (iconClosed) {
            iconClosed.classList.toggle('hidden', open);
            iconClosed.classList.toggle('inline-flex', !open);
        }

        if (iconOpen) {
            iconOpen.classList.toggle('hidden', !open);
            iconOpen.classList.toggle('inline-flex', open);
        }
    }

    setOpen(false);

    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        setOpen(menu.classList.contains('hidden'));
    });

    var kkContext = root.getAttribute('data-kk-nav-context');
    var bar = root.querySelector('[data-kk-nav-bar]');
    if (!kkContext || !bar) {
        return;
    }

    function groupWidth(node) {
        if (!node || getComputedStyle(node).display === 'none') {
            return 0;
        }
        return node.scrollWidth;
    }

    function syncFit() {
        root.classList.remove('kk-nav-collapsed');
        var overflow = bar.scrollWidth > bar.clientWidth + 1;
        root.classList.toggle('kk-nav-collapsed', overflow);
        if (overflow) {
            setOpen(false);
        }
    }

    window.addEventListener('resize', syncFit);
    syncFit();

    function closePendingInboxes(except) {
        root.querySelectorAll('.kk-editor-pending-inbox').forEach(function (box) {
            if (box !== except) {
                box.removeAttribute('open');
            }
        });
    }

    function placeDesktopPendingPanel(box) {
        var panel = box.querySelector('.kk-editor-pending-panel');
        var summary = box.querySelector('.kk-editor-pending-count');
        if (!panel || !summary || !box.classList.contains('kk-editor-pending-inbox--desktop')) {
            return;
        }
        if (!box.open) {
            panel.style.top = '';
            panel.style.left = '';
            return;
        }
        var rect = summary.getBoundingClientRect();
        var width = Math.min(352, window.innerWidth - 16);
        var left = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8);
        panel.style.top = (rect.bottom + 4) + 'px';
        panel.style.left = left + 'px';
        panel.style.width = width + 'px';
    }

    root.querySelectorAll('.kk-editor-pending-inbox').forEach(function (box) {
        box.addEventListener('toggle', function () {
            if (box.open) {
                closePendingInboxes(box);
            }
            placeDesktopPendingPanel(box);
        });
        var summary = box.querySelector('.kk-editor-pending-count');
        if (summary) {
            summary.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    box.removeAttribute('open');
                    summary.focus();
                }
            });
        }
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.kk-editor-pending-inbox')) {
            closePendingInboxes(null);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePendingInboxes(null);
        }
    });

    window.addEventListener('resize', function () {
        root.querySelectorAll('.kk-editor-pending-inbox--desktop').forEach(placeDesktopPendingPanel);
    });
})();
</script>
