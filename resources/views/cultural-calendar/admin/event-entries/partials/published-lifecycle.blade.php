{{-- Lifecycle / management akcije za Objavljen Događaj (ne ordinary content). --}}
@php
    $publishedVisualLayout = $publishedVisualLayout ?? true;
    $cardClass = $publishedVisualLayout
        ? 'kk-published-card bg-white rounded-lg border border-gray-200 p-6 mb-6'
        : 'bg-white rounded-lg border border-gray-200 p-6 max-w-3xl mb-6';
    $lastCardClass = $publishedVisualLayout
        ? 'kk-published-card bg-white rounded-lg border border-gray-200 p-6'
        : 'bg-white rounded-lg border border-gray-200 p-6 max-w-3xl';
@endphp
@if($entry->organizer_id === null)
    <div class="{{ $cardClass }}">
        <h2 class="text-lg font-semibold text-gray-900 mb-2">Poveži sa Organizatorom</h2>
        <p class="text-sm text-gray-600 mb-4">
            Povezivanje je jednokratno. Nakon uspjeha Organizator se ne može ukloniti niti zamijeniti kroz ovu akciju.
        </p>
        <form method="POST" action="{{ route('cultural-event-entries.link-organizer', $entry) }}" class="space-y-3">
            @csrf
            <div>
                <label for="link_organizer_id" class="block text-sm font-medium text-gray-700 mb-1">Organizator</label>
                <select id="link_organizer_id" name="organizer_id" required class="w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">— izaberite Aktivnog Organizatora —</option>
                    @foreach($activeOrganizers as $organizer)
                        <option value="{{ $organizer->id }}" @selected((string) old('organizer_id') === (string) $organizer->id)>
                            {{ $organizer->naziv }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 border border-indigo-400 rounded-md text-indigo-900 hover:bg-indigo-50 font-semibold">
                Poveži sa Organizatorom
            </button>
        </form>
    </div>
@endif

<div class="{{ $cardClass }}">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Upravljanje događajem</h2>
    <div class="mb-4">
        @include('cultural-calendar.partials.featured-status', ['entry' => $entry])
        <div class="kk-featured-actions">
            @if($entry->featured)
                <form method="POST" action="{{ route('cultural-event-entries.featured', $entry) }}">
                    @csrf
                    <input type="hidden" name="featured" value="0">
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-muted">
                        Ukloni isticanje
                    </button>
                </form>
            @elseif($entry->isQueuedForFeaturing())
                <form method="POST" action="{{ route('cultural-event-entries.featured-queue.remove', $entry) }}">
                    @csrf
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-muted">
                        Ukloni iz reda
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('cultural-event-entries.featured', $entry) }}">
                    @csrf
                    <input type="hidden" name="featured" value="1">
                    <button type="submit" class="kk-featured-action-btn kk-featured-action-primary">
                        Istakni
                    </button>
                </form>
            @endif
        </div>
        @include('cultural-calendar.admin.event-entries.partials.featured-proposal-decision', ['entry' => $entry])
    </div>

    <form method="POST" action="{{ route('cultural-event-entries.cancel', $entry) }}" class="space-y-3">
        @csrf
        <div class="{{ $publishedVisualLayout ? 'kk-published-field' : '' }}">
            <label for="cancellation_reason" class="block text-sm font-medium text-gray-700 mb-1">Razlog otkazivanja (opciono)</label>
            <textarea id="cancellation_reason" name="cancellation_reason" rows="3" class="w-full rounded-md border-gray-300 shadow-sm">{{ old('cancellation_reason') }}</textarea>
        </div>
        <button type="submit" class="px-4 py-2 border border-red-600 rounded-md text-red-800 hover:bg-red-50 font-semibold">
            Otkaži događaj
        </button>
    </form>
</div>

<div class="{{ $lastCardClass }}">
    <h2 class="text-lg font-semibold text-gray-900 mb-3">Održavanja</h2>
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
            <li class="{{ $publishedVisualLayout ? 'kk-published-occ' : 'border border-gray-100 rounded-md p-3' }}">
                @if($publishedVisualLayout)
                    <dl class="kk-published-occ-meta">
                        <div>
                            <dt>Datum</dt>
                            <dd>{{ $occurrence->datum?->format('d.m.Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Vrijeme</dt>
                            <dd>{{ $timeLabel }}</dd>
                        </div>
                        <div>
                            <dt>Lokacija</dt>
                            <dd>{{ $locationLabel }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd>{{ $occurrence->statusLabel() }}</dd>
                        </div>
                    </dl>
                @else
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
                @endif
                @if($occurrence->isPlanned())
                    @include('cultural-calendar.partials.occurrence-planned-actions', [
                        'occurrence' => $occurrence,
                        'postponeAction' => route('cultural-event-entries.occurrences.postpone', [$entry, $occurrence]),
                        'cancelAction' => route('cultural-event-entries.occurrences.cancel', [$entry, $occurrence]),
                        'reasonFieldId' => 'occ-postponement_reason-'.$occurrence->id,
                        'cancelFieldId' => 'occ-cancellation_reason-'.$occurrence->id,
                        'datumValue' => $datumValue,
                        'datumLabel' => $datumLabel,
                        'timeFrom' => $timeFrom,
                        'timeTo' => $timeTo,
                        'timeLabel' => $timeLabel,
                        'locationLabel' => $locationLabel,
                    ])
                @else
                <div class="{{ $publishedVisualLayout ? ($occurrence->isPostponed() ? 'kk-published-actions kk-published-actions-stack' : 'kk-published-actions') : 'flex flex-wrap gap-3 items-start' }}">
                    @if($occurrence->isPostponed())
                        <button type="button"
                                class="px-3 py-1.5 border border-green-600 rounded-md text-green-800 hover:bg-green-50"
                                data-kk-postpone-open
                                data-kk-mode="resume"
                                data-kk-action="{{ route('cultural-event-entries.occurrences.resume', [$entry, $occurrence]) }}"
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
                        <form method="POST" action="{{ route('cultural-event-entries.occurrences.cancel', [$entry, $occurrence]) }}"
                              class="{{ $publishedVisualLayout ? 'kk-published-action kk-published-action-cancel' : 'space-y-2 border border-red-100 rounded-md p-2 bg-red-50/40 min-w-[14rem]' }}">
                            @csrf
                            <div class="{{ $publishedVisualLayout ? 'kk-published-field' : '' }}">
                                <label for="occ-cancellation_reason-postponed-{{ $occurrence->id }}" class="block text-xs font-medium text-gray-700 mb-1">
                                    Razlog otkazivanja (opciono)
                                </label>
                                <textarea id="occ-cancellation_reason-postponed-{{ $occurrence->id }}" name="cancellation_reason" rows="2"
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
