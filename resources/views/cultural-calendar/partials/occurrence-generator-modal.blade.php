@php
    $locations = $locations ?? collect();
    $generatorMode = $generatorMode ?? 'edit';
    $confirmUrl = $confirmUrl ?? null;
    $dialogId = $dialogId ?? 'kk-occ-generate';
    $prefillStartDate = is_string($prefillStartDate ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefillStartDate)
        ? $prefillStartDate
        : '';
@endphp

@include('cultural-calendar.partials.modal-standard-styles')
<dialog id="{{ $dialogId }}" class="kk-modal kk-modal-wide kk-gen-dialog" aria-labelledby="{{ $dialogId }}-title">
    <div class="kk-modal-panel kk-gen-panel">
        <div class="kk-modal-head kk-gen-head">
            <h3 id="{{ $dialogId }}-title">Raspored održavanja</h3>
            <button type="button" class="kk-modal-close kk-gen-btn" data-kk-gen-close>Zatvori</button>
        </div>

        <div class="kk-modal-body">
        <p class="kk-gen-error" data-kk-gen-error hidden></p>

        <section data-kk-gen-setup>
            <h4>Podešavanje rasporeda</h4>
            <div class="kk-gen-grid">
                <label class="kk-gen-field">
                    <span>Početni datum</span>
                    <input type="date" data-kk-gen-start data-kk-expiry-date value="{{ $prefillStartDate }}" required>
                </label>
                <label class="kk-gen-field">
                    <span>Ponavljanje</span>
                    <select data-kk-gen-type>
                        <option value="daily">Dnevno</option>
                        <option value="weekly">Sedmično</option>
                        <option value="monthly">Mjesečno</option>
                    </select>
                </label>
                <label class="kk-gen-field">
                    <span>Generiši prema</span>
                    <select data-kk-gen-end-mode>
                        <option value="count">Broju održavanja</option>
                        <option value="end_date">Krajnjem datumu</option>
                    </select>
                </label>
                <label class="kk-gen-field" data-kk-gen-count-wrap>
                    <span>Broj održavanja</span>
                    <input type="number" min="1" max="100" data-kk-gen-count>
                </label>
                <label class="kk-gen-field" data-kk-gen-end-wrap hidden>
                    <span>Krajnji datum</span>
                    <input type="date" data-kk-gen-end data-kk-expiry-date>
                </label>
            </div>

            <h4>Termini održavanja</h4>
            <div data-kk-gen-slots></div>
            <div class="kk-gen-toolbar">
                <button type="button" class="kk-gen-btn" data-kk-gen-add-slot>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Dodaj termin
                </button>
                <button type="button" class="kk-gen-btn" data-kk-gen-copy-location>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                    Kopiraj lokaciju
                </button>
            </div>
        </section>

        <section data-kk-gen-review hidden>
            <div class="kk-gen-review-bar">
                <div>
                    <h4>Pregled pripremljenog rasporeda</h4>
                    <p class="kk-gen-total">Ukupno održavanja: <strong data-kk-gen-total>0</strong></p>
                </div>
                <button type="button" class="kk-gen-btn" data-kk-gen-add-row>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Dodaj red
                </button>
            </div>
            <div class="kk-gen-table-wrap">
                <table class="kk-gen-table">
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Od</th>
                            <th>Do</th>
                            <th>Cjelodnevno</th>
                            <th>Lokacija</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody data-kk-gen-rows></tbody>
                </table>
            </div>
        </section>
        </div>
        <div class="kk-modal-actions kk-gen-actions kk-gen-actions-end" data-kk-gen-setup-actions>
            <button type="button" class="kk-gen-btn kk-gen-btn-primary" data-kk-gen-preview>Generiši raspored</button>
        </div>
        <div class="kk-modal-actions kk-gen-actions" data-kk-gen-review-actions hidden>
            <button type="button" class="kk-gen-btn" data-kk-gen-cancel>Odustani</button>
            <button type="button" class="kk-gen-btn kk-gen-btn-primary" data-kk-gen-confirm>Potvrdi raspored</button>
        </div>
    </div>
</dialog>

