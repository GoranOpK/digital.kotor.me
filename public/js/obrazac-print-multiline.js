/**
 * Print/PDF expansion: mirror textarea values into print-only blocks.
 * Chromium/Edge print keeps textarea box height and clips overflow; mirrors expand.
 * Text inputs stay in their table cells. Mirroring them made financial tables
 * match the long-text layout and stack their columns.
 * Scope: only roots marked [data-print-expand-multiline].
 */
(function () {
    'use strict';

    var ROOT_SEL = '[data-print-expand-multiline]';
    var MIRROR_CLASS = 'print-multiline-value';
    var FIELD_SEL = 'textarea';

    function isPrintField(el) {
        return !!(el && el.tagName === 'TEXTAREA');
    }

    function ensureMirror(field) {
        var next = field.nextElementSibling;
        if (next && next.classList && next.classList.contains(MIRROR_CLASS)) {
            return next;
        }
        var mirror = document.createElement('div');
        mirror.className = MIRROR_CLASS;
        mirror.setAttribute('aria-hidden', 'true');
        field.insertAdjacentElement('afterend', mirror);
        return mirror;
    }

    function syncOne(field) {
        var mirror = ensureMirror(field);
        mirror.textContent = field.value || '';
        if ((field.value || '') === '') {
            mirror.classList.add('is-empty');
        } else {
            mirror.classList.remove('is-empty');
        }
    }

    function syncAll(root) {
        var list = root.querySelectorAll(FIELD_SEL);
        for (var i = 0; i < list.length; i++) {
            if (isPrintField(list[i])) {
                syncOne(list[i]);
            }
        }
    }

    function bindRoot(root) {
        if (root.getAttribute('data-print-expand-bound') === '1') {
            return;
        }
        root.setAttribute('data-print-expand-bound', '1');
        syncAll(root);
        root.addEventListener('input', function (event) {
            if (isPrintField(event.target)) {
                syncOne(event.target);
            }
        });
        root.addEventListener('focusin', function (event) {
            if (isPrintField(event.target)) {
                syncOne(event.target);
            }
        });
    }

    function init() {
        var roots = document.querySelectorAll(ROOT_SEL);
        for (var i = 0; i < roots.length; i++) {
            bindRoot(roots[i]);
        }
    }

    function syncAllRoots() {
        var roots = document.querySelectorAll(ROOT_SEL);
        for (var i = 0; i < roots.length; i++) {
            syncAll(roots[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.addEventListener('beforeprint', syncAllRoots);
    // Edge/Chromium headless --print-to-pdf: ensure mirrors exist before capture.
    window.addEventListener('load', function () {
        init();
        syncAllRoots();
    });

    // Expose for test harness / late dynamic rows.
    window.obrazacPrintMultiline = {
        sync: syncAllRoots,
        init: init
    };
})();
