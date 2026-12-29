@php
    $locations = $locations ?? collect();
    $postponeRoute = $postponeRoute ?? 'cultural-event-entries.occurrences.postpone';
    $resumeRoute = $resumeRoute ?? 'cultural-event-entries.occurrences.resume';
@endphp
@include('cultural-calendar.partials.modal-standard-styles')
<dialog id="kk-postpone-dialog" class="kk-modal kk-occ-dialog" aria-labelledby="kk-postpone-title">
    <div class="kk-modal-panel kk-occ-dialog-panel">
        <div class="kk-modal-head kk-occ-dialog-head">
            <h3 id="kk-postpone-title">Odgodi održavanje</h3>
            <button type="button" class="kk-modal-close kk-occ-btn kk-occ-btn-secondary" data-kk-postpone-close>Nazad</button>
        </div>
        <form method="POST" id="kk-postpone-form" class="kk-modal-form" data-kk-postpone-form>
            @csrf
            <input type="hidden" name="expected_status" data-kk-expected-status>
            <input type="hidden" name="expected_datum" data-kk-expected-datum>
            <input type="hidden" name="expected_vrijeme_od" data-kk-expected-vrijeme-od>
            <input type="hidden" name="expected_vrijeme_do" data-kk-expected-vrijeme-do>
            <input type="hidden" name="expected_cjelodnevno" data-kk-expected-cjelodnevno>
            <input type="hidden" name="expected_location_id" data-kk-expected-location-id>
            <input type="hidden" name="expected_location_manual_name" data-kk-expected-location-manual>
            <input type="hidden" name="expected_lifecycle_version" data-kk-expected-lifecycle-version>
            <input type="hidden" name="set_new_termin" value="0" data-kk-set-new-termin>

            <div class="kk-modal-body">
            <dl class="kk-postpone-current">
                <div>
                    <dt>Datum</dt>
                    <dd data-kk-current-datum>—</dd>
                </div>
                <div>
                    <dt>Vrijeme</dt>
                    <dd data-kk-current-vrijeme>—</dd>
                </div>
                <div>
                    <dt>Lokacija</dt>
                    <dd data-kk-current-lokacija>—</dd>
                </div>
            </dl>

            <div data-kk-reason-wrap>
                <label for="kk-postpone-reason" class="block text-sm font-medium text-gray-700 mb-1">Razlog odgađanja (opciono)</label>
                <textarea id="kk-postpone-reason" name="postponement_reason" rows="3" class="w-full rounded-md border-gray-300 shadow-sm">{{ old('postponement_reason') }}</textarea>
            </div>

            <label class="kk-postpone-check" data-kk-new-termin-toggle-wrap>
                <input type="checkbox" value="1" data-kk-new-termin-toggle>
                Odredi novi termin
            </label>

            <div data-kk-new-termin-fields hidden>
                <div class="kk-postpone-grid">
                    <div>
                        <label for="kk-postpone-datum" class="block text-sm font-medium text-gray-700 mb-1">Novi datum</label>
                        <input id="kk-postpone-datum" type="date" name="datum" data-kk-expiry-date class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="kk-postpone-check">
                            <input type="checkbox" name="cjelodnevno" value="1" data-kk-cjelodnevno>
                            Cjelodnevno održavanje
                        </label>
                    </div>
                    <div>
                        <label for="kk-postpone-vrijeme-od" class="block text-sm font-medium text-gray-700 mb-1">Vrijeme od</label>
                        <input id="kk-postpone-vrijeme-od" type="time" name="vrijeme_od" data-kk-vrijeme-od class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label for="kk-postpone-vrijeme-do" class="block text-sm font-medium text-gray-700 mb-1">Vrijeme do</label>
                        <input id="kk-postpone-vrijeme-do" type="time" name="vrijeme_do" data-kk-vrijeme-do class="w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                </div>
                @include('cultural-calendar.admin.event-entries.partials.occurrence-location-fields', [
                    'locations' => $locations,
                    'locationSelectValue' => '',
                    'manualValue' => '',
                ])
            </div>
            </div>

            <div class="kk-modal-actions kk-postpone-actions">
                <button type="submit" class="kk-occ-btn kk-occ-btn-primary" data-kk-postpone-submit>Potvrdi odgađanje</button>
            </div>
        </form>
    </div>
