<style>
    /* SIS LSPP Admin UI/UX Polish — Light & Dark Mode Safe */
    .fi-ta-ctn {
        border-radius: 0.875rem !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.03) !important;
    }

    .fi-ta-table thead {
        position: sticky;
        top: 0;
        z-index: 5;
    }

    .fi-ta-table thead th.fi-ta-header-cell {
        background-color: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        font-size: 0.71rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.035em;
        text-transform: uppercase;
        color: #475569 !important;
        padding: 0.5rem 0.6rem !important;
        white-space: nowrap;
    }

    html.dark .fi-ta-table thead th.fi-ta-header-cell {
        background-color: #1e293b !important;
        border-bottom-color: #334155 !important;
        color: #cbd5e1 !important;
    }

    .fi-ta-table tbody tr.fi-ta-row {
        transition: background-color 120ms ease;
    }

    .fi-ta-table tbody tr.fi-ta-row:hover td {
        background-color: rgba(37, 99, 235, 0.045) !important;
    }

    html.dark .fi-ta-table tbody tr.fi-ta-row:hover td {
        background-color: rgba(59, 130, 246, 0.1) !important;
    }

    /* Compact single-line rows with comfortable breathing room (kills Filament py-4 on TextColumn AND IconColumn!) */
    .fi-ta-table tbody tr.fi-ta-row td {
        padding: 0.48rem 0.6rem !important;
        vertical-align: middle;
        font-size: 0.8125rem;
        line-height: 1.35rem;
        white-space: nowrap;
    }

    .fi-ta-table .fi-ta-text:not(.fi-inline),
    .fi-ta-table .fi-ta-icon:not(.fi-inline),
    .fi-ta-table .fi-ta-col {
        padding: 0 !important;
    }

    .fi-ta-table tbody tr.fi-ta-row td .fi-badge {
        padding-top: 0.14rem;
        padding-bottom: 0.14rem;
        font-size: 0.72rem;
        font-weight: 600;
    }

    .fi-ta-cell-text,
    .fi-ta-col-wrp {
        font-variant-numeric: tabular-nums;
    }

    /* Unified, crisp outlined Table Row Actions (Light & Dark Mode Safe) */
    .fi-ta-actions-cell {
        text-align: right;
        white-space: nowrap;
    }

    .fi-ta-actions {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 0.375rem !important;
        flex-wrap: nowrap !important;
    }

    .fi-ta-actions .fi-btn {
        min-height: 1.72rem !important;
        padding: 0.2rem 0.52rem !important;
        border-radius: 0.45rem !important;
        font-size: 0.74rem !important;
        font-weight: 600 !important;
        line-height: 1.1rem !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #ffffff !important;
        color: #334155 !important;
        transition: background-color 120ms ease, border-color 120ms ease, color 120ms ease;
    }

    .fi-ta-actions .fi-btn:hover {
        background-color: #f1f5f9 !important;
        border-color: #94a3b8 !important;
        color: #0f172a !important;
    }

    html.dark .fi-ta-actions .fi-btn {
        border: 1px solid rgba(148, 163, 184, 0.34) !important;
        background-color: rgba(30, 41, 59, 0.85) !important;
        color: #e2e8f0 !important;
    }

    html.dark .fi-ta-actions .fi-btn:hover {
        background-color: rgba(51, 65, 85, 0.95) !important;
        border-color: rgba(148, 163, 184, 0.55) !important;
        color: #f8fafc !important;
    }

    /* Semantic button tints */
    .fi-ta-actions .fi-btn.fi-color-warning {
        border-color: #f59e0b !important;
        background-color: rgba(245, 158, 11, 0.08) !important;
        color: #b45309 !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-warning {
        border-color: rgba(245, 158, 11, 0.5) !important;
        background-color: rgba(245, 158, 11, 0.14) !important;
        color: #fcd34d !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-warning:hover {
        background-color: rgba(245, 158, 11, 0.24) !important;
        border-color: rgba(251, 191, 36, 0.7) !important;
    }

    .fi-ta-actions .fi-btn.fi-color-info {
        border-color: #0284c7 !important;
        background-color: rgba(14, 165, 233, 0.08) !important;
        color: #0369a1 !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-info {
        border-color: rgba(56, 189, 248, 0.5) !important;
        background-color: rgba(14, 165, 233, 0.14) !important;
        color: #7dd3fc !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-info:hover {
        background-color: rgba(14, 165, 233, 0.24) !important;
        border-color: rgba(125, 211, 252, 0.7) !important;
    }

    .fi-ta-actions .fi-btn.fi-color-success {
        border-color: #10b981 !important;
        background-color: rgba(16, 185, 129, 0.08) !important;
        color: #047857 !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-success {
        border-color: rgba(52, 211, 153, 0.5) !important;
        background-color: rgba(16, 185, 129, 0.14) !important;
        color: #6ee7b7 !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-success:hover {
        background-color: rgba(16, 185, 129, 0.24) !important;
        border-color: rgba(110, 231, 183, 0.7) !important;
    }

    .fi-ta-actions .fi-btn.fi-color-danger {
        border-color: #f43f5e !important;
        background-color: rgba(244, 63, 94, 0.08) !important;
        color: #be123c !important;
    }
    html.dark .fi-ta-actions .fi-btn.fi-color-danger {
        border-color: rgba(251, 113, 133, 0.5) !important;
        background-color: rgba(244, 63, 94, 0.14) !important;
        color: #fda4af !important;
    }

    .fi-ta-actions .fi-btn svg {
        width: 0.9rem !important;
        height: 0.9rem !important;
    }

    .fi-ta-actions .fi-link {
        font-size: 0.76rem !important;
        font-weight: 600 !important;
        white-space: nowrap;
    }

    /* Prevent duplicate browser/picker-icon carets while keeping Filament's single SVG chevron */
    .fi-pagination-records-per-page-select select,
    select.fi-select-input {
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
    }

    .fi-pagination-records-per-page-select select::picker-icon,
    select.fi-select-input::picker-icon {
        display: none !important;
    }

    /* Ensure Tippy tooltips stay high-contrast in both Light & Dark themes */
    .tippy-box,
    .tippy-box[data-theme~='dark'],
    .tippy-box[data-theme~='light'] {
        background-color: #0f172a !important;
        color: #f8fafc !important;
        border: 1px solid rgba(148, 163, 184, 0.35) !important;
        font-size: 0.78rem !important;
        line-height: 1.45 !important;
        border-radius: 0.5rem !important;
        opacity: 1 !important;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.3) !important;
    }

    html.dark .tippy-box,
    html.dark .tippy-box[data-theme~='dark'],
    html.dark .tippy-box[data-theme~='light'] {
        background-color: #1e293b !important;
        border-color: #475569 !important;
    }

    .tippy-box .tippy-content,
    .tippy-box .tippy-content * {
        color: #f8fafc !important;
        padding: 0.45rem 0.65rem !important;
    }

    .tippy-box[data-placement^='top'] > .tippy-arrow::before {
        border-top-color: #0f172a !important;
    }
    html.dark .tippy-box[data-placement^='top'] > .tippy-arrow::before {
        border-top-color: #1e293b !important;
    }

    .tippy-box[data-placement^='bottom'] > .tippy-arrow::before {
        border-bottom-color: #0f172a !important;
    }
    html.dark .tippy-box[data-placement^='bottom'] > .tippy-arrow::before {
        border-bottom-color: #1e293b !important;
    }

    /* Inline Header Helper Icon */
    .sis-col-header {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        vertical-align: middle;
    }

    .sis-help-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 15px;
        height: 15px;
        color: #94a3b8;
        cursor: help;
        border-radius: 9999px;
        transition: color 120ms ease, background-color 120ms ease;
        flex-shrink: 0;
        text-transform: none;
        letter-spacing: normal;
        font-weight: 400;
    }

    .sis-help-icon:hover,
    .sis-help-icon:focus-visible {
        color: #2563eb;
        background-color: rgba(37, 99, 235, 0.12);
        outline: none;
    }

    html.dark .sis-help-icon {
        color: #64748b;
    }

    html.dark .sis-help-icon:hover,
    html.dark .sis-help-icon:focus-visible {
        color: #60a5fa;
        background-color: rgba(96, 165, 250, 0.18);
    }

    /* Page Help Modal */
    .sis-help-modal {
        display: flex;
        flex-direction: column;
        gap: 0.875rem;
        font-size: 0.875rem;
        line-height: 1.55;
        color: #334155;
    }

    html.dark .sis-help-modal {
        color: #cbd5e1;
    }

    .sis-help-intro {
        padding: 0.75rem 0.9rem;
        border-radius: 0.625rem;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        font-size: 0.84rem;
    }

    html.dark .sis-help-intro {
        background: rgba(37, 99, 235, 0.15);
        border-color: rgba(59, 130, 246, 0.35);
        color: #bfdbfe;
    }

    .sis-help-list {
        display: grid;
        gap: 0.625rem;
    }

    .sis-help-item {
        padding: 0.7rem 0.85rem;
        border-radius: 0.625rem;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    html.dark .sis-help-item {
        border-color: #334155;
        background: rgba(30, 41, 59, 0.65);
    }

    .sis-help-item strong {
        display: block;
        color: #0f172a;
        font-size: 0.84rem;
        margin-bottom: 0.15rem;
    }

    html.dark .sis-help-item strong {
        color: #f1f5f9;
    }

    .sis-help-item span {
        color: #475569;
        font-size: 0.81rem;
    }

    html.dark .sis-help-item span {
        color: #94a3b8;
    }
</style>
