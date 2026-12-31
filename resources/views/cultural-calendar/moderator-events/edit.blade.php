@extends('layouts.app')

@section('content')
<div class="kk-shell kk-edit-page mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Uredi nacrt</h1>
            <p class="text-sm text-gray-600 mt-1 mb-0">{{ $activeOrganizer->naziv }} · {{ $entry->statusLabel() }}</p>
        </div>
        <a href="{{ route('cultural-moderator-events.index') }}" class="px-3 py-1.5 border border-gray-300 rounded-md">Nazad</a>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('status') }}</div>
    @endif
    @if($entry->manifestation_id !== null && $entry->manifestation?->isArchived())
        <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-sm">
            Prije objave potrebna je intervencija urednika.
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(session('cover_reselect'))
        <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3">
            {{ session('cover_reselect') }}
        </div>
    @endif

    @if($entry->return_reason)
        <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 max-w-3xl">
            <p class="font-semibold mb-1">Razlog vraćanja na doradu</p>
            <p class="mb-0 whitespace-pre-wrap">{{ $entry->return_reason }}</p>
        </div>
    @endif

    <div class="kk-edit-card bg-white rounded-lg border border-gray-200 p-6 mb-8">
        <div class="flex flex-wrap justify-between gap-3 items-start mb-4">
            <h2 class="text-lg font-semibold text-gray-900 mb-0">Podaci događaja</h2>
        </div>
        @php
            $draftEditStash = $draftEditStash ?? null;
            $pendingCoverKeep = is_array($draftEditStash) && ! empty($draftEditStash['cover']);
            $pendingCoverUrl = $pendingCoverKeep ? route('cultural-moderator-events.draft-stash.cover', $entry) : null;
        @endphp
        <form method="POST" action="{{ route('cultural-moderator-events.update', $entry) }}" enctype="multipart/form-data" id="kk-draft-edit-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="edit_form_token" value="{{ $editFormToken }}">
            <input type="hidden" name="moderator_action" value="draft" data-kk-draft-action>
            @include('cultural-calendar.moderator-events.partials.form', [
                'entry' => $entry,
                'activeOrganizer' => $activeOrganizer,
                'draftEdit' => true,
                'pendingCoverUrl' => $pendingCoverUrl,
                'pendingCoverKeep' => $pendingCoverKeep,
            ])
        </form>
    </div>

    @php
        $submittedOccurrenceForm = old('form_target');
        $occurrenceCount = $entry->occurrences->count();
        $addingOccurrence = $submittedOccurrenceForm === 'add';
        $generatingOccurrences = $submittedOccurrenceForm === 'generate';
    @endphp

    <div class="kk-edit-card bg-white rounded-lg border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-2">Vrijeme održavanja</h2>
        <h3 class="text-base font-semibold text-gray-900 mb-2">Termini održavanja ({{ $occurrenceCount }})</h3>

        <div class="kk-occ-table-wrap">
            <table class="kk-occ-table">
                <thead>
                    <tr>
                        <th scope="col">Datum</th>
                        <th scope="col">Vrijeme</th>
                        <th scope="col">Lokacija</th>
                        <th scope="col">Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entry->occurrences as $occurrence)
                        @php
                            $timeFrom = $occurrence->vrijeme_od ? \Illuminate\Support\Str::substr($occurrence->vrijeme_od, 0, 5) : '';
                            $timeTo = $occurrence->vrijeme_do ? \Illuminate\Support\Str::substr($occurrence->vrijeme_do, 0, 5) : '';
                            if ($occurrence->cjelodnevno) {
                                $timeLabel = 'Cjelodnevno';
                            } elseif ($timeFrom !== '' && $timeTo !== '') {
                                $timeLabel = $timeFrom.' – '.$timeTo;
                            } elseif ($timeFrom !== '') {
                                $timeLabel = $timeFrom;
                            } elseif ($timeTo !== '') {
                                $timeLabel = $timeTo;
                            } else {
                                $timeLabel = '—';
                            }
                            $locationLabel = $occurrence->publicLocationDisplayName() ?: '—';
                        @endphp
                        <tr>
                            <td>{{ $occurrence->datum?->format('d.m.Y') ?? '—' }}</td>
                            <td>{{ $timeLabel }}</td>
                            <td>{{ $locationLabel }}</td>
                            <td>
                                <div class="kk-occ-actions">
                                    <button type="button" class="kk-occ-icon" data-kk-occ-open="kk-occ-edit-{{ $occurrence->id }}" aria-label="Izmijeni održavanje">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('cultural-moderator-events.occurrences.destroy', [$entry, $occurrence]) }}" data-kk-draft-helper onsubmit="return confirm('Ukloniti ovo održavanje?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="kk-occ-icon kk-occ-icon-danger" aria-label="Ukloni održavanje">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="kk-occ-empty">Nijesu uneseni termini održavanja</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="kk-occ-toolbar">
            <button type="button" class="kk-occ-btn kk-occ-btn-primary" data-kk-occ-open="kk-occ-add">Dodaj termin</button>
            @if($entry->isDraft())
                <button type="button" class="kk-occ-btn kk-occ-btn-secondary" data-kk-gen-open="kk-occ-generate">Dodaj više termina</button>
            @endif
        </div>

        <dialog id="kk-occ-add" class="kk-modal kk-occ-dialog" aria-labelledby="kk-occ-add-title" @if($addingOccurrence && $errors->any()) data-kk-open @endif>
            <div class="kk-modal-panel kk-occ-dialog-panel">
                <div class="kk-modal-head kk-occ-dialog-head">
                    <h3 id="kk-occ-add-title">Dodaj termin</h3>
                    <button type="button" class="kk-modal-close kk-occ-btn kk-occ-btn-secondary" data-kk-dialog-close>Zatvori</button>
                </div>
                @if($addingOccurrence && $errors->any())
                    <ul class="kk-occ-error">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
                <form method="POST" action="{{ route('cultural-moderator-events.occurrences.store', $entry) }}" class="kk-modal-form" data-kk-draft-helper>
                    <div class="kk-modal-body grid grid-cols-1 md:grid-cols-2 gap-3">
                    @csrf
                    <input type="hidden" name="form_target" value="add">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Datum</label>
                        <input type="date" name="datum" value="{{ $addingOccurrence ? old('datum') : '' }}" required data-kk-expiry-date class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme od</label>
                        <input type="time" name="vrijeme_od" value="{{ $addingOccurrence ? old('vrijeme_od') : '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme do</label>
                        <input type="time" name="vrijeme_do" value="{{ $addingOccurrence ? old('vrijeme_do') : '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-7">
                            <input type="checkbox" name="cjelodnevno" value="1" @checked($addingOccurrence && old('cjelodnevno')) class="rounded border-gray-300">
                            Cjelodnevno
                        </label>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kataloška lokacija</label>
                        <select name="location_id" class="w-full rounded-md border-gray-300 shadow-sm">
                            <option value="">—</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" @selected($addingOccurrence && (string) old('location_id') === (string) $location->id)>{{ $location->naziv }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ručni naziv lokacije</label>
                        <input type="text" name="location_manual_name" value="{{ $addingOccurrence ? old('location_manual_name') : '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    </div>
                    <div class="kk-modal-actions">
                        <button type="submit" class="kk-occ-btn kk-occ-btn-primary">Dodaj termin</button>
                    </div>
                </form>
            </div>
        </dialog>

        @foreach($entry->occurrences as $occurrence)
            @php
                $isSubmittedEdit = $submittedOccurrenceForm === 'edit-'.$occurrence->id;
                $editDate = $isSubmittedEdit ? old('datum', $occurrence->datum?->format('Y-m-d')) : $occurrence->datum?->format('Y-m-d');
                $editFrom = $isSubmittedEdit
                    ? old('vrijeme_od', $occurrence->vrijeme_od ? \Illuminate\Support\Str::substr($occurrence->vrijeme_od, 0, 5) : '')
                    : ($occurrence->vrijeme_od ? \Illuminate\Support\Str::substr($occurrence->vrijeme_od, 0, 5) : '');
                $editTo = $isSubmittedEdit
                    ? old('vrijeme_do', $occurrence->vrijeme_do ? \Illuminate\Support\Str::substr($occurrence->vrijeme_do, 0, 5) : '')
                    : ($occurrence->vrijeme_do ? \Illuminate\Support\Str::substr($occurrence->vrijeme_do, 0, 5) : '');
                $editAllDay = $isSubmittedEdit ? old('cjelodnevno', $occurrence->cjelodnevno) : $occurrence->cjelodnevno;
                $editLocationId = $isSubmittedEdit ? old('location_id', $occurrence->location_id) : $occurrence->location_id;
                $editManual = $isSubmittedEdit ? old('location_manual_name', $occurrence->location_manual_name) : $occurrence->location_manual_name;
            @endphp
            <dialog id="kk-occ-edit-{{ $occurrence->id }}" class="kk-modal kk-occ-dialog" aria-labelledby="kk-occ-edit-title-{{ $occurrence->id }}" @if($isSubmittedEdit && $errors->any()) data-kk-open @endif>
                <div class="kk-modal-panel kk-occ-dialog-panel">
                    <div class="kk-modal-head kk-occ-dialog-head">
                        <h3 id="kk-occ-edit-title-{{ $occurrence->id }}">Izmjena termina</h3>
                        <button type="button" class="kk-modal-close kk-occ-btn kk-occ-btn-secondary" data-kk-dialog-close>Zatvori</button>
                    </div>
                    @if($isSubmittedEdit && $errors->any())
                        <ul class="kk-occ-error">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    @endif
                    <form method="POST" action="{{ route('cultural-moderator-events.occurrences.update', [$entry, $occurrence]) }}" class="kk-modal-form" data-kk-draft-helper>
                        <div class="kk-modal-body grid grid-cols-1 md:grid-cols-2 gap-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_target" value="edit-{{ $occurrence->id }}">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Datum</label>
                            <input type="date" name="datum" value="{{ $editDate }}" required data-kk-expiry-date class="w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme od</label>
                            <input type="time" name="vrijeme_od" value="{{ $editFrom }}" class="w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme do</label>
                            <input type="time" name="vrijeme_do" value="{{ $editTo }}" class="w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-7">
                                <input type="checkbox" name="cjelodnevno" value="1" @checked($editAllDay) class="rounded border-gray-300">
                                Cjelodnevno
                            </label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kataloška lokacija</label>
                            <select name="location_id" class="w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">—</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) $editLocationId === (string) $location->id)>
                                        {{ $location->naziv }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ručni naziv lokacije</label>
                            <input type="text" name="location_manual_name" value="{{ $editManual }}" class="w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        </div>
                        <div class="kk-modal-actions">
                            <button type="submit" class="kk-occ-btn kk-occ-btn-primary">Sačuvaj</button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endforeach

    </div>

    <div class="kk-edit-card bg-white rounded-lg border border-gray-200 p-6 mt-8">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Isticanje događaja</h2>
        @include('cultural-calendar.moderator-events.partials.featured-proposal', [
            'entry' => $entry,
            'showActions' => true,
            'showStatus' => true,
        ])
    </div>

    @php
        $canSubmit = app(\App\Services\CulturalEventDomain\OccurrenceExpiryGuard::class)->hasPublishableOccurrence($entry);
    @endphp
    <div class="kk-edit-card bg-white rounded-lg border border-gray-200 p-6 mt-8">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Upravljanje nacrtom</h2>
        @unless($canSubmit)
            <p class="text-sm text-red-700 mb-3">Za slanje na odobrenje dodajte najmanje jedan termin koji je u toku ili predstoji.</p>
        @endunless
        <div class="kk-draft-manage-actions">
            <div class="kk-draft-final-actions">
                <a href="{{ route('cultural-moderator-events.index') }}" class="kk-occ-btn kk-occ-btn-secondary">Nazad</a>
                <button type="submit" form="kk-draft-edit-form" class="kk-occ-btn kk-occ-btn-secondary" data-kk-draft-action-value="draft">Sačuvaj izmjene</button>
                <button type="submit" form="kk-draft-edit-form" class="kk-occ-btn kk-occ-btn-primary" data-kk-draft-action-value="submit" @disabled(! $canSubmit)>Pošalji na odobrenje</button>
            </div>
        </div>
    </div>
</div>
@include('cultural-calendar.partials.modal-standard-styles')
@if($entry->isDraft())
    @include('cultural-calendar.partials.occurrence-generator-modal', [
        'locations' => $locations,
        'previewUrl' => route('cultural-moderator-events.occurrences.generate', $entry),
        'confirmUrl' => route('cultural-moderator-events.occurrences.confirm', $entry),
        'generatorMode' => 'edit',
    ])
@endif
<style>
    .kk-edit-page.kk-shell { max-width: 960px; margin-left: auto; margin-right: auto; width: 100%; box-sizing: border-box; }
    .kk-edit-card { width: 100%; max-width: none; box-sizing: border-box; }
    .kk-occ-table-wrap { overflow-x: auto; }
    .kk-occ-table { width: 100%; min-width: 36rem; border-collapse: collapse; }
    .kk-occ-table th, .kk-occ-table td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
    .kk-occ-table th { font-size: .8rem; font-weight: 600; color: #6b7280; }
    .kk-occ-table td { font-size: .95rem; color: #111827; }
    .kk-occ-table th:last-child, .kk-occ-table td:last-child { text-align: right; }
    .kk-occ-empty { text-align: center; color: #6b7280; padding: 20px 12px; }
    .kk-occ-actions { display: flex; justify-content: flex-end; align-items: center; gap: 8px; }
    .kk-occ-actions form { margin: 0; }
    .kk-occ-icon {
        min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; color: #7a0f17; padding: 0; cursor: pointer;
    }
    .kk-occ-icon-danger { color: #991b1b; }
    .kk-occ-toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
    .kk-occ-btn { min-height: 44px; padding: 10px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .kk-occ-btn-primary { background: #b91c1c; color: #fff; border: 0; }
    .kk-occ-btn-secondary { background: #fff; color: #111827; border: 1px solid #d1d5db; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .kk-draft-manage-actions { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .kk-draft-final-actions { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-left: auto; }
    .kk-occ-error { margin: 0 0 12px; padding: 10px 12px 10px 28px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
    .kk-gen-host > div { margin-top: 0; padding-top: 0; border-top: 0; }
    .kk-gen-host > div > h3 { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    #kk-occ-generate .kk-gen-host button[type="submit"] { min-height: 44px; padding: 10px 16px; border-radius: 8px; font-weight: 600; background: #b91c1c; border: 0; }
    @media (max-width: 640px) {
        .kk-occ-btn { width: 100%; }
        .kk-occ-toolbar .kk-occ-btn { width: auto; }
        .kk-occ-dialog-head .kk-occ-btn { width: auto; }
        .kk-draft-manage-actions { flex-direction: column; align-items: stretch; }
        .kk-draft-final-actions { justify-content: stretch; margin-left: 0; }
        .kk-draft-final-actions .kk-occ-btn { width: 100%; }
    }
</style>
<script>
    document.querySelectorAll('[data-kk-occ-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById(button.getAttribute('data-kk-occ-open'));
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });
    document.querySelectorAll('.kk-occ-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.querySelectorAll('[data-kk-dialog-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialog.close();
            });
        });
        if (dialog.hasAttribute('data-kk-open') && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    });
</script>
@if($entry->isDraft())
    @include('cultural-calendar.partials.draft-edit-scripts', [
        'draftEditStashUrl' => route('cultural-moderator-events.draft-stash', $entry),
        'draftEditActionField' => 'moderator_action',
    ])
@endif
@include('cultural-calendar.partials.occurrence-expiry-ui')
@endsection
