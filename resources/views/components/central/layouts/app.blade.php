<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Central' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">
    <link href="https://fonts.bunny.net/css?family=sora:600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --k-white: #ffffff;
            --k-white-off: #f6f8fb;
            --k-gray-50: #f8fafc;
            --k-gray-100: #eef3f8;
            --k-gray-200: #d8e2ee;
            --k-gray-300: #c6d3e1;
            --k-gray-400: #8fa0b6;
            --k-gray-500: #64748b;
            --k-gray-600: #475569;
            --k-gray-700: #334155;
            --k-gray-800: #1e293b;
            --k-gray-900: #0f172a;
            --k-blue: #123b7a;
            --k-blue-dark: #0b2759;
            --k-blue-darker: #071a3d;
            --k-blue-light: #edf4ff;
            --k-orange: #f97316;
            --k-orange-dark: #c2410c;
            --k-orange-light: #fff1df;
            --k-success: #16a34a;
            --k-red: #dc2626;
            --k-shadow-sm: 0 1px 2px rgba(15, 23, 42, .04);
            --k-shadow-md: 0 10px 28px rgba(15, 23, 42, .06);
            --k-shadow-lg: 0 18px 44px rgba(15, 23, 42, .10);
            --k-shadow-blue: 0 8px 18px rgba(18, 59, 122, .12);
            --k-font-xs: .72rem;
            --k-font-sm: .78rem;
            --k-font-md: .82rem;
            --k-font-lg: 1.02rem;
            --k-font-page-title: 1.12rem;
            --k-font-stat: 1.3rem;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(180deg, #f8fafc 0%, #f3f7fc 100%);
            color: var(--k-gray-800);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        ul { margin-top: .4rem; margin-bottom: 0; }

        .shell { display: flex; min-height: 100vh; }
        .sidebar {
            width: 260px;
            background: rgba(255, 255, 255, .98);
            position: fixed;
            inset: 0 auto 0 0;
            overflow-y: auto;
            border-right: 1px solid var(--k-gray-200);
            box-shadow: 8px 0 28px rgba(15, 23, 42, .04);
            z-index: 1000;
        }
        .brand { padding: 1.12rem .95rem .7rem; min-height: 78px; margin-bottom: .2rem; }
        .brand strong {
            font-family: Sora, Inter, sans-serif;
            font-size: 1.26rem;
            font-weight: 800;
            color: var(--k-blue-darker);
            display: block;
            line-height: 1.05;
        }
        .brand span { display: block; margin-top: .32rem; color: var(--k-gray-500); font-size: .68rem; font-weight: 600; }
        .nav { padding: .35rem .75rem .75rem; display: grid; gap: .72rem; }
        .nav-group { display: grid; gap: .1rem; }
        .nav-label {
            font-size: .62rem;
            text-transform: uppercase;
            color: #718198;
            font-weight: 700;
            padding: 0 .6rem;
            margin-bottom: .28rem;
            letter-spacing: .04em;
        }
        .nav a {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .46rem .62rem;
            color: var(--k-gray-600);
            border-radius: 8px;
            transition: all .2s ease;
            font-weight: 600;
            font-size: var(--k-font-sm);
        }
        .nav a i { width: 18px; color: var(--k-gray-500); font-size: 1rem; }
        .nav a:hover { background: var(--k-blue-light); color: var(--k-blue); }
        .nav a:hover i { color: var(--k-blue); }
        .nav a.active {
            background: linear-gradient(135deg, var(--k-blue-darker), var(--k-blue));
            color: var(--k-white);
            box-shadow: var(--k-shadow-blue);
        }
        .nav a.active i { color: var(--k-white); }
        .nav-count {
            margin-left: auto;
            min-width: 20px;
            height: 20px;
            padding: 0 .38rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--k-orange-light);
            color: var(--k-orange-dark);
            font-size: .64rem;
            font-weight: 800;
            line-height: 1;
        }
        .nav a.active .nav-count {
            background: rgba(255, 255, 255, .18);
            color: #fff;
        }

        .content {
            flex: 1;
            margin-left: 260px;
            min-height: 100vh;
            background:
                linear-gradient(180deg, rgba(237, 244, 255, .72) 0, rgba(246, 248, 251, 0) 11rem),
                var(--k-white-off);
            padding: 0;
        }
        .topbar {
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(16px);
            padding: .85rem 1.55rem;
            display: grid;
            grid-template-columns: minmax(300px, 1fr) auto;
            align-items: start;
            gap: 1rem;
            border-bottom: 1px solid var(--k-gray-200);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
        }
        .topbar-title { min-width: 0; padding-top: .08rem; }
        .topbar h1 {
            font-size: var(--k-font-page-title);
            font-weight: 700;
            color: var(--k-blue-darker);
            margin: 0;
            line-height: 1.22;
            max-width: 420px;
            overflow-wrap: anywhere;
        }
        .breadcrumb { display: flex; gap: .4rem; color: #63758c; font-size: var(--k-font-xs); margin-top: .2rem; }
        .topbar-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .55rem;
            flex-wrap: wrap;
            min-width: 0;
        }
        .global-search {
            position: relative;
            display: flex;
            align-items: center;
            width: min(420px, 36vw);
            min-width: 240px;
        }
        .global-search i {
            position: absolute;
            left: .7rem;
            color: var(--k-gray-400);
            font-size: .92rem;
            pointer-events: none;
        }
        .global-search input {
            width: 100%;
            min-height: 34px;
            padding: .42rem 2.4rem .42rem 2rem;
            border-radius: 999px;
            border: 1px solid var(--k-gray-200);
            background: #fff;
            color: var(--k-gray-800);
            font-size: var(--k-font-xs);
            font-weight: 650;
            box-shadow: var(--k-shadow-sm);
        }
        .global-search input:focus {
            outline: none;
            border-color: var(--k-blue);
            box-shadow: 0 0 0 3px rgba(18, 59, 122, .08);
        }
        .global-search button {
            position: absolute;
            right: .25rem;
            width: 28px;
            height: 28px;
            border: 0;
            border-radius: 999px;
            background: var(--k-blue);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .global-search button i {
            position: static;
            color: #fff;
            font-size: .78rem;
        }
        .user-pill, .date-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            min-height: 30px;
            padding: .2rem .65rem .2rem .4rem;
            background: var(--k-white);
            border-radius: 24px;
            border: 1px solid var(--k-gray-200);
            box-shadow: var(--k-shadow-sm);
            color: var(--k-gray-600);
            font-size: var(--k-font-xs);
            font-weight: 700;
        }
        .avatar-small {
            width: 24px;
            height: 24px;
            background: var(--k-blue);
            border-radius: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .content-area { padding: 1.25rem 1.45rem 1.5rem; }
        .section-gap { margin-top: 1rem; }
        .section-gap-sm { margin-top: .75rem; }
        .pagination-row { margin-top: 1rem; }
        .page-actions-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .55rem;
            margin-bottom: 1rem;
            padding: .78rem .9rem;
            background: linear-gradient(180deg, #f8fbff 0%, #f3f8ff 100%);
            border: 1px solid #d8e5f4;
            border-radius: 10px;
            box-shadow: var(--k-shadow-sm);
        }
        .page-actions-bar .actions {
            justify-content: flex-end;
            width: 100%;
        }
        .tenant-action-bar {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .85rem;
        }
        .tenant-action-context {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: .65rem;
        }
        .tenant-action-icon {
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--k-blue);
            background: #edf5ff;
            border: 1px solid #d9e8f8;
        }
        .tenant-action-icon i {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            line-height: 1;
        }
        .tenant-action-icon i::before {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            line-height: 1;
        }
        .tenant-action-context > div {
            min-width: 0;
        }
        .tenant-action-context > div > strong {
            display: block;
            color: var(--k-blue-darker);
            font-size: var(--k-font-sm);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tenant-action-context > div > span {
            display: block;
            color: var(--k-gray-500);
            font-size: var(--k-font-xs);
            font-weight: 650;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .grid, .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .875rem; margin-bottom: 1.25rem; }
        .tenant-summary-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        .card {
            background: rgba(255, 255, 255, .98);
            border-radius: 8px;
            padding: 1.15rem;
            border: 1px solid var(--k-gray-200);
            box-shadow: var(--k-shadow-md);
            margin-bottom: 1.25rem;
        }
        .card h2, .card h3 {
            font-size: var(--k-font-lg);
            font-weight: 700;
            color: var(--k-blue-darker);
            margin: 0 0 .25rem;
        }
        .metric, .stat-card { transition: all .2s; }
        .metric:hover, .stat-card:hover { border-color: var(--k-blue); transform: translateY(-2px); box-shadow: var(--k-shadow-lg); }
        .stat-card { padding: .95rem; }
        .stat-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
        .section-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.1rem; }
        .toolbar { display: flex; align-items: center; justify-content: flex-end; gap: .55rem; flex-wrap: wrap; }
        .toolbar form { margin: 0; }
        .sync-panel { min-width: 300px; max-width: 430px; display: flex; align-items: center; justify-content: space-between; gap: .8rem; padding: .58rem .68rem; border: 1px solid #d8e5f4; border-radius: 10px; background: #fbfdff; box-shadow: var(--k-shadow-sm); }
        .sync-panel strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-xs); line-height: 1.2; }
        .sync-panel span { display: block; margin-top: .12rem; color: var(--k-gray-500); font-size: .68rem; line-height: 1.25; }
        .sync-panel form { flex: 0 0 auto; margin: 0; }
        .sync-panel .dms-btn { white-space: nowrap; min-height: 32px; padding-inline: .75rem; }
        .sync-panel.warning { border-color: #fed7aa; background: #fffaf2; }
        .sync-panel.ready { justify-content: flex-start; border-color: #bbf7d0; background: #f4fdf7; }
        .sync-panel.ready i { color: #16a34a; }
        .section-title { font-size: var(--k-font-lg); font-weight: 700; color: var(--k-blue-darker); margin: 0; }
        .section-subtitle { font-size: var(--k-font-sm); color: #5d7088; margin: .25rem 0 0; }
        .stat-icon { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--k-blue-light), #fff); color: var(--k-blue); }
        .stat-value, .metric strong { display: block; font-size: var(--k-font-stat); font-weight: 700; color: var(--k-gray-900); margin-bottom: .1rem; line-height: 1.15; }
        .metric-value { font-size: var(--k-font-lg) !important; line-height: 1.3 !important; overflow-wrap: anywhere; word-break: break-word; }
        .metric-value .badge { vertical-align: middle; }
        .stat-label, .metric .muted { display: block; color: var(--k-gray-600); font-size: var(--k-font-xs); font-weight: 600; }
        .muted { color: var(--k-gray-500); font-size: .75rem; }
        small.muted { line-height: 1.35; }

        .btn, .dms-btn {
            min-height: 36px;
            padding: .42rem .9rem;
            border-radius: 8px;
            font-weight: 700;
            font-size: var(--k-font-sm);
            border: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .3rem;
            transition: all .2s;
            background: linear-gradient(135deg, var(--k-blue-darker), var(--k-blue));
            color: #fff;
            box-shadow: var(--k-shadow-blue);
        }
        .btn:hover, .dms-btn:hover { background: linear-gradient(135deg, var(--k-blue-darker), var(--k-blue-dark)); transform: translateY(-1px); }
        .btn.secondary, .dms-btn-outline { background: #fff; border: 1px solid #d6e1ef; color: #52657d; box-shadow: none; }
        .btn.secondary:hover, .dms-btn-outline:hover { border-color: var(--k-blue); color: var(--k-blue); background: var(--k-blue-light); }
        .btn.danger { background: #fee2e2; color: var(--k-red); box-shadow: none; }
        .btn:disabled { cursor: not-allowed; opacity: .45; transform: none; }
        .dms-btn-sm { min-width: 32px; width: 32px; height: 32px; padding: 0; justify-content: center; }
        .actions { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
        .filter-card { margin-bottom: 1rem; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: .75rem; align-items: end; }
        .filter-grid > .field { grid-column: auto; }
        .filter-grid > .actions { justify-content: flex-end; }
        .billing-filter { align-items: end; }
        .billing-filter-subscription { grid-template-columns: minmax(220px, 1.35fr) minmax(190px, .95fr) minmax(220px, 1.1fr) minmax(130px, .55fr) auto; }
        .billing-filter-invoice { grid-template-columns: minmax(260px, 1.25fr) minmax(190px, .9fr) minmax(130px, .55fr) auto; }
        .finance-filter-payment { grid-template-columns: minmax(240px, 1.25fr) minmax(170px, .75fr) minmax(190px, .8fr) minmax(130px, .55fr) auto; }
        .finance-filter-receivable,
        .accounting-filter-account { grid-template-columns: minmax(260px, 1.25fr) minmax(190px, .9fr) minmax(130px, .55fr) auto; }
        .accounting-filter-journal { grid-template-columns: minmax(240px, 1.25fr) minmax(170px, .75fr) minmax(190px, .8fr) minmax(130px, .55fr) auto; }
        .billing-filter > .actions { justify-content: flex-end; align-self: end; }
        .finance-filter > .actions,
        .accounting-filter > .actions { justify-content: flex-end; align-self: end; }
        .billing-filter .dms-btn,
        .billing-filter .dms-btn-outline,
        .finance-filter .dms-btn,
        .finance-filter .dms-btn-outline,
        .accounting-filter .dms-btn,
        .accounting-filter .dms-btn-outline { min-width: 92px; }
        .table-meta { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .72rem; color: var(--k-gray-500); font-size: var(--k-font-xs); font-weight: 700; }
        .table-meta span { display: inline-flex; align-items: center; gap: .35rem; }

        .table-wrap, .dms-table-wrap { width: 100%; overflow-x: auto; border: 1px solid #e3ebf5; border-radius: 8px; background: white; }
        .table { width: 100%; border-collapse: separate; border-spacing: 0; background: #fff; }
        .card > .table { border: 1px solid #e3ebf5; border-radius: 8px; overflow: hidden; }
        .table th {
            text-align: left;
            padding: .64rem .78rem;
            color: #5b6f86;
            font-size: var(--k-font-xs);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .02em;
            border-bottom: 1px solid #e3ebf5;
            background: #f8fafc;
        }
        .table td { padding: .62rem .78rem; border-bottom: 1px solid #edf2f7; color: #475569; font-size: .8rem; line-height: 1.4; vertical-align: top; }
        .table tbody tr:hover { background: #fbfdff; }
        .table a { font-weight: 700; color: var(--k-blue); }
        .action-col { width: 120px; }
        .action-col.wide { width: 220px; }
        .search-section { margin-top: 1rem; }
        .search-section:first-of-type { margin-top: 0; }
        .search-section h3 {
            margin: 0 0 .55rem;
            font-size: var(--k-font-md);
            color: var(--k-blue-darker);
        }
        .tenant-timeline {
            position: relative;
            display: grid;
            gap: .72rem;
            margin-top: .9rem;
        }
        .tenant-timeline::before {
            content: "";
            position: absolute;
            left: 15px;
            top: .35rem;
            bottom: .35rem;
            width: 1px;
            background: #dce7f3;
        }
        .tenant-timeline-item {
            position: relative;
            display: grid;
            grid-template-columns: 32px minmax(0, 1fr) auto;
            gap: .72rem;
            align-items: start;
            padding: .72rem .8rem;
            border: 1px solid #e3ebf5;
            border-radius: 8px;
            background: #fff;
        }
        .tenant-timeline-icon {
            position: relative;
            z-index: 1;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--k-blue-light);
            color: var(--k-blue);
            border: 1px solid #d8e5f4;
        }
        .tenant-timeline-title {
            display: flex;
            align-items: center;
            gap: .45rem;
            flex-wrap: wrap;
            color: var(--k-blue-darker);
            font-weight: 800;
            line-height: 1.25;
        }
        .tenant-timeline-desc {
            margin-top: .16rem;
            color: var(--k-gray-500);
            font-size: var(--k-font-xs);
            font-weight: 600;
            line-height: 1.4;
        }
        .tenant-timeline-time {
            color: var(--k-gray-500);
            font-size: var(--k-font-xs);
            font-weight: 700;
            white-space: nowrap;
        }
        .tenant-readiness-mini {
            display: grid;
            gap: .24rem;
            color: var(--k-gray-600);
            font-size: var(--k-font-xs);
            font-weight: 700;
        }
        .tenant-readiness-mini span {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            white-space: nowrap;
        }
        .tenant-readiness-mini i { color: var(--k-blue); }
        .central-search-page-form {
            grid-template-columns: minmax(260px, 1.2fr) minmax(180px, .7fr) auto;
        }
        .search-summary-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            margin-bottom: 1rem;
        }
        .search-summary-grid .stat-card {
            margin-bottom: 0;
            text-decoration: none;
        }
        .empty-state { text-align: center; padding: 2.2rem 1rem; color: var(--k-gray-500); }
        .empty-state i { display: block; margin-bottom: .6rem; color: var(--k-gray-400); font-size: 1.6rem; }
        .empty-state strong { display: block; color: var(--k-gray-800); margin-bottom: .2rem; }

        .badge { padding: .22rem .62rem; border-radius: 999px; font-size: .7rem; font-weight: 700; display: inline-block; line-height: 1.2; background: var(--k-gray-100); color: var(--k-gray-600); }
        .badge.active, .badge.ready { background: #ecfdf3; color: #15803d; }
        .badge.pending { background: var(--k-orange-light); color: var(--k-orange-dark); }
        .badge.suspended, .badge.missing { background: #fee2e2; color: var(--k-red); }

        .alert { padding: .75rem .9rem; border-radius: 8px; margin-bottom: 1rem; background: #ecfdf3; color: #15803d; border: 1px solid #bbf7d0; font-size: .82rem; }
        .alert.error { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .info-callout { display: flex; align-items: flex-start; gap: .48rem; margin-bottom: .9rem; padding: .68rem .78rem; border: 1px solid #d8e5f4; border-radius: 8px; background: #f8fbff; color: var(--k-gray-600); font-size: var(--k-font-xs); line-height: 1.45; }
        .info-callout i { color: var(--k-blue); margin-top: .05rem; }
        .info-callout strong { color: var(--k-blue-darker); }
        .invoice-layout { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(320px, .75fr); gap: 1rem; align-items: start; }
        .invoice-panel-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
        .invoice-info-panel { min-width: 0; border: 1px solid #e3ebf5; border-radius: 8px; background: linear-gradient(180deg, #fbfdff 0%, #fff 100%); padding: .85rem .95rem; }
        .invoice-info-panel .label { display: block; color: var(--k-gray-500); font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; margin-bottom: .35rem; }
        .invoice-info-panel strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-md); line-height: 1.3; overflow-wrap: anywhere; }
        .invoice-info-panel span { display: block; color: var(--k-gray-500); font-size: var(--k-font-xs); font-weight: 600; line-height: 1.4; margin-top: .18rem; overflow-wrap: anywhere; }
        .tax-snapshot-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .65rem; margin: 0 0 1rem; }
        .tax-snapshot-card { min-width: 0; padding: .62rem .72rem; border: 1px solid #dbe7f4; border-radius: 8px; background: #fbfdff; }
        .tax-snapshot-card span { display: block; color: var(--k-gray-500); font-size: .66rem; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; margin-bottom: .2rem; }
        .tax-snapshot-card strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-xs); line-height: 1.35; overflow-wrap: anywhere; }
        .invoice-summary-card { position: sticky; top: 92px; border: 1px solid #dce7f3; border-radius: 8px; background: #fff; box-shadow: var(--k-shadow-md); overflow: hidden; }
        .invoice-summary-head { padding: .95rem 1rem; background: linear-gradient(135deg, var(--k-blue-darker), var(--k-blue)); color: #fff; }
        .invoice-summary-head strong { display: block; font-size: .95rem; line-height: 1.25; }
        .invoice-summary-head span { display: block; margin-top: .2rem; color: #dbeafe; font-size: var(--k-font-xs); font-weight: 650; }
        .invoice-summary-body { display: grid; gap: .52rem; padding: .9rem 1rem 1rem; }
        .invoice-summary-row { display: flex; align-items: center; justify-content: space-between; gap: .85rem; color: var(--k-gray-600); font-size: var(--k-font-sm); font-weight: 650; }
        .invoice-summary-row strong { color: var(--k-gray-900); font-size: var(--k-font-sm); white-space: nowrap; }
        .invoice-summary-row.total { margin-top: .35rem; padding-top: .7rem; border-top: 1px solid #e3ebf5; color: var(--k-blue-darker); font-weight: 800; }
        .invoice-summary-row.total strong { font-size: 1rem; color: var(--k-blue-darker); }
        .invoice-summary-row.outstanding strong { color: var(--k-orange-dark); }
        .invoice-summary-row.muted-row { color: var(--k-gray-500); font-size: var(--k-font-xs); }
        .invoice-summary-row.muted-row strong { color: var(--k-gray-600); font-size: var(--k-font-xs); white-space: normal; text-align: right; }
        .invoice-status-strip { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; padding: .72rem .82rem; border: 1px solid #d8e5f4; border-radius: 8px; background: #f8fbff; }
        .invoice-status-strip strong { color: var(--k-blue-darker); }
        .invoice-status-strip span { color: var(--k-gray-500); font-size: var(--k-font-xs); font-weight: 650; }
        .module-feedback { display: flex; align-items: flex-start; gap: .42rem; margin: .7rem 1rem 0; padding: .58rem .65rem; border: 1px solid #bbf7d0; border-radius: 7px; background: #ecfdf3; color: #15803d; font-size: var(--k-font-xs); font-weight: 700; }
        .module-feedback.error { border-color: #fecaca; background: #fff1f2; color: #b91c1c; }
        .module-feedback ul { margin: .18rem 0 0; padding-left: 1rem; }
        .btn.is-loading { cursor: wait; opacity: .72; pointer-events: none; }
        .submit-spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; display: inline-block; animation: submit-spin .7s linear infinite; }
        @keyframes submit-spin { to { transform: rotate(360deg); } }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            column-gap: 1rem;
            row-gap: .82rem;
            align-items: start;
        }
        .form-card { row-gap: 1rem; }
        .form-intro {
            grid-column: 1 / -1;
            border-bottom: 1px solid #e7eef7;
            padding-bottom: .82rem;
            margin-bottom: .12rem;
        }
        .form-section {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: .82rem 1rem;
            align-items: start;
            padding: .92rem;
            border: 1px solid #e3ebf5;
            border-radius: 8px;
            background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
        }
        .form-section-head {
            grid-column: 1 / -1;
            display: grid;
            gap: .15rem;
            margin-bottom: .08rem;
        }
        .section-kicker {
            color: var(--k-blue-darker);
            font-size: var(--k-font-sm);
            font-weight: 800;
        }
        .form-section-head p {
            margin: 0;
            color: var(--k-gray-500);
            font-size: .75rem;
            font-weight: 500;
        }
        .field { min-width: 0; grid-column: span 6; color: var(--k-gray-700); font-size: var(--k-font-sm); font-weight: 700; display: flex; flex-direction: column; gap: .3rem; align-self: start; }
        .field.full { grid-column: 1 / -1; }
        .form-note.full { grid-column: 1 / -1; }
        .field.span-8 { grid-column: span 8; }
        .field.span-4 { grid-column: span 4; }
        .field input, .field select, .field textarea {
            width: 100%;
            min-height: 40px;
            padding: .55rem .75rem;
            background: #fff;
            border: 1px solid var(--k-gray-300);
            border-radius: 8px;
            color: var(--k-gray-900);
            font-size: var(--k-font-md);
            font-family: inherit;
            font-weight: 500;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: 0;
            border-color: var(--k-blue);
            box-shadow: 0 0 0 3px rgba(18, 59, 122, .10);
        }
        .field.is-disabled input,
        .field.is-disabled select,
        .field.is-disabled textarea {
            background: #f1f5f9;
            color: var(--k-gray-500);
            border-color: #dbe6f3;
        }
        .field textarea { resize: vertical; }
        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: .55rem;
            padding-top: .1rem;
        }
        .form-note {
            grid-column: 1 / -1;
            display: inline-flex;
            gap: .38rem;
            align-items: flex-start;
            color: #52657d;
            background: #f8fbff;
            border: 1px solid #e3ebf5;
            border-radius: 8px;
            padding: .58rem .7rem;
            font-size: var(--k-font-xs);
            font-weight: 700;
        }
        .form-note.spaced { margin-bottom: .85rem; }
        .form-note-actions { margin-bottom: .85rem; }
        .form-note i { color: var(--k-blue); margin-top: .02rem; }
        .embedded-mode-note {
            grid-column: span 8;
            min-height: 64px;
            align-self: end;
            display: flex;
            align-items: flex-start;
            gap: .55rem;
            padding: .78rem .85rem;
            border: 1px solid #dbe6f3;
            border-radius: 8px;
            background: linear-gradient(180deg, #f8fbff 0%, #fff 100%);
            color: var(--k-gray-600);
            font-size: var(--k-font-xs);
            font-weight: 700;
        }
        .embedded-mode-note i {
            color: var(--k-blue);
            font-size: 1rem;
            margin-top: .05rem;
        }
        .embedded-mode-note strong {
            display: block;
            color: var(--k-blue-darker);
            font-size: var(--k-font-sm);
            margin-bottom: .12rem;
        }
        .remote-config-panel {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: .82rem 1rem;
            padding-top: .18rem;
        }
        .remote-config-panel.is-hidden,
        .embedded-mode-note.is-hidden {
            display: none;
        }
        .checks { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .45rem; }
        .checks label {
            display: flex;
            gap: .45rem;
            align-items: center;
            min-height: 34px;
            padding: .42rem .55rem;
            border: 1px solid var(--k-gray-200);
            border-radius: 7px;
            background: #fff;
            color: var(--k-gray-700);
            font-size: var(--k-font-sm);
            font-weight: 700;
        }
        .choice-grid {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .62rem;
        }
        .choice-card {
            position: relative;
            min-height: 78px;
            display: flex;
            align-items: flex-start;
            gap: .7rem;
            padding: .72rem .82rem;
            border: 1px solid #dbe6f3;
            border-radius: 8px;
            background: #fff;
            color: var(--k-gray-700);
            cursor: pointer;
            transition: all .18s ease;
            box-shadow: var(--k-shadow-sm);
        }
        .choice-card:hover {
            border-color: var(--k-blue);
            background: #fbfdff;
            box-shadow: var(--k-shadow-blue);
            transform: translateY(-1px);
        }
        .choice-card input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }
        .choice-check {
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            border: 1px solid var(--k-gray-300);
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            color: transparent;
            transition: all .18s ease;
            margin-top: .05rem;
        }
        .choice-content { display: grid; gap: .16rem; min-width: 0; }
        .choice-title { color: var(--k-blue-darker); font-size: var(--k-font-sm); font-weight: 800; line-height: 1.25; }
        .choice-desc { color: var(--k-gray-500); font-size: var(--k-font-xs); font-weight: 600; line-height: 1.35; }
        .choice-card:has(input:checked) {
            border-color: var(--k-blue);
            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
            box-shadow: var(--k-shadow-blue);
        }
        .choice-card input:checked ~ .choice-check {
            background: linear-gradient(135deg, var(--k-blue-darker), var(--k-blue));
            border-color: var(--k-blue);
            color: #fff;
        }
        .choice-card input:focus-visible ~ .choice-check { box-shadow: 0 0 0 3px rgba(18, 59, 122, .14); }
        .choice-card-inline {
            max-width: 520px;
            min-height: 66px;
        }
        .module-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; }
        .module-card { min-width: 0; overflow: hidden; border: 1px solid #dfe8f3; border-radius: 8px; background: #fff; box-shadow: var(--k-shadow-sm); }
        .module-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; padding: .9rem 1rem .75rem; border-bottom: 1px solid #e7eef7; background: linear-gradient(180deg, #fbfdff 0%, #fff 100%); }
        .module-card-title { display: flex; align-items: flex-start; gap: .65rem; min-width: 0; }
        .module-card-icon { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--k-blue); background: var(--k-blue-light); }
        .module-card-title strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-md); line-height: 1.25; }
        .module-card-key { color: var(--k-gray-500); font-size: var(--k-font-xs); font-weight: 600; margin-top: .15rem; }
        .module-readiness { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-bottom: 1px solid #e7eef7; }
        .module-readiness-item { min-width: 0; padding: .7rem 1rem; border-right: 1px solid #edf2f7; }
        .module-readiness-item:last-child { border-right: 0; }
        .module-readiness-label { display: block; color: var(--k-gray-500); font-size: .65rem; font-weight: 700; text-transform: uppercase; margin-bottom: .28rem; }
        .module-readiness-meta { display: block; color: var(--k-gray-500); font-size: .68rem; margin-top: .2rem; }
        .module-card-actions { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; padding: .75rem 1rem; }
        .module-card-actions form { margin: 0; }
        .module-settings { border-top: 1px solid #e7eef7; background: #fbfdff; }
        .module-settings summary { display: flex; align-items: center; gap: .45rem; padding: .72rem 1rem; color: var(--k-blue); font-size: var(--k-font-sm); font-weight: 800; cursor: pointer; list-style: none; }
        .module-settings summary::-webkit-details-marker { display: none; }
        .module-settings summary::after { content: "\F282"; font-family: bootstrap-icons; margin-left: auto; transition: transform .18s ease; }
        .module-settings[open] summary::after { transform: rotate(180deg); }
        .module-settings-form { padding: .15rem 1rem 1rem; }
        .pricing-mode-panel {
            grid-column: span 8;
            align-self: stretch;
            min-height: 76px;
            border: 1px solid #dbe6f3;
            border-radius: 8px;
            background: #fff;
            padding: .68rem .78rem;
            display: flex;
            align-items: center;
        }
        .pricing-mode-panel.is-free {
            background: #f8fafc;
        }
        .pricing-mode-panel.is-negotiated {
            border-color: #bfd4f3;
            background: var(--k-blue-light);
        }
        .pricing-mode-panel.is-inherit {
            border-color: #bbf7d0;
            background: #f4fdf7;
        }
        .pricing-mode-copy { display: none; }
        .pricing-mode-copy.is-active { display: grid; gap: .16rem; }
        .pricing-mode-copy strong { color: var(--k-blue-darker); font-size: var(--k-font-sm); }
        .pricing-mode-copy span { color: var(--k-gray-600); font-size: var(--k-font-xs); font-weight: 650; line-height: 1.4; }
        .feature-toggle-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; }
        .feature-toggle-card { min-height: 72px; }
        .module-empty { grid-column: 1 / -1; }
        .setup-flow { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .65rem; margin: .85rem 0 1rem; }
        .setup-step { display: flex; align-items: flex-start; gap: .6rem; min-width: 0; padding: .72rem .78rem; border: 1px solid #e1e9f3; border-radius: 8px; background: #fbfdff; }
        .setup-step.ready { border-color: #bbf7d0; background: #f4fdf7; }
        .setup-step.current { border-color: #bfd4f3; background: var(--k-blue-light); }
        .setup-step-number { flex: 0 0 26px; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff; background: var(--k-gray-400); font-size: var(--k-font-xs); font-weight: 800; }
        .setup-step.ready .setup-step-number { background: var(--k-success); }
        .setup-step.current .setup-step-number { background: var(--k-blue); }
        .setup-step strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-sm); line-height: 1.25; }
        .setup-step span:last-child { display: block; color: var(--k-gray-500); font-size: .68rem; line-height: 1.35; margin-top: .15rem; }
        .activation-blockers { display: grid; gap: .45rem; width: 100%; }
        .activation-blockers-head { display: flex; align-items: center; gap: .38rem; color: var(--k-blue-darker); font-size: var(--k-font-sm); font-weight: 800; }
        .blocker-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .4rem; }
        .blocker-item { min-width: 0; padding: .5rem .6rem; border: 1px solid #e3ebf5; border-radius: 7px; background: #fff; color: var(--k-gray-600); font-size: var(--k-font-xs); }
        .blocker-item strong { display: block; color: var(--k-gray-800); margin-bottom: .12rem; }
        .portal-readiness-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: .65rem;
            margin: .85rem 0;
        }
        .portal-readiness-card {
            min-width: 0;
            display: flex;
            align-items: flex-start;
            gap: .48rem;
            padding: .68rem .72rem;
            border: 1px solid #e1e9f3;
            border-radius: 8px;
            background: #fbfdff;
            min-height: 72px;
        }
        .portal-readiness-card.ready { border-color: #bbf7d0; background: #f4fdf7; }
        .portal-readiness-card.pending { border-color: #d8e2ee; background: #fbfdff; }
        .portal-readiness-icon {
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            border-radius: 9px;
            position: relative;
            display: inline-block;
            background: #eef4fb;
            color: var(--k-gray-500);
            border: 1px solid #dce7f3;
            font-size: 1rem;
            box-shadow: var(--k-shadow-sm);
            line-height: 1;
            margin-top: .05rem;
        }
        .portal-readiness-icon i {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            font-size: 1rem;
            line-height: 1;
            text-align: center;
        }
        .portal-readiness-icon i::before {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            line-height: 1;
            vertical-align: 0;
            text-align: center;
        }
        .portal-readiness-card.ready .portal-readiness-icon {
            background: #dcfce7;
            border-color: #bbf7d0;
            color: var(--k-success);
        }
        .portal-readiness-card.pending .portal-readiness-icon {
            background: #f1f5f9;
            color: #64748b;
        }
        .portal-readiness-card strong { display: block; color: var(--k-blue-darker); font-size: var(--k-font-sm); line-height: 1.25; }
        .portal-readiness-card span { display: block; color: var(--k-gray-500); font-size: .68rem; line-height: 1.35; margin-top: .15rem; overflow-wrap: anywhere; }
        .logout {
            min-height: 30px;
            background: #fff;
            border: 1px solid #d6e1ef;
            color: #52657d;
            border-radius: 24px;
            cursor: pointer;
            padding: .22rem .65rem;
            font-size: var(--k-font-xs);
            font-weight: 700;
        }
        .logout:hover { border-color: var(--k-blue); color: var(--k-blue); background: var(--k-blue-light); }
        .logout-form { margin: 0; }

        @media(max-width:1100px) {
            .grid, .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .field, .field.span-8, .field.span-4 { grid-column: 1 / -1; }
            .embedded-mode-note, .pricing-mode-panel { grid-column: 1 / -1; }
            .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .tenant-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .search-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filter-grid > .actions { grid-column: 1 / -1; justify-content: flex-end; }
            .billing-filter-subscription,
            .billing-filter-invoice,
            .finance-filter-payment,
            .finance-filter-receivable,
            .accounting-filter-account,
            .accounting-filter-journal { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .billing-filter > .actions,
            .finance-filter > .actions,
            .accounting-filter > .actions { grid-column: 1 / -1; justify-content: flex-end; }
            .checks, .choice-grid, .feature-toggle-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .module-grid { grid-template-columns: 1fr; }
            .setup-flow { grid-template-columns: 1fr; }
            .portal-readiness-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .blocker-list { grid-template-columns: 1fr; }
            .invoice-layout, .invoice-panel-grid { grid-template-columns: 1fr; }
            .tax-snapshot-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .invoice-summary-card { position: static; }
        }
        @media(max-width:760px) {
            .sidebar { position: static; width: 100%; height: auto; }
            .content { margin-left: 0; }
            .shell { display: block; }
            .grid, .stats-grid, .checks, .choice-grid, .feature-toggle-grid, .module-grid, .setup-flow { grid-template-columns: 1fr; }
            .portal-readiness-grid { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
            .field, .field.full, .field.span-8, .field.span-4, .form-note.full, .form-intro, .form-section, .form-actions { grid-column: 1; }
            .embedded-mode-note, .pricing-mode-panel, .remote-config-panel { grid-column: 1; }
            .remote-config-panel { grid-template-columns: 1fr; }
            .form-section { grid-template-columns: 1fr; padding: .78rem; }
            .tax-snapshot-grid { grid-template-columns: 1fr; }
            .filter-grid { grid-template-columns: 1fr; }
            .filter-grid > .actions { grid-column: 1; justify-content: flex-start; }
            .billing-filter-subscription,
            .billing-filter-invoice,
            .finance-filter-payment,
            .finance-filter-receivable,
            .accounting-filter-account,
            .accounting-filter-journal { grid-template-columns: 1fr; }
            .billing-filter > .actions,
            .finance-filter > .actions,
            .accounting-filter > .actions { grid-column: 1; justify-content: flex-start; }
            .billing-filter .dms-btn,
            .billing-filter .dms-btn-outline,
            .finance-filter .dms-btn,
            .finance-filter .dms-btn-outline,
            .accounting-filter .dms-btn,
            .accounting-filter .dms-btn-outline { flex: 1 1 auto; }
            .section-header { flex-direction: column; }
            .sync-panel { min-width: 0; width: 100%; }
            .module-readiness { grid-template-columns: 1fr; }
            .module-readiness-item { border-right: 0; border-bottom: 1px solid #edf2f7; }
            .module-readiness-item:last-child { border-bottom: 0; }
            .tenant-timeline-item { grid-template-columns: 32px minmax(0, 1fr); }
            .tenant-timeline-time { grid-column: 2; white-space: normal; }
            .topbar { display: flex; align-items: flex-start; flex-direction: column; gap: .75rem; }
            .topbar h1 { max-width: none; }
            .topbar-right, .global-search { width: 100%; min-width: 0; justify-content: flex-start; }
            .page-actions-bar { justify-content: flex-start; }
            .page-actions-bar .actions { justify-content: flex-start; }
            .tenant-action-bar { align-items: flex-start; flex-direction: column; }
            .tenant-action-context { width: 100%; }
            .tenant-action-context > div > strong,
            .tenant-action-context > div > span { white-space: normal; }
            .content-area { padding: 1rem; }
        }
    </style>
</head>
<body>
@php
    $centralUnreadNotificationCount = auth()->check() && auth()->user()->hasCentralPermission('central.notifications.view')
        ? \App\Models\Central\CentralNotification::query()->where('status', 'unread')->count()
        : 0;
@endphp
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <strong>Platform Central</strong>
            <span>administrator console</span>
        </div>
        <nav class="nav">
            <div class="nav-group">
                <div class="nav-label">Platform</div>
                <a class="{{ request()->routeIs('central.dashboard') ? 'active' : '' }}" href="{{ route('central.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
                @if(auth()->user()->hasCentralPermission('central.tenants.manage'))<a class="{{ request()->routeIs('central.tenants.*') ? 'active' : '' }}" href="{{ route('central.tenants.index') }}"><i class="bi bi-building"></i> Tenant</a>@endif
                @if(auth()->user()->hasCentralPermission('central.modules.*') || auth()->user()->hasCentralPermission('central.modules.manage'))<a class="{{ request()->routeIs('central.modules.*') ? 'active' : '' }}" href="{{ route('central.modules.index') }}"><i class="bi bi-grid-3x3-gap"></i> Modul</a>@endif
            </div>

            @if(auth()->user()->hasCentralPermission('central.billing.view') || auth()->user()->hasCentralPermission('central.finance.view'))
                <div class="nav-group">
                    <div class="nav-label">Commercial</div>
                    @if(auth()->user()->hasCentralPermission('central.billing.view'))<a class="{{ request()->routeIs('central.billing.*') ? 'active' : '' }}" href="{{ route('central.billing.index') }}"><i class="bi bi-receipt"></i> Billing</a>@endif
                    @if(auth()->user()->hasCentralPermission('central.finance.view'))<a class="{{ request()->routeIs('central.finance.*') ? 'active' : '' }}" href="{{ route('central.finance.index') }}"><i class="bi bi-cash-stack"></i> Finance</a>@endif
                </div>
            @endif

            @if(auth()->user()->hasCentralPermission('central.accounting.view') || auth()->user()->hasCentralPermission('central.reporting.view'))
                <div class="nav-group">
                    <div class="nav-label">Accounting</div>
                    @if(auth()->user()->hasCentralPermission('central.accounting.view'))<a class="{{ request()->routeIs('central.accounting.*') ? 'active' : '' }}" href="{{ route('central.accounting.index') }}"><i class="bi bi-journal-text"></i> Accounting / GL</a>@endif
                    @if(auth()->user()->hasCentralPermission('central.reporting.view'))<a class="{{ request()->routeIs('central.reporting.*') ? 'active' : '' }}" href="{{ route('central.reporting.index') }}"><i class="bi bi-bar-chart"></i> Reporting</a>@endif
                    @if(auth()->user()->hasCentralPermission('central.reporting.view'))<a class="{{ request()->routeIs('central.tax-center.*') ? 'active' : '' }}" href="{{ route('central.tax-center.index') }}"><i class="bi bi-percent"></i> Tax Center</a>@endif
                </div>
            @endif

            <div class="nav-group">
                <div class="nav-label">Governance</div>
                @if(auth()->user()->hasCentralPermission('central.notifications.view'))<a class="{{ request()->routeIs('central.notifications.*') ? 'active' : '' }}" href="{{ route('central.notifications.index') }}"><i class="bi bi-bell"></i> Notification @if($centralUnreadNotificationCount > 0)<span class="nav-count">{{ $centralUnreadNotificationCount > 99 ? '99+' : $centralUnreadNotificationCount }}</span>@endif</a>@endif
                @if(auth()->user()->hasCentralPermission('central.audit.view'))<a class="{{ request()->routeIs('central.audit-logs.*') ? 'active' : '' }}" href="{{ route('central.audit-logs.index') }}"><i class="bi bi-shield-check"></i> Audit Log</a>@endif
                @if(auth()->user()->hasCentralPermission('central.settings.manage'))<a class="{{ request()->routeIs('central.settings.*') ? 'active' : '' }}" href="{{ route('central.settings.index') }}"><i class="bi bi-sliders"></i> Settings</a>@endif
                <a class="{{ request()->routeIs('central.security.*') ? 'active' : '' }}" href="{{ route('central.security.mfa') }}"><i class="bi bi-shield-lock"></i> Keamanan</a>
            </div>
        </nav>
    </aside>
    <main class="content">
        <header class="topbar">
            <div class="topbar-title">
                <h1>{{ $heading ?? $title ?? 'Central' }}</h1>
                <div class="breadcrumb">Central SaaS / {{ $heading ?? $title ?? 'Dashboard' }}</div>
            </div>
            <div class="topbar-right">
                <form method="get" action="{{ route('central.search.index') }}" class="global-search" role="search">
                    <i class="bi bi-search"></i>
                    <input name="q" value="{{ request('q') }}" placeholder="Cari tenant, invoice, modul..." aria-label="Cari data Central" minlength="2">
                    <button type="submit" aria-label="Cari"><i class="bi bi-arrow-right"></i></button>
                </form>
                <div class="date-pill"><i class="bi bi-calendar3"></i>{{ now('Asia/Jakarta')->format('d M Y') }}</div>
                <div class="user-pill"><span class="avatar-small"><i class="bi bi-person"></i></span>{{ auth()->user()->name }}</div>
                <form method="post" action="{{ route('central.logout') }}" class="logout-form">
                    @csrf
                    <button class="logout" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                </form>
            </div>
        </header>
        <section class="content-area">
            @if(isset($topAction))
                <div class="page-actions-bar">{{ $topAction }}</div>
            @endif
            @if(session('status') && ! session('status_module_id'))<div class="alert">{{ session('status') }}</div>@endif
            @if($errors->any() && old('_module_id') === null)
                <div class="alert error"><strong>Permintaan belum dapat diproses.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            {{ $slot }}
        </section>
    </main>
</div>
<script>
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-submit-once]');
        if (! form || event.defaultPrevented) return;
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        const button = form.querySelector('button[type="submit"]');
        if (! button) return;
        button.disabled = true;
        button.classList.add('is-loading');
        const loadingText = button.dataset.loadingText || 'Memproses...';
        button.innerHTML = '<span class="submit-spinner" aria-hidden="true"></span><span>' + loadingText + '</span>';
    });

    document.querySelectorAll('[data-deployment-form]').forEach(function (form) {
        const select = form.querySelector('[data-deployment-mode]');
        const remotePanel = form.querySelector('[data-remote-config-panel]');
        const embeddedNote = form.querySelector('[data-embedded-mode-note]');
        if (! select || ! remotePanel || ! embeddedNote) return;

        const syncDeploymentMode = function () {
            const isRemote = select.value === 'remote';
            remotePanel.classList.toggle('is-hidden', ! isRemote);
            embeddedNote.classList.toggle('is-hidden', isRemote);
            remotePanel.querySelectorAll('input, textarea, select').forEach(function (input) {
                input.disabled = ! isRemote;
            });
        };

        select.addEventListener('change', syncDeploymentMode);
        syncDeploymentMode();
    });

    document.querySelectorAll('[data-pricing-form]').forEach(function (form) {
        const modeInput = form.querySelector('[data-pricing-mode]');
        const panel = form.querySelector('[data-pricing-panel]');
        const negotiatedField = form.querySelector('[data-negotiated-price-field]');
        const negotiatedInput = form.querySelector('[data-negotiated-price]');
        const negotiatedHelp = form.querySelector('[data-negotiated-help]');
        const monthlyOverride = form.querySelector('[data-monthly-override]');
        const effectivePrice = form.querySelector('[data-effective-price]');
        const effectiveHelp = form.querySelector('[data-effective-help]');
        if (! modeInput || ! panel || ! negotiatedField || ! negotiatedInput || ! effectivePrice) return;

        const parseCurrency = function (value) {
            return Number(String(value || '').replace(/\D+/g, '')) || 0;
        };

        const formatIdr = function (cents) {
            const amount = Math.max(0, Math.round((Number(cents) || 0) / 100));
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(amount);
        };

        const syncPricingMode = function () {
            const mode = modeInput.value || 'inherit';
            const hasMonthlyOverride = monthlyOverride && monthlyOverride.value !== '';
            const defaultPrice = Number(effectivePrice.dataset.defaultPrice || 0);
            const negotiatedPrice = parseCurrency(negotiatedInput.value) * 100;
            const monthlyPrice = parseCurrency(monthlyOverride?.value) * 100;

            panel.classList.toggle('is-inherit', mode === 'inherit');
            panel.classList.toggle('is-negotiated', mode === 'negotiated');
            panel.classList.toggle('is-free', mode === 'free');
            panel.querySelectorAll('[data-pricing-copy]').forEach(function (copy) {
                copy.classList.toggle('is-active', copy.dataset.pricingCopy === mode);
            });

            negotiatedInput.readOnly = mode !== 'negotiated';
            negotiatedInput.required = mode === 'negotiated';
            negotiatedField.classList.toggle('is-disabled', mode !== 'negotiated');
            if (negotiatedHelp) {
                negotiatedHelp.textContent = mode === 'negotiated'
                    ? 'Wajib diisi untuk deal khusus tenant ini.'
                    : 'Tidak dipakai saat mode ini. Field dikunci agar tidak bias dengan harga efektif.';
            }

            let effective = defaultPrice;
            let source = 'default modul';
            if (mode === 'negotiated') {
                effective = negotiatedPrice;
                source = 'harga nego';
            } else if (mode === 'free') {
                effective = 0;
                source = 'free';
            }
            if (hasMonthlyOverride) {
                effective = monthlyPrice;
                source = 'override monthly modul';
            }

            effectivePrice.value = formatIdr(effective);
            if (effectiveHelp) {
                effectiveHelp.textContent = 'Sumber harga saat ini: ' + source + '.';
            }
        };

        modeInput.addEventListener('change', syncPricingMode);
        negotiatedInput.addEventListener('input', syncPricingMode);
        negotiatedInput.addEventListener('currency:changed', syncPricingMode);
        monthlyOverride?.addEventListener('input', syncPricingMode);
        monthlyOverride?.addEventListener('currency:changed', syncPricingMode);
        syncPricingMode();
    });

    document.querySelectorAll('[data-currency-input]').forEach(function (input) {
        const note = document.createElement('small');
        note.className = 'muted';
        note.dataset.currencyPreview = 'true';
        input.insertAdjacentElement('afterend', note);

        const parseCurrency = function (value) {
            return Number(String(value || '').replace(/\D+/g, '')) || 0;
        };
        const formatPlain = function (value) {
            const amount = parseCurrency(value);
            return amount > 0
                ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount)
                : '';
        };
        const syncPreview = function () {
            const amount = parseCurrency(input.value);
            note.textContent = amount > 0
                ? 'Preview: ' + new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0
                }).format(amount)
                : 'Preview: Rp 0';
        };

        input.addEventListener('input', function () {
            input.value = formatPlain(input.value);
            syncPreview();
            input.dispatchEvent(new Event('currency:changed', { bubbles: true }));
        });
        input.value = formatPlain(input.value);
        syncPreview();
    });
</script>
</body>
</html>
