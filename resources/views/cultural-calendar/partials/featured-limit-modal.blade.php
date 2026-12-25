@php
    $featuredLimit = (bool) session('featured_limit');
    $featuredLimitAction = session('featured_limit_action');
    $featuredLimitEntryId = session('featured_limit_entry_id');
    $featuredLimitEntry = $featuredLimitEntryId
        ? \App\Models\CulturalEventEntry::query()->find($featuredLimitEntryId)
        : ($entry ?? null);
@endphp
<dialog id="kk-featured-limit-dialog" class="kk-modal" aria-labelledby="kk-featured-limit-title" @if($featuredLimit) data-kk-featured-limit-open @endif>
    <div class="kk-modal-panel">
        <div class="kk-modal-head">
            <h2 id="kk-featured-limit-title">Isticanje događaja</h2>
            <button type="button" class="kk-modal-close" data-kk-featured-limit-close>Zatvori</button>
        </div>
        <div class="kk-modal-body">
            <p class="mb-0 text-sm text-gray-800">Trenutno su istaknuta tri događaja. Novi događaj možete objaviti bez isticanja ili odustati i osloboditi jedno mjesto.</p>
        </div>
        <div class="kk-modal-actions">
            <button type="button" class="kk-occ-btn kk-occ-btn-secondary" data-kk-featured-limit-close>Odustani</button>
            @if(($featuredLimitAction === 'publish' || $featuredLimitAction === 'approve') && $featuredLimitEntry)
                <form method="POST" action="{{ $featuredLimitAction === 'approve' ? route('cultural-event-entries.approve', $featuredLimitEntry) : route('cultural-event-entries.publish', $featuredLimitEntry) }}">
                    @csrf
                    <input type="hidden" name="publish_without_featuring" value="1">
                    <button type="submit" class="kk-occ-btn kk-occ-btn-primary">Objavi bez isticanja</button>
                </form>
            @else
                <button type="button" class="kk-occ-btn kk-occ-btn-primary" data-kk-featured-limit-publish>Objavi bez isticanja</button>
            @endif
        </div>
    </div>
</dialog>
<script>
(function () {
    var dialog = document.getElementById('kk-featured-limit-dialog');
    if (! dialog) {
        return;
    }
    function openDialog() {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }
    function closeDialog() {
        if (typeof dialog.close === 'function') {
            dialog.close();
        }
    }
    dialog.querySelectorAll('[data-kk-featured-limit-close]').forEach(function (button) {
        button.addEventListener('click', closeDialog);
    });
    var publishWithout = dialog.querySelector('[data-kk-featured-limit-publish]');
    if (publishWithout) {
        publishWithout.addEventListener('click', function () {
            var form = document.getElementById('editor-event-create-form');
            if (! form) {
                closeDialog();
                return;
            }
            var featured = form.querySelector('input[type="checkbox"][name="featured"]');
            if (featured) {
                featured.checked = false;
            }
            var hiddenFeatured = form.querySelector('input[type="hidden"][name="featured"]');
            if (hiddenFeatured) {
                hiddenFeatured.value = '0';
            }
            var flag = form.querySelector('[data-kk-publish-without-featuring]');
            if (! flag) {
                flag = document.createElement('input');
                flag.type = 'hidden';
                flag.name = 'publish_without_featuring';
                flag.setAttribute('data-kk-publish-without-featuring', '1');
                form.appendChild(flag);
            }
            flag.value = '1';
            var actionField = form.querySelector('[data-kk-editor-action]');
            if (actionField) {
                actionField.setAttribute('name', 'editor_action');
                actionField.value = 'publish';
            }
            form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                button.disabled = false;
            });
            closeDialog();
            form.requestSubmit();
        });
    }
    if (dialog.hasAttribute('data-kk-featured-limit-open')) {
        openDialog();
    }
})();
</script>
