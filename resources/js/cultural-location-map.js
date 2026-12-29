import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '../css/cultural-location-map.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

function parseNumber(value) {
    if (value === null || value === undefined || String(value).trim() === '') {
        return null;
    }

    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed : null;
}

function formatCoordinate(value) {
    return Number(value).toFixed(7);
}

document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('kk-location-map');
    if (!mapElement) {
        return;
    }

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const clearInput = document.getElementById('clear_coordinates');
    const statusElement = document.getElementById('kk-location-map-status');
    const readoutElement = document.getElementById('kk-location-coordinate-readout');

    const showUnavailable = () => {
        mapElement.classList.add('is-unavailable');
        if (!mapElement.querySelector('.leaflet-container') && mapElement.childElementCount === 0) {
            mapElement.textContent = 'Mapa nije dostupna.';
        }
        if (statusElement) {
            statusElement.hidden = false;
        }
    };

    const updateReadout = () => {
        if (!readoutElement) {
            return;
        }

        const lat = parseNumber(latitudeInput?.value);
        const lng = parseNumber(longitudeInput?.value);
        readoutElement.textContent = lat !== null && lng !== null
            ? `Sačuvane koordinate: ${formatCoordinate(lat)}, ${formatCoordinate(lng)}`
            : 'Koordinate nijesu postavljene.';
    };

    const setCoordinates = (lat, lng) => {
        if (latitudeInput) {
            latitudeInput.value = formatCoordinate(lat);
        }
        if (longitudeInput) {
            longitudeInput.value = formatCoordinate(lng);
        }
        if (clearInput) {
            clearInput.value = '0';
        }
        updateReadout();
    };

    try {
        if (typeof L === 'undefined' || typeof L.map !== 'function') {
            showUnavailable();
            return;
        }

        const defaultLat = parseNumber(mapElement.dataset.defaultLat) ?? 42.4247;
        const defaultLng = parseNumber(mapElement.dataset.defaultLng) ?? 18.7712;
        const defaultZoom = parseNumber(mapElement.dataset.defaultZoom) ?? 14;
        const savedLat = parseNumber(mapElement.dataset.latitude);
        const savedLng = parseNumber(mapElement.dataset.longitude);
        const hasSavedPair = savedLat !== null && savedLng !== null && clearInput?.value !== '1';

        const map = L.map(mapElement, {
            scrollWheelZoom: true,
        }).setView(
            hasSavedPair ? [savedLat, savedLng] : [defaultLat, defaultLng],
            hasSavedPair ? Math.max(defaultZoom, 16) : defaultZoom
        );

        window.kkLocationMap = map;

        const tiles = L.tileLayer(mapElement.dataset.tileUrl, {
            maxZoom: parseNumber(mapElement.dataset.maxZoom) ?? 19,
            attribution: mapElement.dataset.attribution || '',
        });

        let tileErrors = 0;
        tiles.on('tileerror', () => {
            tileErrors += 1;
            if (tileErrors >= 3) {
                showUnavailable();
            }
        });
        tiles.addTo(map);

        const placeMarker = (lat, lng) => {
            if (window.kkLocationMapMarker) {
                window.kkLocationMapMarker.setLatLng([lat, lng]);
            } else {
                window.kkLocationMapMarker = L.marker([lat, lng], { draggable: true }).addTo(map);
                window.kkLocationMapMarker.on('dragend', () => {
                    const position = window.kkLocationMapMarker.getLatLng();
                    setCoordinates(position.lat, position.lng);
                });
            }
            setCoordinates(lat, lng);
        };

        if (hasSavedPair) {
            placeMarker(savedLat, savedLng);
        } else {
            updateReadout();
        }

        map.on('click', (event) => {
            placeMarker(event.latlng.lat, event.latlng.lng);
        });

        setTimeout(() => map.invalidateSize(), 50);
    } catch (error) {
        showUnavailable();
    }
});
