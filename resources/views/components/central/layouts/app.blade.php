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
        .nav { padding: .35rem .75rem .75rem; display: grid; gap: .1rem; }
        .nav::before {
            content: "Central";
            font-size: .62rem;
            text-transform: uppercase;
            color: #718198;
            font-weight: 700;
            padding: 0 .6rem;
            margin-bottom: .4rem;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--k-gray-200);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
        }
        .topbar h1 {
            font-size: var(--k-font-page-title);
            font-weight: 700;
            color: var(--k-blue-darker);
            margin: 0;
            line-height: 1.22;
        }
        .breadcrumb { display: flex; gap: .4rem; color: #63758c; font-size: var(--k-font-xs); margin-top: .2rem; }
        .topbar-right { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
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

        .grid, .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .875rem; margin-bottom: 1.25rem; }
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
        .filter-grid { display: grid; grid-template-columns: minmax(240px, 1fr) minmax(240px, 1fr) auto; gap: .75rem; align-items: end; }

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
        .empty-state { text-align: center; padding: 2.2rem 1rem; color: var(--k-gray-500); }
        .empty-state i { display: block; margin-bottom: .6rem; color: var(--k-gray-400); font-size: 1.6rem; }
        .empty-state strong { display: block; color: var(--k-gray-800); margin-bottom: .2rem; }

        .badge { padding: .22rem .62rem; border-radius: 999px; font-size: .7rem; font-weight: 700; display: inline-block; line-height: 1.2; background: var(--k-gray-100); color: var(--k-gray-600); }
        .badge.active, .badge.ready { background: #ecfdf3; color: #15803d; }
        .badge.pending { background: var(--k-orange-light); color: var(--k-orange-dark); }
        .badge.suspended, .badge.missing { background: #fee2e2; color: var(--k-red); }

        .alert { padding: .75rem .9rem; border-radius: 8px; margin-bottom: 1rem; background: #ecfdf3; color: #15803d; border: 1px solid #bbf7d0; font-size: .82rem; }
        .alert.error { background: #fee2e2; color: #991b1b; border-color: #fecaca; }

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
        .field { min-width: 0; grid-column: span 6; color: var(--k-gray-700); font-size: var(--k-font-sm); font-weight: 700; display: grid; gap: .3rem; }
        .field.full { grid-column: 1 / -1; }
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
        .form-note i { color: var(--k-blue); margin-top: .02rem; }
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

        @media(max-width:1100px) {
            .grid, .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .field, .field.span-8, .field.span-4 { grid-column: 1 / -1; }
            .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .checks, .choice-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .module-grid { grid-template-columns: 1fr; }
            .setup-flow { grid-template-columns: 1fr; }
            .blocker-list { grid-template-columns: 1fr; }
        }
        @media(max-width:760px) {
            .sidebar { position: static; width: 100%; height: auto; }
            .content { margin-left: 0; }
            .shell { display: block; }
            .grid, .stats-grid, .checks, .choice-grid, .module-grid, .setup-flow { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
            .field, .field.full, .field.span-8, .field.span-4, .form-intro, .form-section, .form-actions { grid-column: 1; }
            .form-section { grid-template-columns: 1fr; padding: .78rem; }
            .filter-grid { grid-template-columns: 1fr; }
            .section-header { flex-direction: column; }
            .module-readiness { grid-template-columns: 1fr; }
            .module-readiness-item { border-right: 0; border-bottom: 1px solid #edf2f7; }
            .module-readiness-item:last-child { border-bottom: 0; }
            .topbar { align-items: flex-start; flex-direction: column; gap: .75rem; }
            .content-area { padding: 1rem; }
        }
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <strong>Platform Central</strong>
            <span>administrator console</span>
        </div>
        <nav class="nav">
            <a class="{{ request()->routeIs('central.dashboard') ? 'active' : '' }}" href="{{ route('central.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
            @if(auth()->user()->hasCentralPermission('central.tenants.manage'))<a class="{{ request()->routeIs('central.tenants.*') ? 'active' : '' }}" href="{{ route('central.tenants.index') }}"><i class="bi bi-building"></i> Tenant</a>@endif
            @if(auth()->user()->hasCentralPermission('central.modules.*') || auth()->user()->hasCentralPermission('central.modules.manage'))<a class="{{ request()->routeIs('central.modules.*') ? 'active' : '' }}" href="{{ route('central.modules.index') }}"><i class="bi bi-grid-3x3-gap"></i> Modul</a>@endif
            @if(auth()->user()->hasCentralPermission('central.audit.view'))<a class="{{ request()->routeIs('central.audit-logs.*') ? 'active' : '' }}" href="{{ route('central.audit-logs.index') }}"><i class="bi bi-shield-check"></i> Audit Log</a>@endif
        </nav>
    </aside>
    <main class="content">
        <header class="topbar">
            <div>
                <h1>{{ $heading ?? $title ?? 'Central' }}</h1>
                <div class="breadcrumb">Central SaaS / {{ $heading ?? $title ?? 'Dashboard' }}</div>
            </div>
            <div class="topbar-right">
                <div class="date-pill"><i class="bi bi-calendar3"></i>{{ now('Asia/Jakarta')->format('d M Y') }}</div>
                <div class="user-pill"><span class="avatar-small"><i class="bi bi-person"></i></span>{{ auth()->user()->name }}</div>
                {{ $topAction ?? '' }}
                <form method="post" action="{{ route('central.logout') }}" style="margin:0">
                    @csrf
                    <button class="logout" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                </form>
            </div>
        </header>
        <section class="content-area">
            @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
            @if($errors->any())
                <div class="alert error"><strong>Permintaan belum dapat diproses.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            {{ $slot }}
        </section>
    </main>
</div>
</body>
</html>
