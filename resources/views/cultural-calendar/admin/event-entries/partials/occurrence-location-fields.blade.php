@php
    $locationSelectValue = (string) ($locationSelectValue ?? '');
    $manualValue = (string) ($manualValue ?? '');
    $historicalLocation = $historicalLocation ?? null;
    $manualSelected = $locationSelectValue === 'manual' || ($locationSelectValue === '' && $manualValue !== '');
@endphp
<div class="md:col-span-2">
    <label class="block text-sm font-medium text-gray-700 mb-1">Lokacija</label>
    <select data-kk-location-select class="w-full rounded-md border-gray-300 shadow-sm">
        <option value="">—</option>
        @foreach($locations as $location)
            <option value="{{ $location->id }}" @selected(! $manualSelected && $locationSelectValue === (string) $location->id)>{{ $location->naziv }}</option>
        @endforeach
        @if($historicalLocation && ! $locations->contains('id', $historicalLocation->id))
            <option value="{{ $historicalLocation->id }}" @selected(! $manualSelected && $locationSelectValue === (string) $historicalLocation->id)>{{ $historicalLocation->naziv }} (istorijska)</option>
        @endif
        <option value="manual" @selected($manualSelected)>Druga lokacija</option>
    </select>
    <input type="hidden" name="location_id" value="{{ $manualSelected ? '' : $locationSelectValue }}" data-kk-location-id>
</div>
<div class="md:col-span-2" data-kk-manual-wrap @if(! $manualSelected) hidden @endif>
    <label class="block text-sm font-medium text-gray-700 mb-1">Ručni naziv lokacije</label>
    <input type="text" name="location_manual_name" value="{{ $manualSelected ? $manualValue : '' }}" data-kk-location-manual class="w-full rounded-md border-gray-300 shadow-sm">
</div>
