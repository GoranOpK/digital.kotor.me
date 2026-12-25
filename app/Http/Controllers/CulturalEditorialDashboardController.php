<?php

namespace App\Http\Controllers;

use App\Support\CulturalEditorPendingInbox;
use Illuminate\View\View;

/**
 * TS-010.2 / TS-010.3a — Urednik Dashboard / Inbox (DU-01–DU-07).
 * Samo brojači + navigacija; bez poslovnih akcija.
 */
class CulturalEditorialDashboardController extends Controller
{
    public function index(CulturalEditorPendingInbox $inbox): View
    {
        $cards = $inbox->dashboardCards();

        return view('cultural-calendar.admin.editorial-dashboard.index', compact('cards'));
    }
}
