<style>
/* =====================================================================
   DONLIM HR - CUSTOM COMPONENT STYLES FOR FILAMENT (LIGHT & DARK MODE)
   ===================================================================== */

html {
    font-size: 17px;
}

/* 1. LEMBAR JAWABAN URAIAN (HASIL UJIAN) */
.uraian-container {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.uraian-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.uraian-badge-soal {
    display: inline-block;
    background-color: #1e293b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11px;
    padding: 2px 10px;
    border-radius: 9999px;
}
.dark .uraian-badge-soal,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-badge-soal {
    background-color: #334155 !important;
    color: #f8fafc !important;
}
.uraian-badge-maks {
    display: inline-block;
    background-color: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
    font-weight: 700;
    font-size: 11px;
    padding: 2px 10px;
    border-radius: 9999px;
}
.dark .uraian-badge-maks,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-badge-maks {
    background-color: rgba(6, 95, 70, 0.4) !important;
    color: #6ee7b7 !important;
    border-color: rgba(16, 185, 129, 0.4) !important;
}
.uraian-pertanyaan {
    font-weight: 700;
    color: #0f172a;
    font-size: 14px;
    line-height: 1.5;
}
.dark .uraian-pertanyaan,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-pertanyaan {
    color: #f8fafc !important;
}
.uraian-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 5px;
}
.dark .uraian-label,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-label {
    color: #94a3b8 !important;
}
.uraian-box-jawaban {
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 13px;
    color: #0f172a;
    line-height: 1.5;
    white-space: pre-wrap;
}
.dark .uraian-box-jawaban,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-box-jawaban {
    background-color: #27272a !important;
    border-color: #3f3f46 !important;
    color: #f4f4f5 !important;
}
.uraian-box-empty {
    background-color: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 12px;
    color: #dc2626;
    font-style: italic;
}
.dark .uraian-box-empty,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-box-empty {
    background-color: rgba(220, 38, 38, 0.15) !important;
    border-color: rgba(239, 68, 68, 0.35) !important;
    color: #fca5a5 !important;
}
.uraian-label-kunci {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #047857;
    margin-bottom: 5px;
}
.dark .uraian-label-kunci,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-label-kunci {
    color: #34d399 !important;
}
.uraian-box-kunci {
    background-color: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 12px;
    color: #166534;
    line-height: 1.4;
    white-space: pre-wrap;
}
.dark .uraian-box-kunci,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .uraian-box-kunci {
    background-color: rgba(6, 95, 70, 0.25) !important;
    border-color: rgba(16, 185, 129, 0.3) !important;
    color: #a7f3d0 !important;
}

/* 2. NILAI AKHIR SUMMARY CARD (HASIL UJIAN) */
.nilai-akhir-card {
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 16px;
    text-align: center;
    margin-bottom: 6px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
.dark .nilai-akhir-card,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .nilai-akhir-card {
    background-color: #18181b !important;
    border-color: #27272a !important;
    box-shadow: none !important;
}
.nilai-akhir-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    margin-bottom: 2px;
}
.dark .nilai-akhir-label,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .nilai-akhir-label {
    color: #94a3b8 !important;
}
.nilai-akhir-score {
    font-size: 42px;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 8px;
}
.nilai-akhir-status {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-bottom: 6px;
}
.nilai-akhir-passing {
    font-size: 12px;
    color: #64748b;
}
.dark .nilai-akhir-passing,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .nilai-akhir-passing {
    color: #a1a1aa !important;
}
.dark .nilai-akhir-passing strong,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .nilai-akhir-passing strong {
    color: #ffffff !important;
}

/* 3. TEMPLATE DOWNLOAD BANNER (MODAL IMPORT) */
.template-download-banner {
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 6px;
}
.dark .template-download-banner,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .template-download-banner {
    background-color: #27272a !important;
    border-color: #3f3f46 !important;
}
.template-banner-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.template-banner-title {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
}
.dark .template-banner-title,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .template-banner-title {
    color: #f8fafc !important;
}
.template-banner-desc {
    font-size: 12px;
    color: #64748b;
    margin-top: 3px;
}
.dark .template-banner-desc,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .template-banner-desc {
    color: #a1a1aa !important;
}
.template-download-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    background-color: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 8px;
    color: #065f46;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.15s ease;
}
.template-download-btn:hover {
    background-color: #d1fae5;
    border-color: #6ee7b7;
}
.dark .template-download-btn,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .template-download-btn {
    background-color: rgba(6, 95, 70, 0.4) !important;
    border-color: rgba(16, 185, 129, 0.4) !important;
    color: #6ee7b7 !important;
}
.dark .template-download-btn:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .template-download-btn:hover {
    background-color: rgba(6, 95, 70, 0.6) !important;
}

