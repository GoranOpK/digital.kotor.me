@php
    $locations = $locations ?? collect();
    $submittedRows = old('occurrences');
    if (! is_array($submittedRows)) {
        $submittedRows = [];
    }
    $locationNames = $locations->mapWithKeys(fn ($location) => [(string) $location->id => $location->naziv])->all();
    $normalizedRows = [];
    foreach ($submittedRows as $row) {
        if (! is_array($row)) {
            continue;
        }
        $normalizedRows[] = [
            'datum' => (string) ($row['datum'] ?? ''),
            'vrijeme_od' => (string) ($row['vrijeme_od'] ?? ''),
            'vrijeme_do' => (string) ($row['vrijeme_do'] ?? ''),
            'cjelodnevno' => ! empty($row['cjelodnevno']),
            'location_id' => (string) ($row['location_id'] ?? ''),
            'location_manual_name' => (string) ($row['location_manual_name'] ?? ''),
        ];
    }
    $occurrenceCount = count($normalizedRows);
@endphp

<div class="mt-8 border-t border-gray-200 pt-6" id="occurrence-rows" data-kk-prefill-datum="{{ $prefillDatum ?? '' }}">
    <h2 class="text-lg font-semibold text-gray-900 mb-2" data-kk-occ-count>Vrijeme održavanja ({{ $occurrenceCount }})</h2>

    <p class="kk-occ-empty" data-kk-occ-empty{{ $occurrenceCount > 0 ? ' hidden' : '' }}>Nijesu uneseni termini održavanja</p>

    <div class="kk-occ-table-wrap" data-kk-occ-table{{ $occurrenceCount === 0 ? ' hidden' : '' }}>
        <table class="kk-occ-table">
            <thead>
                <tr>
                    <th scope="col">Datum</th>
                    <th scope="col">Vrijeme</th>
                    <th scope="col">Lokacija</th>
                    <th scope="col">Akcije</th>
                </tr>
            </thead>
            <tbody data-kk-occ-body>
                @foreach($normalizedRows as $index => $row)
                    @php
                        $timeFrom = \Illuminate\Support\Str::substr($row['vrijeme_od'], 0, 5);
                        $timeTo = \Illuminate\Support\Str::substr($row['vrijeme_do'], 0, 5);
                        if ($row['cjelodnevno']) {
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
                        $locationLabel = $row['location_manual_name'] !== ''
                            ? $row['location_manual_name']
                            : ($locationNames[$row['location_id']] ?? '—');
                        $dateLabel = '—';
                        if ($row['datum'] !== '') {
                            try {
                                $dateLabel = \Illuminate\Support\Carbon::parse($row['datum'])->format('d.m.Y');
                            } catch (\Throwable) {
                                $dateLabel = $row['datum'];
                            }
                        }
                    @endphp
                    <tr data-occurrence-row data-occurrence-index="{{ $index }}">
                        <td>
                            <span data-occ-date-label>{{ $dateLabel }}</span>
                            <input type="hidden" name="occurrences[{{ $index }}][datum]" value="{{ $row['datum'] }}" data-occ-datum>
                            <input type="hidden" name="occurrences[{{ $index }}][vrijeme_od]" value="{{ $timeFrom }}" data-occ-from>
                            <input type="hidden" name="occurrences[{{ $index }}][vrijeme_do]" value="{{ $timeTo }}" data-occ-to>
                            <input type="hidden" name="occurrences[{{ $index }}][cjelodnevno]" value="{{ $row['cjelodnevno'] ? '1' : '0' }}" data-occ-allday>
                            <input type="hidden" name="occurrences[{{ $index }}][location_id]" value="{{ $row['location_id'] }}" data-occ-location>
                            <input type="hidden" name="occurrences[{{ $index }}][location_manual_name]" value="{{ $row['location_manual_name'] }}" data-occ-manual>
                        </td>
                        <td>{{ $timeLabel }}</td>
                        <td>{{ $locationLabel }}</td>
                        <td>
                            <div class="kk-occ-actions">
                                <button type="button" class="kk-occ-icon" data-kk-occ-edit aria-label="Izmijeni održavanje">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </button>
                                <button type="button" class="kk-occ-icon kk-occ-icon-danger" data-kk-occ-remove aria-label="Ukloni održavanje">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @error('occurrences.'.$index.'.datum')
                        <tr data-occurrence-error>
                            <td colspan="4" class="text-sm text-red-600">{{ $message }}</td>
                        </tr>
                    @enderror
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="kk-occ-toolbar">
        <button type="button" class="kk-occ-btn kk-occ-btn-primary" data-kk-occ-add>Dodaj termin</button>
        <button type="button" class="kk-occ-btn kk-occ-btn-primary" data-kk-gen-open="kk-occ-generate">Dodaj više termina</button>
    </div>
    <div data-kk-confirmed-schedule>
        @if(old('schedule_confirmed'))
            <input type="hidden" name="schedule_confirmed" value="1">
        @endif
    </div>
</div>
