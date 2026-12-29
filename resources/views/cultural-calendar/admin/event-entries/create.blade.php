@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Novi događaj</h1>
        <a href="{{ route('cultural-event-entries.index') }}" class="px-3 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Nazad</a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('cover_reselect'))
        <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3">
            {{ session('cover_reselect') }}
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 p-6 md:p-8 max-w-4xl">
        <form id="editor-event-create-form" method="POST" action="{{ route('cultural-event-entries.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="create_form_token" value="{{ $createFormToken }}">
            <input type="hidden" name="prefill_datum" value="{{ old('prefill_datum', $prefillDatum ?? '') }}">
            <input type="hidden" id="editor-action-field" value="" data-kk-editor-action>
            @include('cultural-calendar.admin.event-entries.partials.form')
            @include('cultural-calendar.moderator-events.partials.occurrence-rows', [
                'prefillDatum' => old('prefill_datum', $prefillDatum ?? ''),
                'locations' => $locations ?? collect(),
            ])
            <input type="hidden" name="publish_without_featuring" value="0" id="editor-publish-without-featuring">
            <div class="kk-create-save">
                <a href="{{ route('cultural-event-entries.index') }}" class="kk-occ-btn kk-occ-btn-secondary">Otkaži</a>
                <button type="submit" name="editor_action" value="draft" class="kk-occ-btn kk-occ-btn-secondary">
                    Sačuvaj nacrt
                </button>
                <button type="submit" name="editor_action" value="publish" class="kk-occ-btn kk-occ-btn-primary">
                    Objavi događaj
                </button>
                <button type="submit" name="editor_action" value="publish" class="kk-occ-btn kk-occ-btn-secondary" onclick="document.getElementById('editor-publish-without-featuring').value='1';">
                    Objavi bez isticanja
                </button>
            </div>
        </form>
    </div>
</div>
@include('cultural-calendar.partials.modal-standard-styles')
<dialog id="kk-occ-create-dialog" class="kk-modal kk-occ-dialog" aria-labelledby="kk-occ-create-title">
    <div class="kk-modal-panel kk-occ-dialog-panel">
        <div class="kk-modal-head kk-occ-dialog-head">
            <h3 id="kk-occ-create-title">Dodaj termin</h3>
            <button type="button" class="kk-modal-close kk-occ-btn kk-occ-btn-secondary" data-kk-occ-dialog-close>Zatvori</button>
        </div>
        <p class="kk-occ-error" data-kk-occ-dialog-error hidden></p>
        <div class="kk-modal-body">
        <div class="kk-occ-dialog-grid">
            <label class="kk-occ-field">
                <span>Datum</span>
                <input type="date" data-kk-occ-field-datum data-kk-expiry-date required>
            </label>
            <label class="kk-occ-field">
                <span>Vrijeme od</span>
                <input type="time" data-kk-occ-field-from>
            </label>
            <label class="kk-occ-field">
                <span>Vrijeme do</span>
                <input type="time" data-kk-occ-field-to>
            </label>
            <label class="kk-occ-check"><input type="checkbox" data-kk-occ-field-allday> Cjelodnevno</label>
            <label class="kk-occ-field kk-occ-field-location">
                <span>Lokacija</span>
                <select data-kk-occ-field-location>
                    <option value="">—</option>
                    @foreach(($locations ?? collect()) as $location)
                        <option value="{{ $location->id }}">{{ $location->naziv }}</option>
                    @endforeach
                    <option value="manual">Druga lokacija</option>
                </select>
            </label>
            <label class="kk-occ-field" data-kk-occ-manual-wrap hidden>
                <span>Ručni naziv lokacije</span>
                <input type="text" data-kk-occ-field-manual>
            </label>
        </div>
        </div>
        <div class="kk-modal-actions kk-occ-dialog-actions">
            <button type="button" class="kk-occ-btn kk-occ-btn-primary" data-kk-occ-dialog-save>Dodaj termin</button>
        </div>
    </div>
