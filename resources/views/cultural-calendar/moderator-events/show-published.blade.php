@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Objavljen događaj</h1>
            <p class="text-sm text-gray-600 mt-1 mb-0">{{ $activeOrganizer?->naziv }} · {{ $entry->statusLabel() }} · ID {{ $entry->id }}</p>
        </div>
        <a href="{{ route('cultural-moderator-events.index') }}" class="px-3 py-1.5 border border-gray-300 rounded-md">Nazad</a>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-3xl mb-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Pregled (zaključano)</h2>
        <dl class="grid grid-cols-1 gap-3 text-sm">
            <div>
                <dt class="text-gray-500">Naslov</dt>
                <dd class="font-medium">{{ $entry->naslov ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Opis</dt>
                <dd class="whitespace-pre-wrap">{{ $entry->opis ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Kategorija</dt>
                <dd>{{ $entry->category?->naziv ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Naslovni medij</dt>
                <dd>{{ $entry->coverMedia?->naziv ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Oznake</dt>
                <dd>
                    @if($entry->tags->isEmpty())
                        —
                    @else
                        {{ $entry->tags->pluck('naziv')->join(', ') }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Status</dt>
                <dd>{{ $entry->statusLabel() }}</dd>
            </div>
        </dl>
        <div class="mt-4">
            @include('cultural-calendar.moderator-events.partials.featured-proposal', [
                'entry' => $entry,
                'showActions' => false,
                'showStatus' => true,
            ])
        </div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-3xl mb-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Prijedlog izmjene</h2>
        @if($activeProposal)
            <p class="text-sm text-gray-700 mb-3">
                Aktivan prijedlog: <strong>{{ $activeProposal->statusLabel() }}</strong> · ID {{ $activeProposal->id }}
            </p>
            <a href="{{ route('cultural-moderator-proposals.edit', $activeProposal) }}"
               style="display:inline-block; background:#b91c1c; color:#fff; text-decoration:none; padding:10px 14px; border-radius:8px; font-weight:600;">
                Otvori prijedlog
            </a>
        @else
            <form method="POST" action="{{ route('cultural-moderator-proposals.store', $entry) }}">
                @csrf
                <button type="submit" style="background:#b91c1c; color:#fff; padding:10px 16px; border-radius:8px; font-weight:600; border:0;">
                    Pokreni prijedlog izmjene
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-lg border border-red-200 p-6 max-w-3xl mb-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-2">Otkaži Događaj</h2>
        <p class="text-sm text-gray-600 mb-4">
            Otkazivanje je nepovratno u smislu ponovne objave: status Otkazan ne može se vratiti u Objavljen.
            Isti kulturni program kasnije zahtijeva novi događaj.
        </p>
        <form
            method="POST"
            action="{{ route('cultural-moderator-events.cancel', $entry) }}"
            class="space-y-3"
            onsubmit="return confirm('Otkazati ovaj događaj? Otkazan se ne može ponovo objaviti.');"
        >
            @csrf
            <div>
                <label for="cancellation_reason" class="block text-sm font-medium text-gray-700 mb-1">Razlog otkazivanja (opciono)</label>
                <textarea
                    id="cancellation_reason"
                    name="cancellation_reason"
                    rows="3"
                    class="w-full rounded-md border-gray-300 shadow-sm"
                >{{ old('cancellation_reason') }}</textarea>
                @error('cancellation_reason')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="px-4 py-2 border border-red-600 rounded-md text-red-800 hover:bg-red-50 font-semibold">
                Otkaži događaj
            </button>
        </form>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-3xl">
        <h2 class="text-lg font-semibold mb-3">Održavanja</h2>
        <ul class="space-y-4 text-sm">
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
                    $locationLabel = $occurrence->location?->naziv ?? $occurrence->location_manual_name ?? 'bez lokacije';
                    $datumValue = $occurrence->datum?->toDateString() ?? '';
                    $datumLabel = $occurrence->datum?->format('d.m.Y') ?? '—';
                @endphp
                <li class="border border-gray-100 rounded-md p-3">
                    <div class="text-gray-900 mb-2">
                        {{ $occurrence->datum?->format('d.m.Y') }}
                        @if($occurrence->cjelodnevno)
                            · cjelodnevno
                        @elseif($occurrence->vrijeme_od)
                            · {{ \Illuminate\Support\Str::substr($occurrence->vrijeme_od, 0, 5) }}
                            @if($occurrence->vrijeme_do)
                                – {{ \Illuminate\Support\Str::substr($occurrence->vrijeme_do, 0, 5) }}
                            @endif
                        @endif
                        · {{ $locationLabel }}
                        · <strong>{{ $occurrence->statusLabel() }}</strong>
                    </div>
                    @if($occurrence->isPlanned())
                        @include('cultural-calendar.partials.occurrence-planned-actions', [
                            'occurrence' => $occurrence,
                            'postponeAction' => route('cultural-moderator-events.occurrences.postpone', [$entry, $occurrence]),
                            'cancelAction' => route('cultural-moderator-events.occurrences.cancel', [$entry, $occurrence]),
                            'reasonFieldId' => 'mod-occ-postponement_reason-'.$occurrence->id,
                            'cancelFieldId' => 'mod-occ-cancellation_reason-'.$occurrence->id,
                            'datumValue' => $datumValue,
                            'datumLabel' => $datumLabel,
                            'timeFrom' => $timeFrom,
                            'timeTo' => $timeTo,
                            'timeLabel' => $timeLabel,
                            'locationLabel' => $locationLabel,
                        ])
                    @else
                    <div class="flex flex-wrap gap-3 items-start">
                        @if($occurrence->isPostponed())
                            <button type="button"
                                    class="px-3 py-1.5 border border-green-600 rounded-md text-green-800 hover:bg-green-50"
                                    data-kk-postpone-open
                                    data-kk-mode="resume"
                                    data-kk-action="{{ route('cultural-moderator-events.occurrences.resume', [$entry, $occurrence]) }}"
                                    data-status="{{ $occurrence->status }}"
                                    data-datum="{{ $datumValue }}"
                                    data-datum-label="{{ $datumLabel }}"
                                    data-vrijeme-od="{{ $timeFrom }}"
                                    data-vrijeme-do="{{ $timeTo }}"
                                    data-vrijeme-label="{{ $timeLabel }}"
                                    data-cjelodnevno="{{ $occurrence->cjelodnevno ? '1' : '0' }}"
                                    data-location-id="{{ $occurrence->location_id ?? '' }}"
                                    data-location-manual="{{ $occurrence->location_manual_name ?? '' }}"
                                    data-lifecycle-version="{{ (int) ($occurrence->lifecycle_version ?? 0) }}"
                                    data-lokacija-label="{{ $locationLabel }}">
                                Odredi novi termin
                            </button>
                            <form method="POST" action="{{ route('cultural-moderator-events.occurrences.cancel', [$entry, $occurrence]) }}"
                                  class="space-y-2 border border-red-100 rounded-md p-2 bg-red-50/40 min-w-[14rem]">
                                @csrf
                                <div>
                                    <label for="mod-occ-cancellation_reason-postponed-{{ $occurrence->id }}" class="block text-xs font-medium text-gray-700 mb-1">
                                        Razlog otkazivanja (opciono)
                                    </label>
                                    <textarea id="mod-occ-cancellation_reason-postponed-{{ $occurrence->id }}" name="cancellation_reason" rows="2"
                                              class="w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('cancellation_reason') }}</textarea>
                                </div>
                                <button type="submit" class="px-3 py-1.5 border border-red-300 rounded-md text-red-700 hover:bg-red-50">
                                    Otkaži održavanje
                                </button>
                            </form>
                        @endif
                    </div>
                    @endif
                </li>
            @empty
                <li class="text-gray-500">Nema održavanja.</li>
            @endforelse
        </ul>
    </div>
</div>
@include('cultural-calendar.partials.occurrence-postpone-modal', [
    'locations' => $locations ?? collect(),
])
@include('cultural-calendar.partials.occurrence-lifecycle-action-styles')
@include('cultural-calendar.partials.occurrence-expiry-ui')
@endsection
