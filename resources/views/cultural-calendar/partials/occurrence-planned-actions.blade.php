@php
    $reasonFieldId = $reasonFieldId ?? ('occ-postponement_reason-'.$occurrence->id);
    $cancelFieldId = $cancelFieldId ?? ('occ-cancellation_reason-'.$occurrence->id);
@endphp
<div class="kk-published-actions">
    <div class="kk-published-action kk-published-action-postpone">
        <div class="kk-published-field">
            <label for="{{ $reasonFieldId }}">Razlog odgađanja (opciono)</label>
            <textarea id="{{ $reasonFieldId }}" rows="2">{{ old('postponement_reason') }}</textarea>
        </div>
        <button type="button"
                class="px-3 py-1.5 border border-amber-300 rounded-md text-amber-800 hover:bg-amber-50"
                data-kk-postpone-open
                data-kk-mode="postpone"
                data-kk-action="{{ $postponeAction }}"
                data-kk-reason-source="{{ $reasonFieldId }}"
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
            Odgodi
        </button>
    </div>
    <form method="POST" action="{{ $cancelAction }}" class="kk-published-action kk-published-action-cancel">
        @csrf
        <div class="kk-published-field">
            <label for="{{ $cancelFieldId }}">Razlog otkazivanja (opciono)</label>
            <textarea id="{{ $cancelFieldId }}" name="cancellation_reason" rows="2">{{ old('cancellation_reason') }}</textarea>
        </div>
        <button type="submit" class="px-3 py-1.5 border border-red-300 rounded-md text-red-700 hover:bg-red-50">
            Otkaži održavanje
        </button>
    </form>
</div>
