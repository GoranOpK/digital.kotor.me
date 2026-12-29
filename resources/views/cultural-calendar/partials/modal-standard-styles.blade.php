@once
<style>
    .kk-modal,
    .kk-occ-dialog,
    .kk-gen-dialog,
    .kk-day-dialog {
        position: fixed;
        inset: 0;
        margin: auto;
        height: fit-content;
        max-height: calc(100dvh - 1.5rem);
        width: min(42rem, calc(100vw - 1.5rem));
        max-width: calc(100vw - 1.5rem);
        border: 0;
        padding: 0;
        border-radius: 12px;
        background: #fff;
        color: #111827;
        box-shadow: 0 16px 40px rgba(17, 24, 39, 0.28);
        overflow: hidden;
    }
    .kk-modal.kk-modal-wide,
    .kk-gen-dialog {
        width: min(960px, calc(100vw - 1.5rem));
    }
    .kk-modal.kk-modal-day,
    .kk-day-dialog {
        width: min(36rem, calc(100vw - 1.5rem));
    }
    .kk-modal[open],
    .kk-occ-dialog[open],
    .kk-gen-dialog[open],
    .kk-day-dialog[open] {
        display: flex;
        flex-direction: column;
    }
    .kk-modal::backdrop,
    .kk-occ-dialog::backdrop,
    .kk-gen-dialog::backdrop,
    .kk-day-dialog::backdrop {
        background: rgba(17, 24, 39, 0.55);
    }
    .kk-modal-panel,
    .kk-occ-dialog-panel,
    .kk-gen-panel,
    .kk-day-dialog-panel {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        width: 100%;
        max-height: calc(100dvh - 1.5rem);
        overflow: hidden;
        padding: 16px;
        box-sizing: border-box;
    }
    .kk-modal-head,
    .kk-occ-dialog-head,
    .kk-gen-head,
    .kk-day-dialog-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex: 0 0 auto;
        margin: 0 0 12px;
        text-align: left;
    }
    .kk-modal-head h2,
    .kk-modal-head h3,
    .kk-occ-dialog-head h3,
    .kk-gen-head h3,
    .kk-day-dialog-head h2 {
        margin: 0;
        flex: 1 1 auto;
        min-width: 0;
        text-align: left;
        font-size: 1.15rem;
        font-weight: 700;
        color: #7a0f17;
    }
    .kk-modal-close,
    .kk-occ-dialog-head .kk-occ-btn,
    .kk-gen-head .kk-gen-btn,
    .kk-day-dialog-close {
        flex: 0 0 auto;
        margin-left: auto;
        width: auto;
        min-height: 44px;
        padding: 10px 16px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        background: #fff;
        color: #111827;
        border: 1px solid #d1d5db;
    }
    .kk-modal-form {
        display: flex;
        flex-direction: column;
        min-height: 0;
        flex: 1 1 auto;
    }
    .kk-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow: auto;
    }
    .kk-modal-actions,
    .kk-occ-dialog-actions,
    .kk-postpone-actions,
    .kk-gen-actions,
    .kk-day-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        flex: 0 0 auto;
        margin-top: 16px;
    }
    .kk-modal-actions[hidden],
    .kk-occ-dialog-actions[hidden],
    .kk-postpone-actions[hidden],
    .kk-gen-actions[hidden],
    .kk-day-actions[hidden] {
        display: none !important;
    }
    .kk-modal input[type="date"],
    .kk-modal input[type="time"],
    .kk-modal input[type="number"],
    .kk-modal input[type="text"],
    .kk-modal select,
    .kk-modal textarea,
    .kk-occ-dialog input[type="date"],
    .kk-occ-dialog input[type="time"],
    .kk-occ-dialog input[type="text"],
    .kk-occ-dialog select,
    .kk-occ-dialog textarea,
    .kk-gen-dialog input[type="date"],
    .kk-gen-dialog input[type="time"],
    .kk-gen-dialog input[type="number"],
    .kk-gen-dialog input[type="text"],
    .kk-gen-dialog select {
        width: 100%;
        min-height: 40px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        padding: 0 10px;
        box-sizing: border-box;
    }
    .kk-modal textarea,
    .kk-occ-dialog textarea {
        min-height: 6.5rem;
        padding: 10px;
        resize: vertical;
    }
    .kk-modal input[type="checkbox"],
    .kk-occ-dialog input[type="checkbox"],
    .kk-gen-dialog input[type="checkbox"] {
        width: 16px;
        height: 16px;
        min-width: 16px;
        min-height: 16px;
        margin: 0;
        accent-color: #7a0f17;
    }
    @media (max-width: 640px) {
        .kk-modal,
        .kk-occ-dialog,
        .kk-gen-dialog,
        .kk-day-dialog,
        .kk-modal.kk-modal-wide,
        .kk-modal.kk-modal-day {
            width: calc(100vw - 1.5rem);
            max-height: calc(100dvh - 1.5rem);
        }
        .kk-modal-panel,
        .kk-occ-dialog-panel,
        .kk-gen-panel,
        .kk-day-dialog-panel {
            max-height: calc(100dvh - 1.5rem);
        }
        .kk-modal-head,
        .kk-occ-dialog-head,
        .kk-gen-head,
        .kk-day-dialog-head {
            align-items: flex-start;
        }
        .kk-modal-actions .kk-occ-btn,
        .kk-modal-actions .kk-gen-btn,
        .kk-occ-dialog-actions .kk-occ-btn,
        .kk-postpone-actions .kk-occ-btn,
        .kk-gen-actions .kk-gen-btn,
        .kk-day-actions .kk-day-action {
            width: 100%;
        }
    }
</style>
@endonce