</dialog>
<style>
    .kk-occ-btn { min-height: 44px; padding: 10px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .kk-occ-btn-primary { background: #b91c1c; color: #fff; border: 0; }
    .kk-occ-btn-secondary { background: #fff; color: #111827; border: 1px solid #d1d5db; }
    .kk-postpone-current { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0 0 16px; }
    .kk-postpone-current dt { font-size: .8rem; font-weight: 600; color: #6b7280; margin: 0 0 4px; }
    .kk-postpone-current dd { margin: 0; color: #111827; }
    .kk-postpone-check { display: inline-flex; align-items: center; gap: 8px; margin: 12px 0; }
    .kk-postpone-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
    [data-kk-new-termin-fields][hidden],
    [data-kk-reason-wrap][hidden],
    [data-kk-manual-wrap][hidden] { display: none !important; }
    @media (max-width: 640px) {
        .kk-postpone-current,
        .kk-postpone-grid { grid-template-columns: 1fr; }
    }
</style>
<script>
(function () {
    var dialog = document.getElementById('kk-postpone-dialog');
    if (!dialog) return;
    var form = dialog.querySelector('[data-kk-postpone-form]');
    var title = document.getElementById('kk-postpone-title');
    var reasonWrap = dialog.querySelector('[data-kk-reason-wrap]');
    var toggleWrap = dialog.querySelector('[data-kk-new-termin-toggle-wrap]');
    var toggle = dialog.querySelector('[data-kk-new-termin-toggle]');
    var fields = dialog.querySelector('[data-kk-new-termin-fields]');
    var setNew = dialog.querySelector('[data-kk-set-new-termin]');
    var submit = dialog.querySelector('[data-kk-postpone-submit]');
    var allDay = dialog.querySelector('[data-kk-cjelodnevno]');
    var timeFrom = dialog.querySelector('[data-kk-vrijeme-od]');
    var timeTo = dialog.querySelector('[data-kk-vrijeme-do]');
    var locationSelect = dialog.querySelector('[data-kk-location-select]');
    var locationId = dialog.querySelector('[data-kk-location-id]');
    var manualWrap = dialog.querySelector('[data-kk-manual-wrap]');
    var manualInput = dialog.querySelector('[data-kk-location-manual]');
    function setNewTerminEnabled(enabled) {
        if (!fields) return;
        fields.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.disabled = !enabled;
        });
        if (enabled) {
            syncTimes();
            syncLocation();
        }
    }

    function syncLocation() {
        if (!locationSelect) return;
        var manual = locationSelect.value === 'manual';
        if (locationId) locationId.value = manual ? '' : locationSelect.value;
        if (manualWrap) manualWrap.hidden = !manual;
        if (!manual && manualInput) manualInput.value = '';
    }

    function syncTimes() {
        var disabled = !!(allDay && allDay.checked);
        if (timeFrom) { timeFrom.disabled = disabled || timeFrom.disabled && fields && fields.hidden; if (disabled) timeFrom.value = ''; }
        if (timeTo) { timeTo.disabled = disabled || timeTo.disabled && fields && fields.hidden; if (disabled) timeTo.value = ''; }
        if (fields && !fields.hidden) {
            if (timeFrom) timeFrom.disabled = disabled;
            if (timeTo) timeTo.disabled = disabled;
        }
    }

    function syncMode(resumeMode) {
        var wantsNew = resumeMode || (toggle && toggle.checked);
        if (fields) fields.hidden = !wantsNew;
        if (setNew) {
            setNew.disabled = !!resumeMode;
            setNew.value = wantsNew && !resumeMode ? '1' : '0';
        }
        if (reasonWrap) reasonWrap.hidden = !!resumeMode;
        var reason = dialog.querySelector('#kk-postpone-reason');
        if (reason) reason.disabled = !!resumeMode;
        if (toggleWrap) toggleWrap.hidden = !!resumeMode;
        if (title) title.textContent = resumeMode ? 'Odredi novi termin' : 'Odgodi održavanje';
        if (submit) submit.textContent = resumeMode
            ? 'Odredi novi termin'
            : (wantsNew ? 'Odgodi i zakaži novi termin' : 'Potvrdi odgađanje');
        var datum = dialog.querySelector('#kk-postpone-datum');
        if (datum) datum.required = !!wantsNew;
        setNewTerminEnabled(!!wantsNew);
    }

    function fillFromButton(button) {
        var resumeMode = button.getAttribute('data-kk-mode') === 'resume';
        form.action = button.getAttribute('data-kk-action');
        dialog.querySelector('[data-kk-expected-status]').value = button.getAttribute('data-status') || '';
        dialog.querySelector('[data-kk-expected-datum]').value = button.getAttribute('data-datum') || '';
        dialog.querySelector('[data-kk-expected-vrijeme-od]').value = button.getAttribute('data-vrijeme-od') || '';
        dialog.querySelector('[data-kk-expected-vrijeme-do]').value = button.getAttribute('data-vrijeme-do') || '';
        dialog.querySelector('[data-kk-expected-cjelodnevno]').value = button.getAttribute('data-cjelodnevno') || '0';
        dialog.querySelector('[data-kk-expected-location-id]').value = button.getAttribute('data-location-id') || '';
        dialog.querySelector('[data-kk-expected-location-manual]').value = button.getAttribute('data-location-manual') || '';
        dialog.querySelector('[data-kk-expected-lifecycle-version]').value = button.getAttribute('data-lifecycle-version') || '0';
        dialog.querySelector('[data-kk-current-datum]').textContent = button.getAttribute('data-datum-label') || '—';
        dialog.querySelector('[data-kk-current-vrijeme]').textContent = button.getAttribute('data-vrijeme-label') || '—';
        dialog.querySelector('[data-kk-current-lokacija]').textContent = button.getAttribute('data-lokacija-label') || '—';
        if (toggle) toggle.checked = resumeMode;
        var datum = dialog.querySelector('#kk-postpone-datum');
        if (datum) datum.value = resumeMode ? (button.getAttribute('data-datum') || '') : '';
        if (allDay) allDay.checked = button.getAttribute('data-cjelodnevno') === '1';
        if (timeFrom) timeFrom.value = button.getAttribute('data-vrijeme-od') || '';
        if (timeTo) timeTo.value = button.getAttribute('data-vrijeme-do') || '';
        var locId = button.getAttribute('data-location-id') || '';
        var manual = button.getAttribute('data-location-manual') || '';
        if (locationSelect) {
            if (locId !== '' && !locationSelect.querySelector('option[value="' + locId + '"]')) {
                var historical = document.createElement('option');
                historical.value = locId;
                historical.textContent = (button.getAttribute('data-lokacija-label') || locId) + ' (istorijska)';
                locationSelect.appendChild(historical);
            }
            locationSelect.value = manual !== '' ? 'manual' : locId;
        }
        if (manualInput) manualInput.value = manual;
        var reason = dialog.querySelector('#kk-postpone-reason');
        if (reason) {
            var reasonSourceId = button.getAttribute('data-kk-reason-source');
            var reasonSource = reasonSourceId ? document.getElementById(reasonSourceId) : null;
            reason.value = resumeMode ? '' : (reasonSource ? reasonSource.value : '');
        }
        form.dataset.resumeMode = resumeMode ? '1' : '0';
        syncMode(resumeMode);
    }

    document.querySelectorAll('[data-kk-postpone-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            fillFromButton(button);
            if (typeof dialog.showModal === 'function') dialog.showModal();
        });
    });
    dialog.querySelectorAll('[data-kk-postpone-close]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
    });
    if (toggle) toggle.addEventListener('change', function () { syncMode(false); });
    if (allDay) allDay.addEventListener('change', syncTimes);
    if (locationSelect) locationSelect.addEventListener('change', syncLocation);
    form.addEventListener('submit', function (event) {
        var fields = dialog.querySelector('[data-kk-new-termin-fields]');
        if (window.kkOccurrenceExpiry && fields && !fields.hidden) {
            var datum = document.getElementById('kk-postpone-datum');
            var allDay = form.querySelector('[data-kk-cjelodnevno]');
            var end = form.querySelector('[data-kk-vrijeme-do]');
            if (datum && window.kkOccurrenceExpiry.isExpired(datum.value, allDay && allDay.checked ? '' : (end ? end.value : ''))) {
                event.preventDefault();
                window.alert(window.kkOccurrenceExpiry.expiredMessage);
                return;
            }
        }
        if (submit) submit.disabled = true;
    });
})();
</script>
