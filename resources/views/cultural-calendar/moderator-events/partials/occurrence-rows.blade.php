@php
    $locations = $locations ?? collect();
    $submittedRows = old('occurrences');
    if (! is_array($submittedRows)) {
        $submittedRows = [[
            'datum' => $prefillDatum ?? '',
            'vrijeme_od' => '',
            'vrijeme_do' => '',
            'cjelodnevno' => false,
            'location_id' => '',
            'location_manual_name' => '',
        ]];
    }
@endphp

<div class="mt-8 border-t border-gray-200 pt-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-1">Održavanja</h2>
    <p class="text-sm text-gray-600 mb-4">Nacrt može da se sačuva bez održavanja. Datum iz kalendara popunjava prvi red i može da se izmijeni.</p>

    <div id="occurrence-rows" class="space-y-4">
        @foreach($submittedRows as $index => $row)
            @php
                $row = is_array($row) ? $row : [];
            @endphp
            <div class="border border-gray-200 rounded-md p-3 grid grid-cols-1 md:grid-cols-2 gap-3" data-occurrence-row data-occurrence-index="{{ $index }}">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Datum</label>
                    <input type="date" name="occurrences[{{ $index }}][datum]" value="{{ $row['datum'] ?? '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme od</label>
                    <input type="time" name="occurrences[{{ $index }}][vrijeme_od]" value="{{ $row['vrijeme_od'] ?? '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme do</label>
                    <input type="time" name="occurrences[{{ $index }}][vrijeme_do]" value="{{ $row['vrijeme_do'] ?? '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-7">
                        <input type="checkbox" name="occurrences[{{ $index }}][cjelodnevno]" value="1" @checked(!empty($row['cjelodnevno'])) class="rounded border-gray-300">
                        Cjelodnevno
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kataloška lokacija</label>
                    <select name="occurrences[{{ $index }}][location_id]" class="w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">—</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) ($row['location_id'] ?? '') === (string) $location->id)>{{ $location->naziv }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ručni naziv lokacije</label>
                    <input type="text" name="occurrences[{{ $index }}][location_manual_name]" value="{{ $row['location_manual_name'] ?? '' }}" class="w-full rounded-md border-gray-300 shadow-sm">
                </div>
                <div class="md:col-span-2 flex justify-end">
                    <button type="button" data-remove-occurrence class="px-3 py-1.5 border border-red-300 rounded-md text-red-700">Ukloni</button>
                </div>
                @error('occurrences.'.$index.'.datum')
                    <p data-occurrence-error class="md:col-span-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </div>

    <template id="occurrence-row-template">
        <div class="border border-gray-200 rounded-md p-3 grid grid-cols-1 md:grid-cols-2 gap-3" data-occurrence-row data-occurrence-index="0">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Datum</label>
                <input type="date" name="occurrences[0][datum]" value="" class="w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme od</label>
                <input type="time" name="occurrences[0][vrijeme_od]" value="" class="w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Vrijeme do</label>
                <input type="time" name="occurrences[0][vrijeme_do]" value="" class="w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-7">
                    <input type="checkbox" name="occurrences[0][cjelodnevno]" value="1" class="rounded border-gray-300">
                    Cjelodnevno
                </label>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kataloška lokacija</label>
                <select name="occurrences[0][location_id]" class="w-full rounded-md border-gray-300 shadow-sm">
                    <option value="">—</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->naziv }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Ručni naziv lokacije</label>
                <input type="text" name="occurrences[0][location_manual_name]" value="" class="w-full rounded-md border-gray-300 shadow-sm">
            </div>
            <div class="md:col-span-2 flex justify-end">
                <button type="button" data-remove-occurrence class="px-3 py-1.5 border border-red-300 rounded-md text-red-700">Ukloni</button>
            </div>
        </div>
    </template>

    <button type="button" id="add-occurrence-row" class="mt-4 px-3 py-1.5 border border-gray-300 rounded-md">Dodaj održavanje</button>
</div>
