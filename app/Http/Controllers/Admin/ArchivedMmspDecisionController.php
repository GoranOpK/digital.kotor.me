<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CanonicalAdministrativeEvent;
use App\Models\Competition;
use App\Models\MmspDecisionDocument;
use App\Services\Competitions\MmspDecisionDocumentStore;
use App\Services\Competitions\MmspDecisionDocumentStoreException;
use App\Services\Competitions\Profile\CompetitionProfileResolver;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Čitalački pristup već sačuvanoj MMSP Word odluci, odvojen od komisijskog toka.
 */
final class ArchivedMmspDecisionController extends Controller
{
    private const MISSING = 'Sačuvana Word odluka nije dostupna.';

    public function show(Competition $competition, MmspDecisionDocumentStore $store): HttpResponse
    {
        $this->authorizeArchive($competition);
        $document = null;
        $error = null;

        try {
            $document = $this->document($competition, $store);
            if ($document !== null) {
                $store->verifiedDownloadPath($competition, $document);
            } else {
                $error = self::MISSING;
            }
        } catch (MmspDecisionDocumentStoreException $exception) {
            $document = null;
            $error = $exception->getMessage() === MmspDecisionDocumentStore::HASH_MISMATCH
                ? MmspDecisionDocumentStore::HASH_MISMATCH
                : self::MISSING;
        }

        return response()->view('admin.competitions.mmsp-decision-archive', compact('competition', 'document', 'error'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function download(Competition $competition, MmspDecisionDocumentStore $store): Response
    {
        $this->authorizeArchive($competition);

        try {
            $document = $this->document($competition, $store);
            if ($document === null) {
                abort(404, self::MISSING);
            }

            $absolute = $store->verifiedDownloadPath($competition, $document);
        } catch (MmspDecisionDocumentStoreException $exception) {
            if ($exception->getMessage() === MmspDecisionDocumentStore::HASH_MISMATCH) {
                abort(409, MmspDecisionDocumentStore::HASH_MISMATCH);
            }

            abort(404, self::MISSING);
        }

        $response = response()->download($absolute, 'Odluka-o-dodjeli-subvencija-MMSP-'.$competition->year.'-'.$competition->id.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    private function authorizeArchive(Competition $competition): void
    {
        if (! in_array(auth()->user()?->role?->name, ['admin', 'superadmin', 'konkurs_admin'], true)) {
            abort(403);
        }

        if ($competition->type !== CompetitionProfileResolver::TYPE_CANONICAL
            || ! in_array($competition->status, ['closed', 'completed'], true)) {
            abort(403, 'Arhivska Word odluka dostupna je samo za zatvoren ili završen MMSP konkurs.');
        }
    }

    private function document(Competition $competition, MmspDecisionDocumentStore $store): ?MmspDecisionDocument
    {
        $closure = CanonicalAdministrativeEvent::query()
            ->where('competition_id', $competition->id)
            ->where('action', CanonicalAdministrativeEvent::COMPETITION_CLOSED)
            ->orderByDesc('id')
            ->first();

        $payload = $closure?->payload ?? [];
        if (array_key_exists('mmsp_decision_document_id', $payload)) {
            // Ne zamjenjuj dokument korišćen pri zatvaranju drugom verzijom.
            return MmspDecisionDocument::query()
                ->where('competition_id', $competition->id)
                ->whereKey($payload['mmsp_decision_document_id'])
                ->first();
        }

        // Stariji zatvoreni konkursi bez ID-a dokumenta u revizijskom zapisu.
        return $store->latestValidDocument($competition);
    }
}
