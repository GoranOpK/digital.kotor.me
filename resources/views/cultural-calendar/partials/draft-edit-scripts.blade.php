@php
    $draftEditFormId = $draftEditFormId ?? 'kk-draft-edit-form';
    $draftEditStashUrl = $draftEditStashUrl ?? null;
    $draftEditActionField = $draftEditActionField ?? 'editor_action';
@endphp
<script>
(function () {
    var form = document.getElementById(@json($draftEditFormId));
    var stashUrl = @json($draftEditStashUrl);
    if (!form || !stashUrl) {
        return;
    }

    window.kkDraftEditStash = function () {
        var data = new FormData(form);
        data.delete('_method');
        document.querySelectorAll('[form="' + form.id + '"]').forEach(function (field) {
            if (!field.name || field.disabled) {
                return;
            }
            if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
                return;
            }
            if (field.type === 'file') {
                if (field.files && field.files[0]) {
                    data.set(field.name, field.files[0]);
                } else {
                    data.delete(field.name);
                }
                return;
            }
            data.set(field.name, field.value);
        });
        form.querySelectorAll('input[type="file"]').forEach(function (field) {
            if (!field.name) {
                return;
            }
            if (!field.files || !field.files[0]) {
                data.delete(field.name);
            }
        });
        return fetch(stashUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: data
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('stash');
            }
            return response.json();
        });
    };

    function bindHelperForm(helperForm) {
        if (helperForm.getAttribute('data-kk-draft-stash-bound') === '1') {
            return;
        }
        helperForm.setAttribute('data-kk-draft-stash-bound', '1');
        helperForm.addEventListener('submit', function (event) {
            if (helperForm.getAttribute('data-kk-draft-stashed') === '1') {
                return;
            }
            if (event.defaultPrevented) {
                return;
            }
            event.preventDefault();
            window.kkDraftEditStash().then(function () {
                helperForm.setAttribute('data-kk-draft-stashed', '1');
                helperForm.submit();
            }).catch(function () {
                helperForm.removeAttribute('data-kk-draft-stashed');
            });
        });
    }

    document.querySelectorAll('form[data-kk-draft-helper]').forEach(bindHelperForm);

    var actionField = form.querySelector('[data-kk-draft-action]');
    form.addEventListener('submit', function (event) {
        var submitter = event.submitter;
        var action = 'draft';
        if (submitter && submitter.getAttribute('data-kk-draft-action-value')) {
            action = String(submitter.getAttribute('data-kk-draft-action-value'));
        } else if (actionField && (actionField.value === 'publish' || actionField.value === 'submit')) {
            action = String(actionField.value);
        }
        if (actionField) {
            actionField.value = action === 'publish' || action === 'submit' ? action : 'draft';
        }
        var withoutFeaturing = form.querySelector('[data-kk-publish-without-featuring]');
        if (withoutFeaturing) {
            withoutFeaturing.value = submitter && submitter.hasAttribute('data-kk-publish-without-featuring-action') ? '1' : '0';
        }
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.disabled = true;
        });
        document.querySelectorAll('button[form="' + form.id + '"]').forEach(function (button) {
            button.disabled = true;
        });
    });

    form.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') {
            return;
        }
        var tag = event.target && event.target.tagName;
        if (tag === 'TEXTAREA' || tag === 'BUTTON') {
            return;
        }
        event.preventDefault();
        if (actionField) {
            actionField.value = 'draft';
        }
    });
})();
</script>
