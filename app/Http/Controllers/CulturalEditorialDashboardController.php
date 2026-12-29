<?php

namespace App\Http\Controllers;

use App\Models\CulturalEventEntry;
use App\Services\CulturalEventDomain\FeaturedQueueService;
use App\Support\CulturalEditorPendingInbox;
use Illuminate\View\View;

/**
 * TS-010.2 / TS-010.3a — Urednik Dashboard / Inbox (DU-01–DU-07).
 * CR-020: kompaktna sekcija isticanja sa redom čekanja i uklanjanjem iz reda.
 */
class CulturalEditorialDashboardController extends Controller
{
    public function index(
        CulturalEditorPendingInbox $inbox,
        FeaturedQueueService $featuredQueueService,
    ): View {
        $cards = $inbox->dashboardCards();
        $featuredCount = CulturalEventEntry::currentPubliclyFeaturedCount();
        $featuredQueue = $featuredQueueService->rankedQueue();

        return view('cultural-calendar.admin.editorial-dashboard.index', compact(
            'cards',
            'featuredCount',
            'featuredQueue',
        ));
    }
}
