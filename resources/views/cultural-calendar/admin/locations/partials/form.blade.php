@php
    $location = $location ?? null;
    $map = $map ?? config('cultural_map');
    $clearCoordinates = (string) old('clear_coordinates', '0') === '1';
    $latitudeValue = $clearCoordinates ? '' : old('latitude', $location->latitude ?? '');
    $longitudeValue = $clearCoordinates ? '' : old('longitude', $location->longitude ?? '');
@endphp

<div class="space-y-4">
    <div>
        <label for="naziv" class="block text-sm font-medium text-gray-700 mb-1">Naziv</label>
        <input
            type="text"
            id="naziv"
            name="naziv"
            value="{{ old('naziv', $location->naziv ?? '') }}"
            required
            maxlength="255"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-red-700 focus:ring-red-700"
        >
        @error('naziv')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="opis" class="block text-sm font-medium text-gray-700 mb-1">Opis (opciono)</label>
        <textarea
            id="opis"
            name="opis"
            rows="4"
            maxlength="5000"
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-red-700 focus:ring-red-700"
        >{{ old('opis', $location->opis ?? '') }}</textarea>
        @error('opis')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
        <select
            id="status"
            name="status"
            required
            class="w-full rounded-md border-gray-300 shadow-sm focus:border-red-700 focus:ring-red-700"
        >
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $location->status ?? \App\Models\CulturalLocation::STATUS_ACTIVE) === $status)>
                    {{ $statusLabels[$status] ?? $status }}
                </option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="kk-location-map-panel">
        <div class="kk-location-map-heading">
            <div>
                <p class="kk-location-map-title">Geografske koordinate (opciono)</p>
                <p class="kk-location-map-help">Kliknite na mapu da postavite marker. Marker se može pomjeriti. Koordinate se uklanjaju samo eksplicitnom akcijom.</p>
            </div>
            <button type="button" id="kk-location-clear-coordinates" class="kk-location-map-clear">
                Ukloni koordinate
            </button>
        </div>

        <div
            id="kk-location-map"
            class="kk-location-map"
            data-kk-location-map="1"
            data-tile-url="{{ $map['tile_url'] }}"
            data-attribution="{{ $map['attribution'] }}"
            data-max-zoom="{{ $map['max_zoom'] }}"
            data-default-lat="{{ $map['default_lat'] }}"
            data-default-lng="{{ $map['default_lng'] }}"
            data-default-zoom="{{ $map['default_zoom'] }}"
            data-latitude="{{ $latitudeValue }}"
            data-longitude="{{ $longitudeValue }}"
            role="region"
            aria-label="Mapa lokacije"
        ></div>

        <p id="kk-location-map-status" class="kk-location-map-status" hidden>
            Mapa trenutno nije dostupna. Ostala polja forme mogu se sačuvati. Postojeće koordinate ostaju, osim ako ih eksplicitno uklonite.
        </p>

        <p id="kk-location-coordinate-readout" class="kk-location-coordinate-readout">
            @if($latitudeValue !== '' && $latitudeValue !== null && $longitudeValue !== '' && $longitudeValue !== null)
                Sačuvane koordinate: {{ $latitudeValue }}, {{ $longitudeValue }}
            @else
                Koordinate nijesu postavljene.
            @endif
        </p>

        <input type="hidden" id="latitude" name="latitude" value="{{ $latitudeValue }}">
        <input type="hidden" id="longitude" name="longitude" value="{{ $longitudeValue }}">
        <input type="hidden" id="clear_coordinates" name="clear_coordinates" value="{{ $clearCoordinates ? '1' : '0' }}">

        @error('latitude')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('longitude')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('clear_coordinates')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<script>
    (function () {
        var clearButton = document.getElementById('kk-location-clear-coordinates');
        var latitudeInput = document.getElementById('latitude');
        var longitudeInput = document.getElementById('longitude');
        var clearInput = document.getElementById('clear_coordinates');
        var readoutElement = document.getElementById('kk-location-coordinate-readout');
        if (!clearButton || !latitudeInput || !longitudeInput || !clearInput) {
            return;
        }
        clearButton.addEventListener('click', function () {
            latitudeInput.value = '';
            longitudeInput.value = '';
            clearInput.value = '1';
            if (readoutElement) {
                readoutElement.textContent = 'Koordinate nijesu postavljene.';
            }
            if (window.kkLocationMapMarker && window.kkLocationMap) {
                window.kkLocationMap.removeLayer(window.kkLocationMapMarker);
                window.kkLocationMapMarker = null;
            }
        });
    })();
</script>
