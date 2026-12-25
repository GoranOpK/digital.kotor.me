@php
    $kkExpiryToday = now(config('app.timezone'))->toDateString();
    $kkExpiryNow = now(config('app.timezone'))->format('Y-m-d H:i:s');
@endphp
<script>
window.kkOccurrenceExpiry = window.kkOccurrenceExpiry || {
    today: @json($kkExpiryToday),
    now: @json($kkExpiryNow),
    expiredMessage: 'Održavanje kojem je vrijeme isteklo nije dozvoljeno.',
    currentNow: function () {
        try {
            return new Date().toLocaleString('sv-SE', { timeZone: 'Europe/Belgrade' }).replace('T', ' ');
        } catch (e) {
            return this.now;
        }
    },
    isExpired: function (datum, vrijemeDo) {
        if (!datum) return false;
        var end = vrijemeDo ? (datum + ' ' + String(vrijemeDo).slice(0, 5) + ':00') : (datum + ' 23:59:59');
        return this.currentNow() > end;
    },
    applyMinDates: function (root) {
        (root || document).querySelectorAll('input[type="date"][data-kk-expiry-date]').forEach(function (input) {
            input.min = window.kkOccurrenceExpiry.today;
        });
    },
    rowsExpired: function (rows) {
        for (var i = 0; i < (rows || []).length; i++) {
            var row = rows[i] || {};
            if (this.isExpired(row.datum, row.cjelodnevno ? '' : row.vrijeme_do)) return true;
        }
        return false;
    },
    firstExpiredIn: function (root) {
        var scope = root || document;
        var dates = scope.querySelectorAll('input[type="date"][data-kk-expiry-date]');
        for (var i = 0; i < dates.length; i++) {
            var input = dates[i];
            if (!input.value || input.disabled) continue;
            var box = input.closest('tr, form, dialog, [data-kk-occ-dialog], [data-kk-gen-slot]') || scope;
            var allDay = box.querySelector('input[name="cjelodnevno"], input[data-kk-occ-field-allday], input[data-row-allday], input[data-slot-allday], input[data-kk-cjelodnevno]');
            var end = box.querySelector('input[name="vrijeme_do"], input[data-kk-occ-field-to], input[data-row-to], input[data-slot-to], input[data-kk-vrijeme-do]');
            var vrijemeDo = (allDay && allDay.checked) ? '' : (end ? end.value : '');
            if (this.isExpired(input.value, vrijemeDo)) {
                return input;
            }
        }
        return null;
    }
};
document.addEventListener('DOMContentLoaded', function () {
    window.kkOccurrenceExpiry.applyMinDates(document);
});
document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !window.kkOccurrenceExpiry) return;
    if (!form.querySelector('[data-kk-expiry-date]')) return;
    if (window.kkOccurrenceExpiry.firstExpiredIn(form)) {
        event.preventDefault();
        event.stopPropagation();
        window.alert(window.kkOccurrenceExpiry.expiredMessage);
    }
}, true);
</script>
