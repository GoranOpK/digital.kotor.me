@once
<style>
    .kk-featured-block {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 0.375rem;
        padding: 12px 14px;
        box-sizing: border-box;
    }
    .kk-featured-block-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .kk-featured-block-main {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
        flex: 1 1 14rem;
    }
    .kk-featured-star {
        flex: 0 0 auto;
        width: 20px;
        height: 20px;
        margin-top: 1px;
        color: #b91c1c;
    }
    .kk-featured-star svg {
        display: block;
        width: 20px;
        height: 20px;
    }
    .kk-featured-copy {
        min-width: 0;
    }
    .kk-featured-title {
        margin: 0;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.35;
        color: #111827;
    }
    .kk-featured-help {
        margin: 2px 0 0;
        font-size: 0.8125rem;
        line-height: 1.4;
        color: #6b7280;
    }
    .kk-featured-side {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex: 0 0 auto;
        margin-left: auto;
    }
    .kk-featured-badge {
        display: inline-flex;
        align-items: center;
        max-width: 100%;
        padding: 3px 8px;
        border-radius: 999px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #374151;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }
    .kk-featured-badge-pending {
        border-color: #fcd34d;
        background: #fffbeb;
        color: #92400e;
    }
    .kk-featured-badge-accepted {
        border-color: #86efac;
        background: #f0fdf4;
        color: #166534;
    }
    .kk-featured-badge-rejected {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }
    .kk-featured-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 44px;
        height: 24px;
        flex: 0 0 auto;
        cursor: pointer;
    }
    .kk-featured-switch input {
        position: absolute;
        inset: 0;
        width: 44px;
        height: 24px;
        margin: 0;
        opacity: 0;
        cursor: pointer;
        z-index: 1;
    }
    .kk-featured-switch-track {
        display: block;
        width: 44px;
        height: 24px;
        border-radius: 999px;
        background: #d1d5db;
        box-sizing: border-box;
        transition: background-color 0.15s ease;
    }
    .kk-featured-switch-thumb {
        display: block;
        width: 18px;
        height: 18px;
        margin: 3px;
        border-radius: 999px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(17, 24, 39, 0.18);
        transition: transform 0.15s ease;
    }
    .kk-featured-switch input:checked + .kk-featured-switch-track {
        background: #b91c1c;
    }
    .kk-featured-switch input:checked + .kk-featured-switch-track .kk-featured-switch-thumb {
        transform: translateX(20px);
    }
    .kk-featured-switch input:focus-visible + .kk-featured-switch-track,
    .kk-featured-switch:focus-within .kk-featured-switch-track {
        outline: 2px solid #b91c1c;
        outline-offset: 2px;
    }
    .kk-featured-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .kk-featured-actions form {
        margin: 0;
    }
    .kk-featured-action-btn {
        padding: 6px 12px;
        border-radius: 0.375rem;
        font-weight: 600;
        font-size: 0.875rem;
        line-height: 1.25;
        cursor: pointer;
        background: #fff;
    }
    .kk-featured-action-btn:focus-visible {
        outline: 2px solid #b91c1c;
        outline-offset: 2px;
    }
    .kk-featured-action-primary {
        border: 1px solid #b91c1c;
        color: #b91c1c;
    }
    .kk-featured-action-primary:hover {
        background: #fef2f2;
    }
    .kk-featured-action-muted {
        border: 1px solid #9ca3af;
        color: #1f2937;
    }
    .kk-featured-action-muted:hover {
        background: #f9fafb;
    }
    .kk-featured-action-accept {
        border: 1px solid #16a34a;
        color: #166534;
    }
    .kk-featured-action-accept:hover {
        background: #f0fdf4;
    }
    @media (max-width: 640px) {
        .kk-featured-block {
            padding: 12px;
        }
        .kk-featured-block-row {
            align-items: flex-start;
        }
        .kk-featured-side {
            width: 100%;
            margin-left: 0;
            justify-content: flex-end;
        }
        .kk-featured-actions {
            justify-content: flex-end;
        }
    }
</style>
@endonce
