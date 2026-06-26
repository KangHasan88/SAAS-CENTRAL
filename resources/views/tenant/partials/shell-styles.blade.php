<style>
    :root {
        --tenant-navy: #071a3d;
        --tenant-blue: #123b7a;
        --tenant-text: #1e293b;
        --tenant-muted: #64748b;
        --tenant-line: #d8e2ee;
        --tenant-soft-line: #e3ebf5;
        --tenant-bg: #f6f8fb;
        --tenant-soft-bg: #f8fafc;
        --tenant-success-bg: #ecfdf3;
        --tenant-success: #15803d;
        --tenant-warning-bg: #fff1df;
        --tenant-warning: #c2410c;
    }

    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: var(--tenant-bg);
        color: var(--tenant-text);
    }
    .topbar {
        min-height: 72px;
        background: #fff;
        border-bottom: 1px solid var(--tenant-line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .9rem 1.4rem;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
    }
    .brand h1 { margin: 0; color: var(--tenant-navy); font-size: 1.1rem; line-height: 1.2; }
    .brand span { display: block; color: var(--tenant-muted); font-size: .78rem; margin-top: .22rem; }
    .content { padding: 1.25rem; }
    .card {
        background: #fff;
        border: 1px solid var(--tenant-line);
        border-radius: 8px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
        padding: 1.15rem;
        max-width: 1080px;
    }
    .card.spaced { margin-bottom: 1rem; }
    .card h2 { margin: 0 0 .25rem; color: var(--tenant-navy); font-size: 1.05rem; }
    .dashboard-hero {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 1rem;
        align-items: start;
    }
    .dashboard-hero h2 { font-size: 1.16rem; }
    .hero-actions { display: flex; gap: .45rem; flex-wrap: wrap; justify-content: flex-end; }
    .muted { color: var(--tenant-muted); font-size: .8rem; line-height: 1.55; }
    .badge {
        display: inline-flex;
        align-items: center;
        gap: .28rem;
        padding: .25rem .62rem;
        border-radius: 999px;
        background: var(--tenant-success-bg);
        color: var(--tenant-success);
        font-size: .72rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .badge.pending,
    .badge.warning { background: var(--tenant-warning-bg); color: var(--tenant-warning); }
    .badge.missing { background: #fee2e2; color: #dc2626; }
    .btn,
    .logout {
        min-height: 34px;
        border-radius: 8px;
        border: 1px solid #d6e1ef;
        background: #fff;
        color: #52657d;
        font-weight: 800;
        padding: .42rem .78rem;
        display: inline-flex;
        gap: .38rem;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
    }
    .btn.primary {
        border: 0;
        background: linear-gradient(135deg, var(--tenant-navy), var(--tenant-blue));
        color: #fff;
    }
    .btn.ghost { background: #fff; }
    .btn.danger { border-color: #fecaca; background: #fff1f2; color: #dc2626; }
    .btn[disabled] { opacity: .62; cursor: not-allowed; }
    .module-warning { display: flex; gap: .4rem; align-items: flex-start; color: #b91c1c; font-size: .78rem; font-weight: 700; line-height: 1.45; }
    .remote-note {
        display: flex;
        gap: .4rem;
        align-items: flex-start;
        color: #274c7d;
        font-size: .78rem;
        font-weight: 700;
        line-height: 1.45;
        margin: .35rem 0 0;
    }
    .module-access-error { min-height: calc(100vh - 72px); display: grid; place-items: center; padding: 1rem; }
    .module-access-panel { width: min(620px, 100%); text-align: center; }
    .module-access-icon { width: 58px; height: 58px; margin: 0 auto 1rem; border-radius: 12px; display: grid; place-items: center; background: #fff1f2; color: #dc2626; font-size: 1.5rem; }
    .module-access-code { display: inline-flex; margin-top: .8rem; color: var(--tenant-muted); font-size: .72rem; font-weight: 800; text-transform: uppercase; }
    .meta-grid,
    .nav-grid,
    .module-grid,
    .transaction-grid,
    .metric-grid,
    .readiness {
        display: grid;
        gap: .75rem;
    }
    .meta-grid,
    .nav-grid { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-top: 1rem; }
    .module-grid { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 1rem; }
    .transaction-grid { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); margin-top: 1rem; }
    .metric-grid { grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); margin: .85rem 0; }
    .metric-grid.full-row { grid-column: 1 / -1; }
    .readiness { grid-template-columns: repeat(2, minmax(0, 1fr)); margin: .8rem 0; }
    .portal-guide {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: .75rem;
        max-width: 1080px;
    }
    .portal-guide.spaced { margin-bottom: 1rem; }
    .portal-guide-item {
        display: flex;
        align-items: flex-start;
        gap: .72rem;
        border: 1px solid #cfe0f3;
        border-radius: 8px;
        background: #f8fbff;
        padding: .85rem;
    }
    .portal-guide-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: #eef5ff;
        color: var(--tenant-blue);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 34px;
    }
    .portal-guide-icon i,
    .module-icon i,
    .transaction-icon i {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
    .portal-guide-item strong {
        display: block;
        color: var(--tenant-navy);
        font-size: .86rem;
        margin-bottom: .12rem;
    }
    .portal-guide-item p {
        margin: 0;
        color: var(--tenant-muted);
        font-size: .78rem;
        line-height: 1.45;
    }
    .meta,
    .nav-item,
    .module-card,
    .transaction-card,
    .metric,
    .readiness-item {
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        background: #fff;
    }
    .meta,
    .metric,
    .readiness-item { padding: .68rem; }
    .module-card,
    .transaction-card { padding: .95rem; }
    .module-card,
    .transaction-card { display: flex; flex-direction: column; min-height: 240px; }
    .module-card-body,
    .transaction-card-body { flex: 1; }
    .meta span,
    .metric span,
    .readiness-item span {
        display: block;
        color: var(--tenant-muted);
        font-size: .68rem;
        font-weight: 800;
        text-transform: uppercase;
        margin-bottom: .25rem;
    }
    .meta strong,
    .metric strong,
    .readiness-item strong { color: var(--tenant-navy); font-size: 1rem; }
    .nav-item {
        display: flex;
        gap: .6rem;
        align-items: center;
        color: var(--tenant-navy);
        font-weight: 800;
        padding: .75rem;
    }
    .nav-item i,
    .module-icon,
    .transaction-icon,
    .hero-title i { color: var(--tenant-blue); }
    .contract-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: .75rem;
        margin-top: 1rem;
    }
    .contract-card {
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        background: #fff;
        padding: .85rem;
    }
    .contract-card h3 {
        margin: 0 0 .65rem;
        color: var(--tenant-navy);
        font-size: .92rem;
    }
    .contract-card p {
        margin: 0;
        padding: .55rem 0;
        border-top: 1px solid var(--tenant-soft-line);
    }
    .contract-card p:first-of-type { border-top: 0; padding-top: 0; }
    .contract-card strong {
        display: block;
        color: var(--tenant-navy);
        font-size: .8rem;
    }
    .contract-card span {
        display: block;
        color: var(--tenant-muted);
        font-size: .74rem;
        line-height: 1.45;
        margin-top: .15rem;
    }
    .module-card-head,
    .transaction-card-head,
    .hero {
        display: flex;
        justify-content: space-between;
        gap: .75rem;
        align-items: flex-start;
    }
    .module-title,
    .transaction-title,
    .hero-title {
        display: flex;
        align-items: center;
        gap: .62rem;
    }
    .module-icon,
    .transaction-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: #eef5ff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 34px;
    }
    .module-card h3,
    .transaction-card h3 { margin: 0; color: var(--tenant-navy); font-size: .95rem; }
    .transaction-actions {
        border-top: 1px solid var(--tenant-soft-line);
        margin-top: .85rem;
        padding-top: .75rem;
    }
    .action-row { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .9rem; }
    .data-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid var(--tenant-line);
        border-radius: 8px;
        overflow: hidden;
        margin-top: 1rem;
        background: #fff;
    }
    .data-table th {
        background: var(--tenant-soft-bg);
        color: #52657d;
        font-size: .72rem;
        text-align: left;
        text-transform: uppercase;
        padding: .68rem .75rem;
    }
    .data-table td {
        border-top: 1px solid var(--tenant-soft-line);
        padding: .78rem .75rem;
        color: #52657d;
        font-size: .8rem;
        vertical-align: top;
    }
    .settings-code {
        white-space: pre-wrap;
        background: var(--tenant-soft-bg);
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        padding: .8rem;
        color: #334155;
        font-size: .78rem;
        overflow: auto;
    }
    .empty-state {
        padding: 1.5rem;
        border: 1px dashed #c6d3e1;
        border-radius: 8px;
        color: var(--tenant-muted);
        text-align: center;
    }
    .empty-state i { display: block; color: var(--tenant-blue); font-size: 1.35rem; margin-bottom: .45rem; }
    .empty-state strong { display: block; color: var(--tenant-navy); margin-bottom: .2rem; }
    .security-note {
        max-width: 1080px;
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #274c7d;
        border-radius: 8px;
        padding: .8rem;
        font-size: .8rem;
    }
    .flash {
        max-width: 1080px;
        border-radius: 8px;
        padding: .8rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: .45rem;
        font-size: .82rem;
        font-weight: 700;
    }
    .flash.success {
        border: 1px solid #bbf7d0;
        background: var(--tenant-success-bg);
        color: var(--tenant-success);
    }
    .flash.error { border: 1px solid #fecaca; background: #fff1f2; color: #dc2626; }
    .table-link { color: var(--tenant-blue); text-decoration: none; }
    .table-link:hover { text-decoration: underline; }
    .badge.status-approved { background: var(--tenant-success-bg); color: var(--tenant-success); }
    .badge.status-rejected { background: #fee2e2; color: #dc2626; }
    .badge.status-submitted { background: #eaf2ff; color: var(--tenant-blue); }
    .process-grid,
    .form-preview-grid {
        display: grid;
        gap: .75rem;
        margin-top: 1rem;
    }
    .process-grid { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); }
    .process-item {
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        padding: .85rem;
        background: #fff;
        display: grid;
        grid-template-columns: 34px 1fr;
        gap: .55rem;
        align-items: center;
    }
    .process-item span {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        background: #eaf2ff;
        color: var(--tenant-blue);
        grid-row: span 2;
    }
    .process-item.ready { border-color: #bbf7d0; background: #f0fdf4; }
    .process-item.ready span { background: #dcfce7; color: var(--tenant-success); }
    .process-item.pending span { background: var(--tenant-warning-bg); color: var(--tenant-warning); }
    .process-item strong { color: var(--tenant-navy); font-size: .88rem; }
    .process-item small { color: var(--tenant-muted); line-height: 1.45; }
    .form-preview-grid { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .form-preview-field {
        display: grid;
        gap: .35rem;
        color: var(--tenant-navy);
        font-size: .78rem;
        font-weight: 800;
    }
    .form-preview-field input {
        width: 100%;
        min-height: 40px;
        border: 1px solid var(--tenant-line);
        border-radius: 8px;
        background: var(--tenant-soft-bg);
        color: var(--tenant-muted);
        padding: .55rem .65rem;
        font: inherit;
        font-weight: 700;
    }
    .form-preview-field input:focus {
        outline: 0;
        border-color: #93b4e8;
        box-shadow: 0 0 0 3px rgba(18, 59, 122, .08);
        background: #fff;
    }
    .field-error { color: #dc2626; font-weight: 700; }
    .attachment-upload {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: .75rem;
        align-items: end;
        margin-top: 1rem;
        padding: .85rem;
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        background: var(--tenant-soft-bg);
    }
    .attachment-list { display: grid; gap: .55rem; margin-top: 1rem; }
    .attachment-item {
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr) auto;
        align-items: center;
        gap: .65rem;
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        background: #fff;
        padding: .68rem;
    }
    .attachment-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--tenant-blue);
        background: #eef5ff;
    }
    .attachment-item strong { display: block; color: var(--tenant-navy); font-size: .86rem; }
    .attachment-item span { color: var(--tenant-muted); font-size: .72rem; font-weight: 700; }
    .table-wrap { overflow-x: auto; }
    .transaction-status-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: .65rem;
        margin-top: 1rem;
    }
    .transaction-status-card {
        border: 1px solid var(--tenant-soft-line);
        border-radius: 8px;
        background: #fff;
        padding: .68rem;
    }
    .transaction-status-card span {
        display: flex;
        align-items: center;
        gap: .35rem;
        color: var(--tenant-muted);
        font-size: .7rem;
        font-weight: 800;
        text-transform: uppercase;
    }
    .transaction-status-card strong {
        display: block;
        margin-top: .32rem;
        color: var(--tenant-navy);
        font-size: 1.08rem;
    }
    .transaction-filter { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(170px, .45fr) auto; gap: .75rem; align-items: end; margin-top: 1rem; padding: .8rem; border: 1px solid var(--tenant-soft-line); border-radius: 8px; background: var(--tenant-soft-bg); }
    .transaction-filter label { display: grid; gap: .3rem; color: var(--tenant-navy); font-size: .75rem; font-weight: 800; }
    .transaction-filter input, .transaction-filter select { min-height: 38px; width: 100%; border: 1px solid var(--tenant-line); border-radius: 8px; background: #fff; color: var(--tenant-text); padding: .5rem .65rem; font: inherit; }
    .transaction-filter-actions, .table-pagination { display: flex; align-items: center; gap: .45rem; }
    .table-pagination { justify-content: space-between; margin-top: .8rem; color: var(--tenant-muted); font-size: .78rem; font-weight: 700; }
    .table-pagination [aria-disabled="true"] { opacity: .55; }
    @media (max-width: 720px) {
        .topbar,
        .dashboard-hero,
        .hero,
        .module-card-head,
        .transaction-card-head { align-items: stretch; flex-direction: column; }
        .dashboard-hero { display: flex; }
        .hero-actions { justify-content: flex-start; }
        .content { padding: .9rem; }
        .card { padding: .95rem; }
        .readiness { grid-template-columns: 1fr; }
        .transaction-filter { grid-template-columns: 1fr; }
        .transaction-filter-actions { align-items: stretch; }
        .attachment-upload,
        .attachment-item { grid-template-columns: 1fr; }
    }
</style>
