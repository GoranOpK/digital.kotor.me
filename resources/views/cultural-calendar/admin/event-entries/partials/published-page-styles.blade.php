<style>
    .kk-published-page.kk-shell { max-width: 960px; margin-left: auto; margin-right: auto; width: 100%; box-sizing: border-box; }
    .kk-published-card { width: 100%; max-width: none; box-sizing: border-box; }
    .kk-published-page h1,
    .kk-published-page h2,
    .kk-published-page .kk-published-status { text-align: left; }
    .kk-published-save { display: flex; justify-content: flex-end; margin-top: 1.5rem; }
    .kk-published-field label { display: block; font-size: .875rem; font-weight: 500; color: #374151; margin-bottom: 6px; }
    .kk-published-field textarea,
    .kk-published-field input[type="date"],
    .kk-published-field input[type="time"],
    .kk-published-field select,
    .kk-published-page .kk-published-card select {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        padding: 10px 14px;
        line-height: 1.45;
    }
    .kk-published-field textarea,
    .kk-published-page .kk-published-card textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        min-height: 6.5rem;
        resize: vertical;
    }
    .kk-published-actions { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; align-items: stretch; width: 100%; }
    .kk-published-actions-stack { grid-template-columns: 1fr; }
    .kk-published-action {
        display: flex; flex-direction: column; gap: 10px;
        border-radius: 8px; padding: 12px; box-sizing: border-box; min-width: 0; width: 100%;
    }
    .kk-published-action-postpone { border: 1px solid #fde68a; background: rgba(255, 251, 235, 0.4); }
    .kk-published-action-cancel { border: 1px solid #fecaca; background: rgba(254, 242, 242, 0.4); }
    .kk-published-action .kk-published-field { flex: 1 1 auto; display: flex; flex-direction: column; }
    .kk-published-action textarea { flex: 1 1 auto; width: 100%; min-height: 6.5rem; height: 6.5rem; }
    .kk-published-action button { align-self: flex-start; min-height: 40px; margin-top: auto; }
    .kk-published-occ { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; width: 100%; box-sizing: border-box; }
    .kk-published-occ-meta { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .kk-published-occ-meta dt { font-size: .8rem; font-weight: 600; color: #6b7280; margin: 0 0 4px; }
    .kk-published-occ-meta dd { margin: 0; color: #111827; font-size: .95rem; }
    .kk-published-resume { width: 100%; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; background: #f9fafb; box-sizing: border-box; }
    .kk-published-resume-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) auto; gap: 12px; align-items: end; }
    .kk-published-resume-grid .kk-published-check { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; }
    @media (max-width: 640px) {
        .kk-published-actions,
        .kk-published-occ-meta,
        .kk-published-resume-grid { grid-template-columns: 1fr; }
        .kk-published-action button,
        .kk-published-page .kk-published-card button { width: 100%; }
        .kk-published-page .kk-published-card .flex button,
        .kk-published-page .kk-published-card .kk-published-save button { width: auto; }
        .kk-published-save { justify-content: flex-end; }
    }
</style>