<template data-kk-gen-slot-template>
    <div class="kk-gen-slot" data-kk-gen-slot>
        <div class="kk-gen-slot-head">
            <strong data-slot-number>Termin 1</strong>
            <button type="button" class="kk-gen-icon kk-gen-icon-danger" data-kk-gen-remove-slot aria-label="Ukloni termin" title="Ukloni termin">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
            </button>
        </div>
        <div class="kk-gen-slot-row">
            <label class="kk-gen-field">
                <span>Vrijeme od</span>
                <input type="time" data-slot-from>
            </label>
            <label class="kk-gen-field">
                <span>Vrijeme do</span>
                <input type="time" data-slot-to>
            </label>
            <label class="kk-gen-field kk-gen-slot-location">
                <span>Lokacija</span>
                <select data-slot-location>
                    <option value="">—</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->naziv }}</option>
                    @endforeach
                    <option value="manual">Druga lokacija</option>
                </select>
            </label>
        </div>
        <label class="kk-gen-check"><input type="checkbox" data-slot-allday> Cjelodnevno</label>
        <label class="kk-gen-field" data-slot-manual-wrap hidden>
            <span>Ručni naziv lokacije</span>
            <input type="text" data-slot-manual>
        </label>
    </div>
</template>

<style>
    .kk-gen-panel h4 { margin: 0 0 10px; font-size: 1rem; font-weight: 700; color: #111827; }
    .kk-gen-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 0 0 16px; }
    .kk-gen-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .kk-gen-field span { font-size: .85rem; font-weight: 600; color: #374151; }
    .kk-gen-dialog input[type="date"],
    .kk-gen-dialog input[type="time"],
    .kk-gen-dialog input[type="number"],
    .kk-gen-dialog input[type="text"],
    .kk-gen-dialog select {
        width: 100%;
        height: 40px;
        min-height: 40px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        padding: 0 10px;
        box-sizing: border-box;
    }
    .kk-gen-dialog input[type="checkbox"] {
        width: 16px;
        height: 16px;
        min-width: 16px;
        min-height: 16px;
        margin: 0;
        padding: 0;
        flex: 0 0 16px;
        accent-color: #7a0f17;
    }
    .kk-gen-slot {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px 12px;
        margin: 0 0 10px;
        background: #f8f9fb;
    }
    .kk-gen-slot-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
    .kk-gen-slot-head strong { color: #7a0f17; font-size: .95rem; }
    .kk-gen-slot-row { display: grid; grid-template-columns: 1fr 1fr 1.4fr; gap: 10px; align-items: end; }
    .kk-gen-check { display: inline-flex; align-items: center; gap: 8px; margin-top: 8px; font-size: .9rem; color: #111827; }
    .kk-gen-toolbar, .kk-gen-actions, .kk-gen-review-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .kk-gen-toolbar { margin: 4px 0 12px; }
    .kk-gen-actions { justify-content: flex-end; margin-top: 12px; }
    .kk-gen-actions-end { justify-content: flex-end; }
    .kk-gen-review-bar { justify-content: space-between; margin-bottom: 10px; }
    .kk-gen-total { margin: 0; color: #374151; }
    .kk-gen-table-wrap { overflow-x: auto; border: 1px solid #e5e7eb; border-radius: 8px; }
    .kk-gen-table { width: 100%; min-width: 40rem; border-collapse: collapse; table-layout: fixed; }
    .kk-gen-table th, .kk-gen-table td { border-bottom: 1px solid #e5e7eb; padding: 6px; text-align: left; vertical-align: middle; height: 52px; }
    .kk-gen-table td { height: auto; min-height: 52px; }
    .kk-gen-table th { font-size: .8rem; font-weight: 600; color: #6b7280; background: #f8f9fb; }
    .kk-gen-table th:nth-child(1), .kk-gen-table td:nth-child(1) { width: 22%; }
    .kk-gen-table th:nth-child(2), .kk-gen-table td:nth-child(2),
    .kk-gen-table th:nth-child(3), .kk-gen-table td:nth-child(3) { width: 14%; }
    .kk-gen-table th:nth-child(4), .kk-gen-table td:nth-child(4) { width: 12%; text-align: center; }
    .kk-gen-table th:nth-child(5), .kk-gen-table td:nth-child(5) { width: 28%; }
    .kk-gen-table th:nth-child(6), .kk-gen-table td:nth-child(6) { width: 10%; text-align: right; }
    .kk-gen-location { display: grid; gap: 4px; }
    .kk-gen-btn, .kk-gen-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 40px;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        font-weight: 600;
        cursor: pointer;
    }
    .kk-gen-btn-primary { background: #7a0f17; color: #fff; border-color: #7a0f17; }
    .kk-gen-icon { min-width: 40px; width: 40px; padding: 0; color: #7a0f17; }
    .kk-gen-icon-danger { color: #991b1b; }
    .kk-gen-error { margin: 0 0 12px; padding: 10px 12px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
    [data-kk-gen-setup][hidden],
    [data-kk-gen-review][hidden] { display: none !important; }
    @media (max-width: 640px) {
        .kk-gen-grid, .kk-gen-slot-row { grid-template-columns: 1fr; }
        .kk-gen-actions, .kk-gen-review-bar { align-items: stretch; }
        .kk-gen-actions .kk-gen-btn, .kk-gen-review-bar .kk-gen-btn { width: 100%; }
        .kk-gen-table { min-width: 0; }
        .kk-gen-table thead { display: none; }
        .kk-gen-table, .kk-gen-table tbody, .kk-gen-table tr, .kk-gen-table td { display: block; width: auto; }
        .kk-gen-table tr {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 8px;
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .kk-gen-table td {
            height: auto;
            min-height: 0;
            min-width: 0;
            padding: 0;
            border: 0;
            width: 100%;
            justify-self: stretch;
            text-align: left;
        }
        .kk-gen-table th:nth-child(n),
        .kk-gen-table td:nth-child(n) { width: 100%; }
        .kk-gen-table td:nth-child(1) { grid-column: 1 / 3; }
        .kk-gen-table td:nth-child(6) { grid-column: 3; grid-row: 1; align-self: start; width: auto; }
        .kk-gen-table td:nth-child(4),
        .kk-gen-table td:nth-child(5) { grid-column: 1 / -1; }
        .kk-gen-table td:nth-child(1)::before,
        .kk-gen-table td:nth-child(2)::before,
        .kk-gen-table td:nth-child(3)::before,
        .kk-gen-table td:nth-child(5)::before {
            display: block;
            margin-bottom: 4px;
            font-size: .75rem;
            font-weight: 600;
            color: #6b7280;
        }
        .kk-gen-table td:nth-child(1)::before { content: "Datum"; }
        .kk-gen-table td:nth-child(2)::before { content: "Od"; }
        .kk-gen-table td:nth-child(3)::before { content: "Do"; }
        .kk-gen-table td:nth-child(5)::before { content: "Lokacija"; }
        .kk-gen-table td:nth-child(4) { display: flex; align-items: center; }
        .kk-gen-table td:nth-child(4) input[type="checkbox"] { margin-right: 8px; }
        .kk-gen-table td:nth-child(4)::after { content: "Cjelodnevno"; font-size: .9rem; color: #111827; }
    }
</style>

<script>
(function () {
    var dialog = document.getElementById(@json($dialogId));
    if (!dialog || dialog.dataset.kkReady === '1') return;
    dialog.dataset.kkReady = '1';

    var previewUrl = @json($previewUrl);
    var confirmUrl = @json($confirmUrl);
    var mode = @json($generatorMode);
    var prefillStartDate = @json($prefillStartDate);
    var token = document.querySelector('meta[name="csrf-token"]');
    var csrf = token ? token.getAttribute('content') : '';
    var rows = [];
    var startInput = dialog.querySelector('[data-kk-gen-start]');

    function offeredStartDate() {
        var firstOccurrence = document.querySelector('#occurrence-rows [data-occurrence-index="0"] [data-occ-datum]')
            || document.querySelector('#occurrence-rows [data-occurrence-index="0"] input[type="date"]');
        if (firstOccurrence && firstOccurrence.value) return firstOccurrence.value;
        var editorDatum = document.getElementById('new_datum');
        if (editorDatum && editorDatum.value) return editorDatum.value;
        var hiddenPrefill = document.querySelector('input[name="prefill_datum"]');
        if (hiddenPrefill && hiddenPrefill.value) return hiddenPrefill.value;
        return prefillStartDate || '';
    }

    function applyOfferedStartDate() {
        if (!startInput || startInput.dataset.kkDirty === '1') return;
        var offered = offeredStartDate();
        if (offered) startInput.value = offered;
    }

    if (startInput) {
        startInput.addEventListener('input', function () { startInput.dataset.kkDirty = '1'; });
        startInput.addEventListener('change', function () { startInput.dataset.kkDirty = '1'; });
    }

    function errorBox() { return dialog.querySelector('[data-kk-gen-error]'); }
    function showError(message) {
        var box = errorBox();
        box.hidden = !message;
        box.textContent = message || '';
    }
    function setup() { return dialog.querySelector('[data-kk-gen-setup]'); }
    function review() { return dialog.querySelector('[data-kk-gen-review]'); }
    function setupActions() { return dialog.querySelector('[data-kk-gen-setup-actions]'); }
    function reviewActions() { return dialog.querySelector('[data-kk-gen-review-actions]'); }
    function showSetup() {
        setup().hidden = false;
        review().hidden = true;
        if (setupActions()) setupActions().hidden = false;
        if (reviewActions()) reviewActions().hidden = true;
    }
    function showReview() {
        setup().hidden = true;
        review().hidden = false;
        if (setupActions()) setupActions().hidden = true;
        if (reviewActions()) reviewActions().hidden = false;
    }

    function addSlot() {
        var template = dialog.parentElement.querySelector('[data-kk-gen-slot-template]') || document.querySelector('[data-kk-gen-slot-template]');
        var node = template.content.firstElementChild.cloneNode(true);
        dialog.querySelector('[data-kk-gen-slots]').appendChild(node);
        renumberSlots();
    }

    function renumberSlots() {
        dialog.querySelectorAll('[data-kk-gen-slot]').forEach(function (slot, index) {
            var label = slot.querySelector('[data-slot-number]');
            if (label) label.textContent = 'Termin ' + (index + 1);
        });
    }

    function syncEndMode() {
        var modeValue = dialog.querySelector('[data-kk-gen-end-mode]').value;
        dialog.querySelector('[data-kk-gen-count-wrap]').hidden = modeValue !== 'count';
        dialog.querySelector('[data-kk-gen-end-wrap]').hidden = modeValue === 'count';
    }

    function isManualLocation(select) {
        return !!select && select.value === 'manual';
    }

    function syncSlotLocation(slot) {
        var select = slot.querySelector('[data-slot-location]');
        var wrap = slot.querySelector('[data-slot-manual-wrap]');
        var input = slot.querySelector('[data-slot-manual]');
        var manual = isManualLocation(select);
        if (wrap) wrap.hidden = !manual;
        if (!manual && input) input.value = '';
    }

    function syncRowLocation(tr) {
        var select = tr.querySelector('[data-row-location]');
        var input = tr.querySelector('[data-row-manual]');
        var manual = isManualLocation(select);
        if (input) {
            input.hidden = !manual;
            if (!manual) input.value = '';
        }
    }

    function locationPayload(select, input) {
        if (isManualLocation(select)) {
            return {
                location_id: '',
                location_manual_name: input ? input.value : ''
            };
        }
        return {
            location_id: select ? select.value : '',
            location_manual_name: ''
        };
    }

    function collectSlots() {
        return Array.prototype.map.call(dialog.querySelectorAll('[data-kk-gen-slot]'), function (slot) {
            var location = locationPayload(
                slot.querySelector('[data-slot-location]'),
                slot.querySelector('[data-slot-manual]')
            );
            return {
                vrijeme_od: slot.querySelector('[data-slot-from]').value,
                vrijeme_do: slot.querySelector('[data-slot-to]').value,
                cjelodnevno: slot.querySelector('[data-slot-allday]').checked ? 1 : 0,
                location_id: location.location_id,
                location_manual_name: location.location_manual_name
            };
        });
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char];
        });
    }

    function locationOptions(row) {
        var selectedId = row && row.location_id ? String(row.location_id) : '';
        var manualSelected = !selectedId && !!(row && row.location_manual_name);
        var html = '<option value="">—</option>';
        dialog.querySelector('[data-slot-location]').querySelectorAll('option').forEach(function (option) {
            if (!option.value || option.value === 'manual') return;
            html += '<option value="' + escapeHtml(option.value) + '"' + (selectedId === option.value ? ' selected' : '') + '>' + escapeHtml(option.textContent) + '</option>';
        });
        html += '<option value="manual"' + (manualSelected ? ' selected' : '') + '>Druga lokacija</option>';
        return html;
    }

    function renderRows() {
        var body = dialog.querySelector('[data-kk-gen-rows]');
        body.innerHTML = '';
        rows.forEach(function (row, index) {
            var tr = document.createElement('tr');
            var manualSelected = !row.location_id && !!row.location_manual_name;
            tr.innerHTML =
                '<td><input type="date" data-row-datum data-kk-expiry-date min="' + escapeHtml(window.kkOccurrenceExpiry ? window.kkOccurrenceExpiry.today : '') + '" value="' + escapeHtml(row.datum || '') + '"></td>' +
                '<td><input type="time" data-row-from value="' + escapeHtml(String(row.vrijeme_od || '').slice(0, 5)) + '"></td>' +
                '<td><input type="time" data-row-to value="' + escapeHtml(String(row.vrijeme_do || '').slice(0, 5)) + '"></td>' +
                '<td><input type="checkbox" data-row-allday' + (row.cjelodnevno ? ' checked' : '') + '></td>' +
                '<td><div class="kk-gen-location"><select data-row-location>' + locationOptions(row) + '</select>' +
                '<input type="text" data-row-manual value="' + escapeHtml(row.location_manual_name || '') + '"' + (manualSelected ? '' : ' hidden') + '></div></td>' +
                '<td><button type="button" class="kk-gen-icon kk-gen-icon-danger" data-row-remove="' + index + '" aria-label="Ukloni" title="Ukloni">' +
                '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>' +
                '</button></td>';
            body.appendChild(tr);
        });
        dialog.querySelector('[data-kk-gen-total]').textContent = String(rows.length);
    }

    function readRows() {
        return Array.prototype.map.call(dialog.querySelectorAll('[data-kk-gen-rows] tr'), function (tr) {
            var location = locationPayload(
                tr.querySelector('[data-row-location]'),
                tr.querySelector('[data-row-manual]')
            );
            return {
                datum: tr.querySelector('[data-row-datum]').value,
                vrijeme_od: tr.querySelector('[data-row-from]').value,
                vrijeme_do: tr.querySelector('[data-row-to]').value,
                cjelodnevno: tr.querySelector('[data-row-allday]').checked ? 1 : 0,
                location_id: location.location_id,
                location_manual_name: location.location_manual_name
            };
        });
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(body)
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.message || 'Raspored nije pripremljen.');
                }
                return data;
            });
        });
    }

    function resetReview() {
        rows = [];
        showSetup();
        showError('');
    }

    document.querySelectorAll('[data-kk-gen-open="' + dialog.id + '"]').forEach(function (button) {
        button.addEventListener('click', function () {
            applyOfferedStartDate();
            if (typeof dialog.showModal === 'function') dialog.showModal();
        });
    });
    dialog.querySelector('[data-kk-gen-close]').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('[data-kk-gen-end-mode]').addEventListener('change', syncEndMode);
    dialog.querySelector('[data-kk-gen-add-slot]').addEventListener('click', function () {
        addSlot();
        var slots = dialog.querySelectorAll('[data-kk-gen-slot]');
        syncSlotLocation(slots[slots.length - 1]);
    });
    dialog.querySelector('[data-kk-gen-slots]').addEventListener('click', function (event) {
        var button = event.target.closest('[data-kk-gen-remove-slot]');
        if (!button) return;
        var slots = dialog.querySelectorAll('[data-kk-gen-slot]');
        if (slots.length > 1) {
            button.closest('[data-kk-gen-slot]').remove();
            renumberSlots();
        }
    });
    dialog.querySelector('[data-kk-gen-slots]').addEventListener('change', function (event) {
        var select = event.target.closest('[data-slot-location]');
        if (!select) return;
        syncSlotLocation(select.closest('[data-kk-gen-slot]'));
    });
    dialog.querySelector('[data-kk-gen-copy-location]').addEventListener('click', function () {
        var slots = dialog.querySelectorAll('[data-kk-gen-slot]');
        if (!slots.length) return;
        var locationId = slots[0].querySelector('[data-slot-location]').value;
        var manual = slots[0].querySelector('[data-slot-manual]').value;
        slots.forEach(function (slot, index) {
            if (index === 0) return;
            slot.querySelector('[data-slot-location]').value = locationId;
            slot.querySelector('[data-slot-manual]').value = manual;
            syncSlotLocation(slot);
        });
    });
    dialog.querySelector('[data-kk-gen-preview]').addEventListener('click', function () {
        showError('');
        var endMode = dialog.querySelector('[data-kk-gen-end-mode]').value;
        post(previewUrl, {
            recurrence_type: dialog.querySelector('[data-kk-gen-type]').value,
            start_date: dialog.querySelector('[data-kk-gen-start]').value,
            count: endMode === 'count' ? dialog.querySelector('[data-kk-gen-count]').value : null,
            end_date: endMode === 'end_date' ? dialog.querySelector('[data-kk-gen-end]').value : null,
            slots: collectSlots()
        }).then(function (data) {
            rows = data.rows || [];
            showReview();
            renderRows();
        }).catch(function (error) {
            showError(error.message);
        });
    });
    dialog.querySelector('[data-kk-gen-rows]').addEventListener('click', function (event) {
        var button = event.target.closest('[data-row-remove]');
        if (!button) return;
        rows = readRows();
        rows.splice(parseInt(button.getAttribute('data-row-remove'), 10), 1);
        renderRows();
    });
    dialog.querySelector('[data-kk-gen-rows]').addEventListener('change', function (event) {
        var select = event.target.closest('[data-row-location]');
        if (!select) return;
        syncRowLocation(select.closest('tr'));
    });
    dialog.querySelector('[data-kk-gen-add-row]').addEventListener('click', function () {
        rows = readRows();
        rows.push({ datum: '', vrijeme_od: '', vrijeme_do: '', cjelodnevno: false, location_id: '', location_manual_name: '' });
        renderRows();
    });
    dialog.querySelector('[data-kk-gen-cancel]').addEventListener('click', function () {
        resetReview();
    });
    dialog.querySelector('[data-kk-gen-confirm]').addEventListener('click', function () {
        rows = readRows();
        showError('');
        if (window.kkOccurrenceExpiry && window.kkOccurrenceExpiry.rowsExpired(rows)) {
            showError(window.kkOccurrenceExpiry.expiredMessage);
            return;
        }
        if (mode === 'create') {
            post(confirmUrl, { occurrences: rows }).then(function (data) {
                rows = data.rows || [];
                var host = document.querySelector('[data-kk-confirmed-schedule]');
                if (!host) {
                    showError('Forma za čuvanje rasporeda nije dostupna.');
                    return;
                }
                host.innerHTML = '';
                var flag = document.createElement('input');
                flag.type = 'hidden';
                flag.name = 'schedule_confirmed';
                flag.value = '1';
                host.appendChild(flag);
                if (typeof window.kkApplyConfirmedSchedule === 'function') {
                    if (window.kkApplyConfirmedSchedule(rows) === false) {
                        host.innerHTML = '';
                        return;
                    }
                } else {
                    rows.forEach(function (row, index) {
                        ['datum', 'vrijeme_od', 'vrijeme_do', 'location_id', 'location_manual_name'].forEach(function (key) {
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'occurrences[' + index + '][' + key + ']';
                            input.value = row[key] || '';
                            host.appendChild(input);
                        });
                        var allDay = document.createElement('input');
                        allDay.type = 'hidden';
                        allDay.name = 'occurrences[' + index + '][cjelodnevno]';
                        allDay.value = row.cjelodnevno ? '1' : '0';
                        host.appendChild(allDay);
                    });
                    host.appendChild(document.createTextNode('Potvrđeno održavanja: ' + rows.length));
                }
                dialog.close();
            }).catch(function (error) {
                showError(error.message);
            });
            return;
        }
        var confirmSchedule = function () {
            post(confirmUrl, { occurrences: rows }).then(function (data) {
                window.location.href = data.redirect;
            }).catch(function (error) {
                showError(error.message);
            });
        };
        if (typeof window.kkDraftEditStash === 'function') {
            window.kkDraftEditStash().then(confirmSchedule).catch(function () {
                showError('Nesačuvane izmjene nijesu sačuvane privremeno. Pokušajte ponovo.');
            });
            return;
        }
        confirmSchedule();
    });

    addSlot();
    syncSlotLocation(dialog.querySelector('[data-kk-gen-slot]'));
    syncEndMode();
})();
</script>