</dialog>
@include('cultural-calendar.partials.occurrence-generator-modal', [
    'locations' => $locations ?? collect(),
    'previewUrl' => route('cultural-event-entries.schedule.preview'),
    'confirmUrl' => route('cultural-event-entries.schedule.confirm'),
    'generatorMode' => 'create',
    'prefillStartDate' => old('prefill_datum', $prefillDatum ?? ''),
])
<script>
(function () {
    var list = document.getElementById('occurrence-rows');
    var body = list ? list.querySelector('[data-kk-occ-body]') : null;
    var dialog = document.getElementById('kk-occ-create-dialog');
    var locationNames = @json(($locations ?? collect())->mapWithKeys(fn ($location) => [(string) $location->id => $location->naziv]));
    var editingRow = null;
    if (!list || !body || !dialog) {
        return;
    }

    function rows() {
        return Array.prototype.slice.call(body.querySelectorAll('[data-occurrence-row]'));
    }

    function field(row, name) {
        return row.querySelector('[data-occ-' + name + ']');
    }

    function formatDate(value) {
        var parts = String(value || '').split('-');
        return parts.length === 3 ? parts[2] + '.' + parts[1] + '.' + parts[0] : '—';
    }

    function timeLabel(item) {
        if (item.cjelodnevno) return 'Cjelodnevno';
        var from = String(item.vrijeme_od || '').slice(0, 5);
        var to = String(item.vrijeme_do || '').slice(0, 5);
        if (from && to) return from + ' – ' + to;
        if (from) return from;
        if (to) return to;
        return '—';
    }

    function locationLabel(item) {
        if (item.location_manual_name) return item.location_manual_name;
        if (item.location_id && locationNames[String(item.location_id)]) return locationNames[String(item.location_id)];
        return '—';
    }

    function readRow(row) {
        return {
            datum: field(row, 'datum').value,
            vrijeme_od: field(row, 'from').value,
            vrijeme_do: field(row, 'to').value,
            cjelodnevno: field(row, 'allday').value === '1',
            location_id: field(row, 'location').value,
            location_manual_name: field(row, 'manual').value
        };
    }

    function syncConfirmedFlag() {
        var host = document.querySelector('[data-kk-confirmed-schedule]');
        if (!host) return;
        if (!rows().length) {
            host.innerHTML = '';
            return;
        }
        if (!host.querySelector('[name="schedule_confirmed"]')) {
            var flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'schedule_confirmed';
            flag.value = '1';
            host.appendChild(flag);
        }
    }

    function refresh() {
        var items = rows();
        items.forEach(function (row, index) {
            row.setAttribute('data-occurrence-index', String(index));
            row.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(/occurrences\[\d+]/, 'occurrences[' + index + ']');
            });
        });
        var empty = list.querySelector('[data-kk-occ-empty]');
        var table = list.querySelector('[data-kk-occ-table]');
        if (empty) empty.hidden = items.length > 0;
        if (table) table.hidden = items.length === 0;
        var count = list.querySelector('[data-kk-occ-count]');
        if (count) count.textContent = 'Vrijeme održavanja (' + items.length + ')';
        syncConfirmedFlag();
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char];
        });
    }

    function rowHtml(item, index) {
        return '<tr data-occurrence-row data-occurrence-index="' + index + '">' +
            '<td><span data-occ-date-label>' + escapeHtml(formatDate(item.datum)) + '</span>' +
            '<input type="hidden" name="occurrences[' + index + '][datum]" value="' + escapeHtml(item.datum) + '" data-occ-datum>' +
            '<input type="hidden" name="occurrences[' + index + '][vrijeme_od]" value="' + escapeHtml(String(item.vrijeme_od || '').slice(0, 5)) + '" data-occ-from>' +
            '<input type="hidden" name="occurrences[' + index + '][vrijeme_do]" value="' + escapeHtml(String(item.vrijeme_do || '').slice(0, 5)) + '" data-occ-to>' +
            '<input type="hidden" name="occurrences[' + index + '][cjelodnevno]" value="' + (item.cjelodnevno ? '1' : '0') + '" data-occ-allday>' +
            '<input type="hidden" name="occurrences[' + index + '][location_id]" value="' + escapeHtml(item.location_id || '') + '" data-occ-location>' +
            '<input type="hidden" name="occurrences[' + index + '][location_manual_name]" value="' + escapeHtml(item.location_manual_name || '') + '" data-occ-manual>' +
            '</td>' +
            '<td>' + escapeHtml(timeLabel(item)) + '</td>' +
            '<td>' + escapeHtml(locationLabel(item)) + '</td>' +
            '<td><div class="kk-occ-actions">' +
            '<button type="button" class="kk-occ-icon" data-kk-occ-edit aria-label="Izmijeni održavanje"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>' +
            '<button type="button" class="kk-occ-icon kk-occ-icon-danger" data-kk-occ-remove aria-label="Ukloni održavanje"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>' +
            '</div></td></tr>';
    }

    function writeRow(row, item) {
        field(row, 'datum').value = item.datum || '';
        field(row, 'from').value = String(item.vrijeme_od || '').slice(0, 5);
        field(row, 'to').value = String(item.vrijeme_do || '').slice(0, 5);
        field(row, 'allday').value = item.cjelodnevno ? '1' : '0';
        field(row, 'location').value = item.location_id || '';
        field(row, 'manual').value = item.location_manual_name || '';
        row.querySelector('[data-occ-date-label]').textContent = formatDate(item.datum);
        row.children[1].textContent = timeLabel(item);
        row.children[2].textContent = locationLabel(item);
    }

    function appendItem(item) {
        body.insertAdjacentHTML('beforeend', rowHtml(item, rows().length));
        refresh();
    }

    function dialogError(message) {
        var box = dialog.querySelector('[data-kk-occ-dialog-error]');
        box.hidden = !message;
        box.textContent = message || '';
    }

    function syncManual() {
        var select = dialog.querySelector('[data-kk-occ-field-location]');
        var wrap = dialog.querySelector('[data-kk-occ-manual-wrap]');
        var input = dialog.querySelector('[data-kk-occ-field-manual]');
        var manual = select.value === 'manual';
        wrap.hidden = !manual;
        if (!manual) input.value = '';
    }

    function fillDialog(item) {
        dialog.querySelector('[data-kk-occ-field-datum]').value = item.datum || '';
        dialog.querySelector('[data-kk-occ-field-from]').value = String(item.vrijeme_od || '').slice(0, 5);
        dialog.querySelector('[data-kk-occ-field-to]').value = String(item.vrijeme_do || '').slice(0, 5);
        dialog.querySelector('[data-kk-occ-field-allday]').checked = !!item.cjelodnevno;
        var select = dialog.querySelector('[data-kk-occ-field-location]');
        var manual = !item.location_id && !!item.location_manual_name;
        select.value = manual ? 'manual' : (item.location_id || '');
        dialog.querySelector('[data-kk-occ-field-manual]').value = item.location_manual_name || '';
        syncManual();
        syncAllDay();
        dialogError('');
    }

    function syncAllDay() {
        var allDay = dialog.querySelector('[data-kk-occ-field-allday]').checked;
        var from = dialog.querySelector('[data-kk-occ-field-from]');
        var to = dialog.querySelector('[data-kk-occ-field-to]');
        from.disabled = allDay;
        to.disabled = allDay;
        if (allDay) {
            from.value = '';
            to.value = '';
        }
    }

    function readDialog() {
        var select = dialog.querySelector('[data-kk-occ-field-location]');
        var manual = select.value === 'manual';
        return {
            datum: dialog.querySelector('[data-kk-occ-field-datum]').value,
            vrijeme_od: dialog.querySelector('[data-kk-occ-field-from]').value,
            vrijeme_do: dialog.querySelector('[data-kk-occ-field-to]').value,
            cjelodnevno: dialog.querySelector('[data-kk-occ-field-allday]').checked,
            location_id: manual ? '' : select.value,
            location_manual_name: manual ? dialog.querySelector('[data-kk-occ-field-manual]').value : ''
        };
    }

    function validateItem(item) {
        if (!item.datum) return 'Datum Održavanja je obavezan.';
        if (window.kkOccurrenceExpiry && window.kkOccurrenceExpiry.isExpired(item.datum, item.cjelodnevno ? '' : item.vrijeme_do)) return window.kkOccurrenceExpiry.expiredMessage;
        if (item.cjelodnevno && (item.vrijeme_od || item.vrijeme_do)) return 'Cjelodnevno Održavanje ne smije imati vrijeme od/do.';
        if (!item.cjelodnevno && item.vrijeme_do && !item.vrijeme_od) return 'Vrijeme završetka ne može postojati bez vremena početka.';
        if (!item.cjelodnevno && item.vrijeme_od && item.vrijeme_do && item.vrijeme_do <= item.vrijeme_od) return 'Vrijeme završetka mora biti nakon vremena početka.';
        if (dialog.querySelector('[data-kk-occ-field-location]').value === 'manual' && !String(item.location_manual_name || '').trim()) {
            return 'Unesite ručni naziv lokacije.';
        }
        return '';
    }

    function openDialog(item, row) {
        editingRow = row || null;
        dialog.querySelector('#kk-occ-create-title').textContent = row ? 'Izmjena termina' : 'Dodaj termin';
        dialog.querySelector('[data-kk-occ-dialog-save]').textContent = row ? 'Sačuvaj' : 'Dodaj termin';
        fillDialog(item);
        if (typeof dialog.showModal === 'function') dialog.showModal();
    }

    list.querySelector('[data-kk-occ-add]').addEventListener('click', function () {
        openDialog({
            datum: list.getAttribute('data-kk-prefill-datum') || '',
            vrijeme_od: '',
            vrijeme_do: '',
            cjelodnevno: false,
            location_id: '',
            location_manual_name: ''
        }, null);
    });

    body.addEventListener('click', function (event) {
        var edit = event.target.closest('[data-kk-occ-edit]');
        var remove = event.target.closest('[data-kk-occ-remove]');
        if (edit) {
            var editRow = edit.closest('[data-occurrence-row]');
            openDialog(readRow(editRow), editRow);
            return;
        }
        if (!remove) return;
        if (!window.confirm('Ukloniti ovo održavanje?')) return;
        var errorRow = remove.closest('[data-occurrence-row]').nextElementSibling;
        remove.closest('[data-occurrence-row]').remove();
        if (errorRow && errorRow.hasAttribute('data-occurrence-error')) errorRow.remove();
        refresh();
    });

    dialog.querySelector('[data-kk-occ-dialog-close]').addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
    });
    dialog.querySelector('[data-kk-occ-field-location]').addEventListener('change', syncManual);
    dialog.querySelector('[data-kk-occ-field-allday]').addEventListener('change', syncAllDay);
    dialog.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target && event.target.tagName !== 'BUTTON') {
            event.preventDefault();
        }
    });
    dialog.querySelector('[data-kk-occ-dialog-save]').addEventListener('click', function () {
        var item = readDialog();
        var message = validateItem(item);
        if (message) {
            dialogError(message);
            return;
        }
        if (!editingRow && rows().length >= 100) {
            dialogError('Jedna operacija može imati najviše 100 Održavanja.');
            return;
        }
        if (editingRow) writeRow(editingRow, item);
        else appendItem(item);
        dialog.close();
    });

    window.kkApplyConfirmedSchedule = function (incoming) {
        var current = rows().length;
        if (current + incoming.length > 100) {
            window.alert('Jedna operacija može imati najviše 100 Održavanja.');
            return false;
        }
        incoming.forEach(function (item) {
            appendItem({
                datum: item.datum || '',
                vrijeme_od: String(item.vrijeme_od || '').slice(0, 5),
                vrijeme_do: String(item.vrijeme_do || '').slice(0, 5),
                cjelodnevno: !!item.cjelodnevno,
                location_id: item.location_id || '',
                location_manual_name: item.location_manual_name || ''
            });
        });
        return true;
    };

    refresh();
})();
(function () {
    var form = document.getElementById('editor-event-create-form');
    if (!form) return;
    var actionField = form.querySelector('[data-kk-editor-action]');
    form.addEventListener('submit', function (event) {
        var submitter = event.submitter;
        var action = submitter && submitter.value ? String(submitter.value) : '';
        if (actionField) {
            actionField.setAttribute('name', 'editor_action');
            actionField.value = action;
        }
        if (window.kkOccurrenceExpiry) {
            var expired = false;
            form.querySelectorAll('[name^="occurrences["][name$="[datum]"]').forEach(function (datumInput) {
                var match = String(datumInput.name).match(/^occurrences\[(\d+)\]\[datum\]$/);
                if (!match) return;
                var prefix = 'occurrences[' + match[1] + ']';
                var allDay = form.querySelector('[name="' + prefix + '[cjelodnevno]"]');
                var end = form.querySelector('[name="' + prefix + '[vrijeme_do]"]');
                var isAllDay = allDay && (allDay.value === '1' || allDay.checked);
                if (window.kkOccurrenceExpiry.isExpired(datumInput.value, isAllDay ? '' : (end ? end.value : ''))) {
                    expired = true;
                }
            });
            if (expired) {
                event.preventDefault();
                window.alert(window.kkOccurrenceExpiry.expiredMessage);
                return;
            }
        }
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.removeAttribute('name');
            button.disabled = true;
        });
    });
})();
</script>
<style>
    .kk-occ-table-wrap { overflow-x: auto; }
    .kk-occ-table { width: 100%; min-width: 36rem; border-collapse: collapse; }
    .kk-occ-table th, .kk-occ-table td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
    .kk-occ-table th { font-size: .8rem; font-weight: 600; color: #6b7280; }
    .kk-occ-table td { font-size: .95rem; color: #111827; }
    .kk-occ-table th:last-child, .kk-occ-table td:last-child { text-align: right; }
    .kk-occ-empty { text-align: center; color: #6b7280; padding: 20px 12px; margin: 0; }
    [data-kk-occ-empty][hidden], [data-kk-occ-table][hidden] { display: none !important; }
    .kk-occ-actions { display: flex; justify-content: flex-end; align-items: center; gap: 8px; }
    .kk-occ-icon {
        min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; color: #7a0f17; padding: 0; cursor: pointer;
    }
    .kk-occ-icon-danger { color: #991b1b; }
    .kk-occ-toolbar { display: flex; flex-wrap: nowrap; gap: 10px; margin-top: 16px; }
    .kk-occ-toolbar .kk-occ-btn { flex: 1 1 0; min-width: 0; }
    .kk-occ-btn { min-height: 44px; padding: 10px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .kk-occ-btn-primary { background: #b91c1c; color: #fff; border: 0; }
    .kk-occ-btn-secondary { background: #fff; color: #111827; border: 1px solid #d1d5db; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .kk-create-save { margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; }
    .kk-occ-error { margin: 0 0 12px; padding: 10px 12px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
    .kk-occ-dialog-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .kk-occ-field { display: flex; flex-direction: column; gap: 4px; }
    .kk-occ-field span { font-size: .85rem; font-weight: 600; color: #374151; }
    .kk-occ-field-location, .kk-occ-dialog-grid .kk-occ-field[data-kk-occ-manual-wrap] { grid-column: 1 / -1; }
    .kk-occ-dialog input[type="date"],
    .kk-occ-dialog input[type="time"],
    .kk-occ-dialog input[type="text"],
    .kk-occ-dialog select {
        width: 100%; height: 40px; min-height: 40px; border: 1px solid #d1d5db; border-radius: 8px;
        background: #fff; color: #111827; padding: 0 10px; box-sizing: border-box;
    }
    .kk-occ-dialog input[type="checkbox"] { width: 16px; height: 16px; min-width: 16px; min-height: 16px; margin: 0; accent-color: #7a0f17; }
    .kk-occ-check { display: inline-flex; align-items: center; gap: 8px; margin-top: 22px; }
    @media (max-width: 640px) {
        .kk-occ-table { min-width: 0; }
        .kk-occ-table th, .kk-occ-table td { padding: 8px 6px; }
        .kk-occ-table td { word-break: break-word; }
        .kk-occ-dialog-grid { grid-template-columns: 1fr; }
        .kk-occ-check { margin-top: 0; }
        .kk-occ-toolbar .kk-occ-btn { width: auto; flex: 1 1 0; }
        .kk-create-save { flex-wrap: wrap; }
    }
</style>
@include('cultural-calendar.partials.occurrence-expiry-ui')
@endsection
