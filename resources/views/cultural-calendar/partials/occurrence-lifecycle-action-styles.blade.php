<style>
    .kk-published-actions { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 16px; align-items: stretch; width: 100%; }
    .kk-published-actions-stack { grid-template-columns: 1fr; }
    .kk-published-action {
        display: flex; flex-direction: column; gap: 10px;
        border-radius: 8px; padding: 12px; box-sizing: border-box; min-width: 0; width: 100%;
    }
    .kk-published-action-postpone { border: 1px solid #fde68a; background: rgba(255, 251, 235, 0.4); }
    .kk-published-action-cancel { border: 1px solid #fecaca; background: rgba(254, 242, 242, 0.4); }
    .kk-published-action .kk-published-field { flex: 1 1 auto; display: flex; flex-direction: column; }
    .kk-published-field label { display: block; font-size: .875rem; font-weight: 500; color: #374151; margin-bottom: 6px; }
    .kk-published-action textarea {
        flex: 1 1 auto; width: 100%; min-height: 6.5rem; height: 6.5rem;
        box-sizing: border-box; border: 1px solid #d1d5db; border-radius: 8px;
        background: #fff; color: #111827; padding: 10px 14px; line-height: 1.45; resize: vertical;
    }
    .kk-published-action button { align-self: flex-start; min-height: 40px; margin-top: auto; }
    @media (max-width: 640px) {
        .kk-published-actions { grid-template-columns: 1fr; }
        .kk-published-action button { width: 100%; }
    }
</style>
