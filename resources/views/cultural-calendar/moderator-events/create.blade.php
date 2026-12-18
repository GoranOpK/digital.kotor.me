@extends('layouts.app')

@section('content')
<div class="kk-shell mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:28px; font-weight:700; margin:0; color:#111827;">Novi nacrt</h1>
            <p class="text-sm text-gray-600 mt-1 mb-0">Organizator: {{ $activeOrganizer->naziv }}</p>
        </div>
        <a href="{{ route('cultural-moderator-events.index') }}" class="px-3 py-1.5 border border-gray-300 rounded-md">Nazad</a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-3xl">
        <form id="moderator-event-create-form" method="POST" action="{{ route('cultural-moderator-events.store') }}" enctype="multipart/form-data">
            @csrf
            @include('cultural-calendar.moderator-events.partials.form')
            @include('cultural-calendar.moderator-events.partials.occurrence-rows', [
                'prefillDatum' => $prefillDatum ?? null,
                'locations' => $locations ?? collect(),
            ])
            <div class="mt-6 flex flex-wrap gap-2">
                <button type="submit" style="background:#b91c1c; color:#fff; padding:10px 16px; border-radius:8px; font-weight:600; border:0;">
                    Sačuvaj nacrt
                </button>
                <button type="submit" name="skip_occurrences" value="1" id="save-without-occurrences" data-kk-skip-warning="Uneseni podaci o održavanjima neće biti sačuvani. Da li želite da nastavite?" style="background:#fff; color:#111827; padding:10px 16px; border-radius:8px; font-weight:600; border:1px solid #d1d5db;">
                    Sačuvaj nacrt bez održavanja
                </button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var form = document.getElementById('moderator-event-create-form');
    var list = document.getElementById('occurrence-rows');
    var addButton = document.getElementById('add-occurrence-row');
    var skipButton = document.getElementById('save-without-occurrences');
    if (!form || !list || !addButton || !skipButton) {
        return;
    }

    function nextIndex() {
        var max = -1;
        list.querySelectorAll('[data-occurrence-row]').forEach(function (row) {
            var index = parseInt(row.getAttribute('data-occurrence-index'), 10);
            if (!isNaN(index) && index > max) {
                max = index;
            }
        });
        return max + 1;
    }

    function reindexRow(row, index) {
        row.setAttribute('data-occurrence-index', String(index));
        row.querySelectorAll('[name]').forEach(function (field) {
            field.name = field.name.replace(/occurrences\[\d+]/, 'occurrences[' + index + ']');
        });
    }

    addButton.addEventListener('click', function () {
        var template = document.getElementById('occurrence-row-template');
        if (!template) {
            return;
        }
        var index = nextIndex();
        var row = template.content.firstElementChild.cloneNode(true);
        reindexRow(row, index);
        list.appendChild(row);
    });

    list.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-occurrence]');
        if (!button) {
            return;
        }
        var row = button.closest('[data-occurrence-row]');
        if (row) {
            row.remove();
        }
    });

    function rowHasData(row) {
        var filled = false;
        row.querySelectorAll('input, select, textarea').forEach(function (field) {
            if (field.type === 'checkbox') {
                if (field.checked) {
                    filled = true;
                }
                return;
            }
            if (String(field.value || '').trim() !== '') {
                filled = true;
            }
        });
        return filled;
    }

    skipButton.addEventListener('click', function (event) {
        var hasData = false;
        list.querySelectorAll('[data-occurrence-row]').forEach(function (row) {
            if (rowHasData(row)) {
                hasData = true;
            }
        });
        if (!hasData) {
            return;
        }
        if (!window.confirm(skipButton.getAttribute('data-kk-skip-warning') || 'Uneseni podaci o održavanjima neće biti sačuvani. Da li želite da nastavite?')) {
            event.preventDefault();
        }
    });
})();
</script>
@endsection
