<?php

namespace App\Http\Controllers;

use App\Support\CalendarCreateDatum;
use App\Support\CulturalModeratorEventAccess;
use App\Support\CulturalOrganizerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * TS-010.1 — izbor aktivnog Organizator konteksta.
 */
class CulturalModeratorOrganizerContextController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        CulturalModeratorEventAccess::assertActiveModerator($user);

        $validated = $request->validate([
            'organizer_id' => ['required', 'integer'],
            'return' => ['nullable', 'in:event-create,manifestation-create'],
            'datum' => ['nullable', 'date_format:Y-m-d'],
        ]);

        CulturalOrganizerContext::set($user, (int) $validated['organizer_id']);

        $return = $validated['return'] ?? null;
        $datum = CalendarCreateDatum::accepted($validated['datum'] ?? null);
        $parameters = $datum !== null ? ['datum' => $datum] : [];

        if ($return === 'event-create') {
            return redirect()
                ->route('cultural-moderator-events.create', $parameters)
                ->with('status', 'Aktivni Organizator je postavljen.');
        }

        if ($return === 'manifestation-create') {
            return redirect()
                ->route('cultural-moderator-manifestations.create', $parameters)
                ->with('status', 'Aktivni Organizator je postavljen.');
        }

        return redirect()
            ->route('cultural-moderator-dashboard.index')
            ->with('status', 'Aktivni Organizator je postavljen.');
    }
}
