<?php

namespace App\Services\CulturalEventDomain;

use App\Models\CulturalEventEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Privremeno čuva nesačuvani sadržaj glavne forme nacrta.
 * Ne upisuje događaj. Služi samo pomoćnim akcijama koje osvježavaju stranicu.
 */
final class DraftEventEditFormStash
{
    public const SESSION_PREFIX = 'kk.draft_edit_stash.';

    /**
     * @param  array<string, mixed>  $input
     */
    public function put(User $user, CulturalEventEntry $entry, string $scope, array $input, ?UploadedFile $file): void
    {
        $existing = $this->get($user, $entry, $scope);
        $cover = $existing['cover'] ?? null;

        if ($file !== null) {
            $this->deleteCoverFile($cover);
            $cover = $this->storeCover($user, $entry, $scope, $file);
        } elseif (! empty($input['remove_cover'])) {
            $this->deleteCoverFile($cover);
            $cover = null;
        }

        session()->put($this->sessionKey($user, $entry, $scope), [
            'input' => $this->normalizedInput($input, $scope),
            'cover' => $cover,
        ]);
    }

    /**
     * @return array{input: array<string, mixed>, cover: ?array{path: string, name: string, mime: string}}|null
     */
    public function get(User $user, CulturalEventEntry $entry, string $scope): ?array
    {
        $payload = session()->get($this->sessionKey($user, $entry, $scope));
        if (! is_array($payload) || ! isset($payload['input']) || ! is_array($payload['input'])) {
            return null;
        }

        $cover = $payload['cover'] ?? null;
        if (is_array($cover) && (empty($cover['path']) || ! Storage::disk('local')->exists((string) $cover['path']))) {
            $cover = null;
        }

        return [
            'input' => $payload['input'],
            'cover' => is_array($cover) ? $cover : null,
        ];
    }

    public function restoreOldInput(Request $request, User $user, CulturalEventEntry $entry, string $scope): ?array
    {
        $stash = $this->get($user, $entry, $scope);
        if ($stash === null) {
            return null;
        }

        if (! $request->session()->hasOldInput()) {
            $request->session()->now('_old_input', $stash['input']);
        } else {
            $request->session()->now('_old_input', array_merge($stash['input'], $request->session()->getOldInput()));
        }

        return $stash;
    }

    public function uploadedCover(User $user, CulturalEventEntry $entry, string $scope): ?UploadedFile
    {
        $stash = $this->get($user, $entry, $scope);
        $cover = $stash['cover'] ?? null;
        if (! is_array($cover)) {
            return null;
        }

        $absolute = Storage::disk('local')->path((string) $cover['path']);
        if (! is_file($absolute)) {
            return null;
        }

        return new UploadedFile(
            $absolute,
            (string) $cover['name'],
            (string) $cover['mime'],
            null,
            true,
        );
    }

    public function preview(User $user, CulturalEventEntry $entry, string $scope): ?StreamedResponse
    {
        $stash = $this->get($user, $entry, $scope);
        $cover = $stash['cover'] ?? null;
        if (! is_array($cover) || ! Storage::disk('local')->exists((string) $cover['path'])) {
            return null;
        }

        return Storage::disk('local')->response((string) $cover['path'], (string) $cover['name'], [
            'Content-Type' => (string) $cover['mime'],
        ]);
    }

    public function forget(User $user, CulturalEventEntry $entry, string $scope): void
    {
        $stash = $this->get($user, $entry, $scope);
        $this->deleteCoverFile($stash['cover'] ?? null);
        session()->forget($this->sessionKey($user, $entry, $scope));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizedInput(array $input, string $scope): array
    {
        $normalized = [
            'naslov' => $input['naslov'] ?? null,
            'opis' => $input['opis'] ?? null,
            'category_id' => $input['category_id'] ?? null,
            'tag_ids' => array_values(array_map('intval', (array) ($input['tag_ids'] ?? []))),
            'remove_cover' => ! empty($input['remove_cover']) ? '1' : '0',
        ];

        if ($scope === 'editor') {
            $normalized['organizer_manual_name'] = $input['organizer_manual_name'] ?? null;
            $normalized['featured'] = ! empty($input['featured']) ? '1' : '0';
        }

        return $normalized;
    }

    /**
     * @return array{path: string, name: string, mime: string}
     */
    private function storeCover(User $user, CulturalEventEntry $entry, string $scope, UploadedFile $file): array
    {
        $directory = 'kk-draft-edit-stash/'.$scope.'/'.$user->id.'/'.$entry->id;
        Storage::disk('local')->deleteDirectory($directory);
        $name = 'cover.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $name, 'local');

        return [
            'path' => (string) $path,
            'name' => (string) $file->getClientOriginalName(),
            'mime' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
        ];
    }

    /**
     * @param  array{path?: string}|null  $cover
     */
    private function deleteCoverFile(?array $cover): void
    {
        if (! is_array($cover) || empty($cover['path'])) {
            return;
        }

        Storage::disk('local')->delete((string) $cover['path']);
    }

    private function sessionKey(User $user, CulturalEventEntry $entry, string $scope): string
    {
        return self::SESSION_PREFIX.$scope.'.'.$user->id.'.'.$entry->id;
    }
}