/* 4. MODAL KELOLA & BUAT TOKEN UJIAN */
.token-modal-header-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e2e8f0;
}
.dark .token-modal-header-bar,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-header-bar {
    border-bottom-color: #27272a !important;
}
.token-modal-summary {
    font-size: 13px;
    color: #64748b;
}
.dark .token-modal-summary,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary {
    color: #94a3b8 !important;
}
.token-modal-summary strong,
.token-modal-summary span.ujian-title {
    font-weight: 700;
    color: #0f172a;
}
.dark .token-modal-summary strong,
.dark .token-modal-summary span.ujian-title,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary strong,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary span.ujian-title {
    color: #f8fafc !important;
}
.token-table-wrap {
    max-height: 55vh;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
}
.dark .token-table-wrap,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table-wrap {
    border-color: #27272a !important;
}
.token-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13px;
}
.token-table thead th {
    position: sticky;
    top: 0;
    z-index: 5;
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 14px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    white-space: nowrap;
}
.dark .token-table thead th,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table thead th {
    background-color: #18181b !important;
    border-bottom-color: #27272a !important;
    color: #a1a1aa !important;
}
.token-table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.15s ease;
}
.dark .token-table tbody tr,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr {
    border-bottom-color: #27272a !important;
}
.token-table tbody tr:hover {
    background-color: #f8fafc;
}
.dark .token-table tbody tr:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr:hover {
    background-color: rgba(255, 255, 255, 0.03) !important;
}
.token-table tbody td {
    padding: 10px 14px;
    vertical-align: middle;
}
.token-code-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-weight: 700;
    font-size: 13px;
    background: rgba(245, 158, 11, 0.12);
    color: #b45309;
    border: 1px solid rgba(245, 158, 11, 0.3);
    padding: 2px 8px;
    border-radius: 6px;
    letter-spacing: 0.05em;
    user-select: all;
}
.dark .token-code-badge,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-code-badge {
    background: rgba(245, 158, 11, 0.2) !important;
    color: #fbbf24 !important;
    border-color: rgba(245, 158, 11, 0.4) !important;
}
.token-form-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}
.dark .token-form-card,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-card {
    background: #18181b !important;
    border-color: #27272a !important;
    box-shadow: none !important;
}
.token-form-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.dark .token-form-label,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-label {
    color: #e4e4e7 !important;
}
.token-form-input {
    width: 100%;
    box-sizing: border-box;
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    background: #ffffff;
    color: #0f172a;
    outline: none;
    transition: all 0.15s ease;
}
.token-form-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}
.dark .token-form-input,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-input {
    background: #27272a !important;
    border-color: #3f3f46 !important;
    color: #ffffff !important;
}
.dark .token-form-input:focus,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-input:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25) !important;
}
.token-btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 8px;
    background: transparent;
    border: 1px solid #cbd5e1;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
}
.token-btn-secondary:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.dark .token-btn-secondary,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-secondary {
    background: #27272a !important;
    border-color: #3f3f46 !important;
    color: #d4d4d8 !important;
}
.dark .token-btn-secondary:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-secondary:hover {
    background: #3f3f46 !important;
    color: #ffffff !important;
}
.token-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 20px;
    font-size: 13px;
    font-weight: 600;
    border-radius: 8px;
    background: #2563eb;
    border: none;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.15s ease;
}
.token-btn-primary:hover {
    background: #1d4ed8;
}
.dark .token-btn-primary,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-primary {
    background: #2563eb !important;
    color: #ffffff !important;
}
.token-btn-random {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 14px;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.token-btn-random:hover {
    background: #e2e8f0;
}
.dark .token-btn-random,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-random {
    background: #27272a !important;
    border-color: #3f3f46 !important;
    color: #d4d4d8 !important;
}
.dark .token-btn-random:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-random:hover {
    background: #3f3f46 !important;
    color: #ffffff !important;
}

/* 5. PERMISSION MATRIX / MANAJEMEN HAK AKSES */
.perm-matrix-wrapper {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
}
.perm-top-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
}
.dark .perm-top-bar,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-top-bar {
    background-color: #18181b;
    border-color: #27272a;
}
.perm-counter-badge {
    font-size: 13px;
    color: #475569;
}
.dark .perm-counter-badge,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-counter-badge {
    color: #a1a1aa;
}
.perm-counter-val strong {
    color: #2563eb;
    font-size: 15px;
    font-weight: 700;
}
.dark .perm-counter-val strong,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-counter-val strong {
    color: #60a5fa;
}
.perm-top-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.perm-search-box {
    position: relative;
    min-width: 180px;
}
.perm-search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 14px;
    height: 14px;
    color: #94a3b8;
    pointer-events: none;
}
.perm-search-input {
    width: 100%;
    box-sizing: border-box;
    padding: 6px 12px 6px 30px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12px;
    background: #ffffff;
    color: #0f172a;
    outline: none;
    transition: all 0.15s ease;
}
.perm-search-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}
.dark .perm-search-input,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-search-input {
    background: #27272a;
    border-color: #3f3f46;
    color: #ffffff;
}
.dark .perm-search-input:focus,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-search-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
}
.perm-btn-toggle {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
}
.perm-btn-toggle:hover {
    background: #f1f5f9;
}
.dark .perm-btn-toggle,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-btn-toggle {
    background: #27272a;
    border-color: #3f3f46;
    color: #d4d4d8;
}
.dark .perm-btn-toggle:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-btn-toggle:hover {
    background: #3f3f46;
    color: #ffffff;
}
.perm-btn-danger {
    color: #dc2626;
}
.perm-btn-danger:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #b91c1c;
}
.dark .perm-btn-danger,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-btn-danger {
    color: #f87171;
}
.dark .perm-btn-danger:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-btn-danger:hover {
    background: rgba(220, 38, 38, 0.2);
    border-color: rgba(239, 68, 68, 0.4);
    color: #fca5a5;
}
.perm-modules-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 16px;
}
.perm-module-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    transition: box-shadow 0.15s ease;
}
.dark .perm-module-card,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-module-card {
    background: #18181b;
    border-color: #27272a;
}
.perm-card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f5f9;
}
.dark .perm-card-header,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-card-header {
    border-bottom-color: #27272a;
}
.perm-module-title {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.dark .perm-module-title,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-module-title {
    color: #f8fafc;
}
.perm-module-desc {
    font-size: 11px;
    color: #64748b;
    margin: 2px 0 0 0;
    line-height: 1.3;
}
.dark .perm-module-desc,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-module-desc {
    color: #a1a1aa;
}
.perm-module-toggle-btn {
    font-size: 10px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    cursor: pointer;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #475569;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.dark .perm-module-toggle-btn,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-module-toggle-btn {
    background: #27272a;
    border-color: #3f3f46;
    color: #d4d4d8;
}
.perm-module-toggle-btn:hover {
    background: #e2e8f0;
}
.dark .perm-module-toggle-btn:hover {
    background: #3f3f46;
    color: #ffffff;
}
.perm-toggle-active {
    background: #dbeafe !important;
    border-color: #93c5fd !important;
    color: #1d4ed8 !important;
}
.dark .perm-toggle-active,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-toggle-active {
    background: rgba(37, 99, 235, 0.25) !important;
    border-color: rgba(59, 130, 246, 0.5) !important;
    color: #93c5fd !important;
}
.perm-items-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.perm-item-label {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid #f1f5f9;
    background: #ffffff;
    cursor: pointer;
    user-select: none;
    transition: all 0.12s ease;
}
.perm-item-label:hover {
    background: #f8fafc;
    border-color: #e2e8f0;
}
.dark .perm-item-label,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-item-label {
    background: #18181b;
    border-color: #27272a;
}
.dark .perm-item-label:hover,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-item-label:hover {
    background: #27272a;
    border-color: #3f3f46;
}
.perm-item-selected {
    background: #eff6ff !important;
    border-color: #bfdbfe !important;
}
.dark .perm-item-selected,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-item-selected {
    background: rgba(37, 99, 235, 0.15) !important;
    border-color: rgba(59, 130, 246, 0.4) !important;
}
.perm-checkbox {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    accent-color: #2563eb;
    cursor: pointer;
    flex-shrink: 0;
}
.perm-item-content {
    display: flex;
    flex-direction: column;
    flex: 1;
}
.perm-item-title {
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.3;
}
.dark .perm-item-title,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-item-title {
    color: #e4e4e7;
}
.perm-item-key {
    font-size: 10px;
    color: #94a3b8;
}
.dark .perm-item-key,
:is(.dark, html.dark, body.dark, [data-theme="dark"]) .perm-item-key {
    color: #71717a;
}

/* 9. DAFTAR SOAL & BOBOT SELECTOR (EXAMINATION BUILDER) */
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-selected-stage {
    background: #18181b !important;
    border-color: #27272a !important;
    box-shadow: none !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-stage-header {
    border-bottom-color: #27272a !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-stage-title {
    color: #f4f4f5 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-btn-subtle {
    background: #27272a !important;
    border-color: #3f3f46 !important;
    color: #d4d4d8 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-btn-subtle:hover {
    background: #3f3f46 !important;
    color: #ffffff !important;
    border-color: #52525b !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-selected-item {
    background: #27272a !important;
    border-color: #3f3f46 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-selected-item:hover {
    background: #3f3f46 !important;
    border-color: #52525b !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-selected-title {
    color: #e4e4e7 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-input-bobot-tray {
    background: #18181b !important;
    border-color: #3f3f46 !important;
    color: #f4f4f5 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-empty-tray {
    background: #18181b !important;
    border-color: #27272a !important;
    color: #71717a !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-bank-label {
    color: #e4e4e7 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-min-search input {
    background: #18181b !important;
    border-color: #3f3f46 !important;
    color: #f4f4f5 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-min-search svg {
    color: #71717a !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-min-col {
    background: #18181b !important;
    border-color: #27272a !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-col-header {
    border-bottom-color: #27272a !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-badge-type {
    background: #27272a !important;
    color: #a1a1aa !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-title-text {
    color: #f4f4f5 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-card-clean {
    background: #27272a !important;
    border-color: #3f3f46 !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-card-clean:hover {
    background: #3f3f46 !important;
    border-color: #52525b !important;
}
:is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .soal-text-main {
    color: #e4e4e7 !important;
}
</style>
