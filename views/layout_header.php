<?php


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo_pagina) ?> – Recicladora Diaz</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ══ Tokens ══ */
        :root {
            --canvas:       #F5F5F7;
            --surface:      #FFFFFF;
            --ink:          #1D1D1F;
            --ink-2:        #6E6E73;
            --ink-3:        #86868B;
            --line:         rgba(0,0,0,.08);
            --line-strong:  rgba(0,0,0,.16);
            --fill:         rgba(0,0,0,.04);
            --fill-2:       rgba(0,0,0,.06);
            --accent:       #0A7D4F;
            --accent-hover: #086B43;
            --accent-soft:  #E8F3EC;
            --accent-ink:   #08643F;
            --accent-ring:  rgba(10,125,79,.22);
            --danger:       #DC2626;
            --font:         -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --font-display: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Inter", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --ease:         cubic-bezier(.16,1,.3,1);
            --dur:          .32s;
            --topbar-h:     64px;
            --sidebar-w:    248px;
            --radius-field: 10px;
            --elev-float:   0 0 0 1px var(--line), 0 24px 64px -16px rgba(0,0,0,.28);

            /* Compatibilidad: nombres que usan las vistas */
            --bg:          var(--canvas);
            --white:       var(--surface);
            --green-dark:  var(--accent);
            --green-mid:   var(--accent-hover);
            --green-light: var(--accent-soft);
            --text-dark:   var(--ink);
            --text-gray:   var(--ink-2);
            --border:      var(--line);
            --shadow-sm:   none;
            --shadow-md:   0 1px 2px rgba(0,0,0,.04), 0 16px 40px -12px rgba(0,0,0,.16);
            --radius-pill: 980px;
            --radius-card: 18px;
            --transition:  var(--dur) var(--ease);
        }

        /* ══ Base ══ */
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { -webkit-text-size-adjust:100%; }
        body {
            font-family:var(--font); font-size:14px; line-height:1.45; letter-spacing:-.003em;
            background:var(--canvas); color:var(--ink);
            display:flex; height:100vh; overflow:hidden;
            -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale;
        }
        button, input, select, textarea { font-family:inherit; }
        :focus-visible { outline:3px solid var(--accent-ring); outline-offset:2px; }
        ::selection { background:var(--accent-soft); }

        /* ══ Barra lateral ══ */
        .sidebar {
            width:var(--sidebar-w); height:100%; flex-shrink:0; z-index:100;
            display:flex; flex-direction:column; padding:0 12px 14px;
            background:var(--canvas); border-right:1px solid var(--line);
            transition:margin-left .5s var(--ease), visibility 0s linear 0s;
        }
        .sidebar.hidden {
            margin-left:calc(-1 * var(--sidebar-w)); visibility:hidden;
            transition:margin-left .5s var(--ease), visibility 0s linear .5s;
        }
        .logo-wrap {
            flex-shrink:0; height:var(--topbar-h); padding:0 10px;
            display:grid; grid-template-columns:32px 1fr; column-gap:10px; align-content:center;
        }
        .logo-wrap .logo-icon {
            grid-row:span 2; align-self:center; width:32px; height:32px; border-radius:9px;
            display:grid; place-items:center; background:var(--accent); color:#fff; font-size:15px;
        }
        .logo-wrap .logo-text { font-family:var(--font-display); font-size:14px; font-weight:600; letter-spacing:-.01em; line-height:1.25; color:var(--ink); }
        .logo-wrap .logo-sub  { font-size:12px; line-height:1.3; color:var(--ink-2); }

        .nav-scroll { flex:1; min-height:0; overflow-y:auto; margin:0 -12px; padding:12px 12px 16px; }
        .nav-group + .nav-group { margin-top:22px; }
        .nav-group-label {
            padding:0 10px; margin-bottom:6px;
            font-size:11px; font-weight:600; line-height:16px; letter-spacing:.06em; text-transform:uppercase; color:var(--ink-2);
        }
        .nav-menu { list-style:none; display:flex; flex-direction:column; gap:2px; }
        .nav-menu a {
            display:flex; align-items:center; gap:10px; padding:7px 9px;
            border:1px solid transparent; border-radius:10px;
            font-size:14px; line-height:20px; color:var(--ink); text-decoration:none; white-space:nowrap;
            transition:background-color .2s var(--ease), border-color .2s var(--ease), color .2s var(--ease), transform .35s var(--ease);
        }
        .nav-menu a span { min-width:0; overflow:hidden; text-overflow:ellipsis; }
        .nav-menu a i { width:18px; flex-shrink:0; text-align:center; font-size:14px; color:var(--ink-2); transition:color .2s var(--ease); }
        .nav-menu a:hover { background:rgba(0,0,0,.05); }
        .nav-menu a:hover i { color:var(--ink); }
        .nav-menu a:active { transform:scale(.98); transition-duration:.1s; }
        .nav-menu a.active { background:var(--accent-soft); border-color:rgba(10,125,79,.18); color:var(--accent-ink); font-weight:600; }
        .nav-menu a.active i { color:var(--accent); }

        .sidebar-footer {
            flex-shrink:0; display:flex; justify-content:space-between; gap:8px;
            margin:0 10px; padding-top:12px; border-top:1px solid var(--line);
            font-size:12px; line-height:16px; color:var(--ink-2);
        }

        /* ══ Contenedor principal y barra superior translúcida ══ */
        .main-content {
            flex:1; min-width:0; display:flex; flex-direction:column;
            overflow-x:hidden; overflow-y:auto; scroll-padding-top:calc(var(--topbar-h) + 16px);
        }
        .top-bar {
            position:sticky; top:0; z-index:50; flex-shrink:0; height:var(--topbar-h);
            display:flex; justify-content:space-between; align-items:center; gap:16px; padding:0 32px;
            background:rgba(245,245,247,.72);
            -webkit-backdrop-filter:saturate(180%) blur(16px); backdrop-filter:saturate(180%) blur(16px);
            border-bottom:1px solid var(--line);
        }
        .top-left { display:flex; align-items:center; gap:12px; min-width:0; }
        .menu-btn {
            width:34px; height:34px; border-radius:10px; border:none; background:none; cursor:pointer;
            display:grid; place-items:center; font-size:15px; color:var(--ink-2);
            transition:background-color .2s var(--ease), color .2s var(--ease), transform .3s var(--ease);
        }
        .menu-btn:hover { background:var(--fill-2); color:var(--ink); }
        .menu-btn:active { transform:scale(.92); }

        .search-bar {
            position:relative; display:flex; align-items:center; gap:9px; width:340px; height:36px; padding:0 8px 0 12px;
            background:var(--fill-2); border:1px solid transparent; border-radius:var(--radius-field);
            transition:background-color .2s var(--ease), border-color .2s var(--ease), box-shadow .2s var(--ease);
        }
        .search-bar:focus-within { background:var(--surface); border-color:var(--accent); box-shadow:0 0 0 4px var(--accent-ring); }
        .search-bar > i { color:var(--ink-2); font-size:13px; }
        .search-bar input { flex:1; min-width:0; border:none; outline:none; background:transparent; font-size:14px; color:var(--ink); }
        .search-bar input::placeholder { color:var(--ink-2); }
        .search-bar input::-webkit-search-cancel-button { cursor:pointer; }
        .search-bar .kbd {
            flex-shrink:0; font:500 11px/1 var(--font); color:var(--ink-2); background:var(--surface);
            border:1px solid var(--line); border-radius:6px; padding:4px 6px; transition:opacity .2s var(--ease);
        }
        .search-bar:focus-within .kbd { opacity:0; }
        .search-res {
            position:absolute; left:0; right:0; top:calc(100% + 8px); min-width:360px; max-height:440px; overflow-y:auto;
            z-index:2000; display:none; padding:6px;
            background:var(--surface);
            border:1px solid var(--line); border-radius:14px; box-shadow:var(--shadow-md); transform-origin:top left;
        }
        .search-res.open { display:block; animation:popIn .28s var(--ease); }
        .sr-grupo { font-size:12px; font-weight:600; color:var(--ink-2); padding:10px 10px 4px; }
        .sr-item { display:flex; align-items:center; gap:11px; padding:8px 10px; border-radius:10px; text-decoration:none; color:var(--ink); cursor:pointer; transition:background-color .15s var(--ease); }
        .sr-item i { width:30px; height:30px; border-radius:8px; background:var(--fill-2); color:var(--ink-2); display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; margin:0; transition:background-color .15s var(--ease), color .15s var(--ease); }
        .sr-item b { display:block; font-size:14px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sr-item small { display:block; font-size:12px; color:var(--ink-2); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sr-item div { min-width:0; }
        .sr-item.act, .sr-item:hover { background:var(--accent-soft); }
        .sr-item.act i { background:var(--accent); color:#fff; }
        .sr-item mark { background:rgba(255,204,0,.38); color:inherit; border-radius:3px; padding:0 1px; }
        .sr-vacio { padding:16px 10px; font-size:13px; color:var(--ink-2); text-align:center; }
        .sr-filtro { font-size:12px; color:var(--accent-ink); background:var(--accent-soft); border-radius:8px; padding:8px 10px; margin-bottom:4px; }
        tr.fila-oculta { display:none; }

        .top-right { display:flex; align-items:center; gap:14px; flex-shrink:0; }
        .user-badge { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:500; color:var(--ink); }
        .user-avatar {
            width:32px; height:32px; border-radius:50%; flex-shrink:0; display:grid; place-items:center;
            background:var(--accent-soft); color:var(--accent-ink); font-size:13px; font-weight:600;
        }
        .logout-btn {
            display:inline-flex; align-items:center; gap:7px; height:32px; padding:0 13px; white-space:nowrap;
            border-radius:var(--radius-pill); border:1px solid var(--line); background:transparent;
            font-size:13px; font-weight:500; color:var(--ink-2); text-decoration:none;
            transition:background-color .2s var(--ease), color .2s var(--ease), border-color .2s var(--ease), transform .4s var(--ease);
        }
        .logout-btn:hover { background:var(--surface); color:var(--danger); border-color:rgba(220,38,38,.25); }

        /* ══ Área de contenido ══ */
        .sections-wrap { flex:1 0 auto; width:100%; max-width:1440px; margin:0 auto; padding:40px 48px 96px; }
        .section-header { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:32px; }
        .section-title {
            font-family:var(--font-display); font-size:clamp(28px, 1.6vw + 16px, 40px); font-weight:700;
            letter-spacing:-.03em; line-height:1.08; color:var(--ink);
        }
        .section-title > i { display:none; }

        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:32px; }
        .stat-card { position:relative; background:var(--surface); border:1px solid var(--line); border-radius:var(--radius-card); padding:20px 22px; }
        .stat-card .stat-label { font-size:13px; font-weight:500; color:var(--ink-2); margin-bottom:8px; }
        .stat-card .stat-value {
            font-family:var(--font-display); font-size:32px; font-weight:600; letter-spacing:-.025em; line-height:1.1;
            color:var(--ink); font-variant-numeric:tabular-nums;
        }
        .stat-card .stat-icon { position:absolute; top:20px; right:22px; font-size:15px; color:var(--ink-3); }

        /* Tablas */
        .table-card { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius-card); overflow:auto; }
        .data-table { width:100%; border-collapse:collapse; font-variant-numeric:tabular-nums; }
        .data-table th {
            background:transparent; font-size:12px; font-weight:600; color:var(--ink-2); text-align:left;
            padding:14px 20px; border-bottom:1px solid var(--line); white-space:nowrap;
        }
        .data-table td { padding:14px 20px; font-size:14px; color:var(--ink); border-bottom:1px solid var(--line); vertical-align:middle; }
        .data-table tr:last-child td { border-bottom:none; }
        .data-table tbody tr { transition:background-color .2s var(--ease); }
        .data-table tbody tr:hover td { background:rgba(0,0,0,.02); }
        .badge { display:inline-flex; align-items:center; gap:4px; min-height:22px; padding:2px 9px; border-radius:var(--radius-pill); font-size:12px; font-weight:500; white-space:nowrap; }
        .badge-green { background:var(--accent-soft); color:var(--accent-ink); }
        .badge-gray  { background:var(--fill-2); color:var(--ink-2); }
        .btn-icon {
            width:32px; height:32px; border-radius:9px; border:none; background:none; cursor:pointer;
            display:inline-flex; align-items:center; justify-content:center; font-size:14px; color:var(--ink-2);
            transition:background-color .2s var(--ease), color .2s var(--ease), transform .3s var(--ease);
        }
        .btn-icon:hover { background:var(--fill-2); color:var(--ink); }
        .btn-icon:active { transform:scale(.92); }
        .btn-icon.danger:hover { background:#FEF2F2; color:var(--danger); }
        .email-link { color:var(--accent); text-decoration:none; font-size:14px; }
        .email-link:hover { text-decoration:underline; text-underline-offset:3px; }

        /* ══ Botones ══ */
        .btn-primary, .btn-accept, .btn-cancel, .dlg-ok {
            display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 18px;
            border:none; border-radius:var(--radius-pill); font-size:14px; font-weight:500; letter-spacing:-.005em;
            text-decoration:none; white-space:nowrap; cursor:pointer;
            transition:background-color .2s var(--ease), filter .2s var(--ease), transform .45s var(--ease);
        }
        .btn-primary, .btn-accept { background:var(--accent); color:#fff; }
        .btn-primary:hover, .btn-accept:hover { background:var(--accent-hover); }
        .btn-cancel { background:var(--fill-2); color:var(--ink); }
        .btn-cancel:hover { background:rgba(0,0,0,.1); }
        /* Elevación sutil y escala táctil */
        .btn-primary:hover, .btn-accept:hover, .btn-cancel:hover, .dlg-ok:hover, .logout-btn:hover,
        .db-btn:hover, .cal-hoy-btn:hover, .cal-nav-btn:hover, .resp-action-btn:hover, .al-item:hover { transform:translateY(-1px); }
        .btn-primary:active, .btn-accept:active, .btn-cancel:active, .dlg-ok:active, .logout-btn:active,
        .db-btn:active, .cal-hoy-btn:active, .cal-nav-btn:active, .resp-action-btn:active, .al-item:active {
            transform:scale(.98); transition-duration:.1s;
        }

        /* ══ Campos de formulario (normaliza también estilos en línea de las vistas) ══ */
        :where(.sections-wrap) :is(input, select, textarea):where(:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=range]):not([type=color]):not([type=hidden])) {
            border:1px solid var(--line-strong); border-radius:var(--radius-field); padding:9px 12px;
            font-size:14px; color:var(--ink); background-color:var(--surface); outline:none;
            transition:border-color .2s var(--ease), box-shadow .2s var(--ease);
        }
        :where(.sections-wrap) :is(input, select, textarea):where(:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=range]):not([type=color]):not([type=hidden])) {
            border-width:1px !important; border-color:var(--line-strong) !important;
        }
        :where(.sections-wrap) :is(input, select, textarea):where(:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=range]):not([type=color]):not([type=hidden])):focus {
            border-color:var(--accent) !important; box-shadow:0 0 0 4px var(--accent-ring);
        }
        :where(.sections-wrap) :is(input, select, textarea)::placeholder { color:var(--ink-3); }
        input[type=checkbox], input[type=radio] { accent-color:var(--accent); }

        /* ══ Calendario ══ */
        .cal-toolbar { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:24px; }
        .cal-nav { display:flex; align-items:center; gap:8px; }
        .cal-nav-btn {
            width:34px; height:34px; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center;
            background:var(--surface); border:1px solid var(--line); font-size:13px; color:var(--ink);
            transition:border-color .2s var(--ease), transform .45s var(--ease);
        }
        .cal-nav-btn:hover { border-color:var(--line-strong); }
        .cal-month { font-family:var(--font-display); font-size:21px; font-weight:600; letter-spacing:-.02em; color:var(--ink); min-width:180px; text-align:center; }
        .cal-grid { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius-card); overflow:hidden; }
        .cal-grid table { width:100%; border-collapse:collapse; table-layout:fixed; }
        .cal-grid th { background:transparent; color:var(--ink-2); text-align:center; padding:12px 0; font-size:12px; font-weight:600; border-bottom:1px solid var(--line); }
        .cal-grid td {
            border-right:1px solid var(--line); border-bottom:1px solid var(--line); height:104px; padding:8px 10px;
            vertical-align:top; font-size:13px; color:var(--ink); width:14.28%;
        }
        .cal-grid tr > td:last-child { border-right:none; }
        .cal-grid tbody tr:last-child td { border-bottom:none; }
        .cal-grid td.today { background:transparent; color:var(--ink); }
        .cal-grid td.today .day-num { background:var(--accent); color:#fff; font-weight:600; }
        .day-num {
            display:inline-flex; align-items:center; justify-content:center; min-width:26px; height:26px; padding:0 4px;
            border-radius:var(--radius-pill); font-size:13px; font-weight:500; font-variant-numeric:tabular-nums;
        }
        .day-dots { display:flex; justify-content:center; gap:3px; margin-top:4px; }
        .day-dot { width:6px; height:6px; border-radius:50%; background:var(--accent); display:inline-block; }

        .upcoming-section { margin-top:32px; background:var(--surface); border:1px solid var(--line); border-radius:var(--radius-card); padding:24px; }
        .upcoming-title { font-family:var(--font-display); font-size:17px; font-weight:600; letter-spacing:-.015em; margin-bottom:14px; color:var(--ink); }
        .upcoming-empty { text-align:center; color:var(--ink-2); padding:24px 0; font-size:14px; }
        .upcoming-list { list-style:none; display:flex; flex-direction:column; gap:2px; }
        .upcoming-item { display:flex; align-items:center; gap:14px; padding:10px 12px; border-radius:12px; background:transparent; transition:background-color .2s var(--ease); }
        .upcoming-item:hover { background:var(--canvas); }
        .upcoming-date {
            display:flex; flex-direction:column; align-items:center; min-width:46px; padding:6px 8px; line-height:1.1;
            background:var(--fill); color:var(--ink); border-radius:10px;
        }
        .upcoming-date--hoy { background:var(--accent); color:#fff; }
        .upcoming-day { font-size:19px; font-weight:600; letter-spacing:-.02em; font-variant-numeric:tabular-nums; }
        .upcoming-mon { font-size:11px; font-weight:500; opacity:.8; }
        .upcoming-info { flex:1; min-width:0; }
        .upcoming-name { font-weight:600; font-size:14px; margin:0 0 2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .upcoming-desc { font-size:13px; color:var(--ink-2); margin:0 0 3px; }
        .upcoming-time { font-size:12px; color:var(--ink-2); margin:0; }
        .upcoming-time i { margin-right:4px; }
        .upcoming-del {
            background:none; border:none; cursor:pointer; color:var(--ink-3); font-size:13px; padding:7px; border-radius:8px;
            transition:color .2s var(--ease), background-color .2s var(--ease);
        }
        .upcoming-del:hover { color:var(--danger); background:#FEF2F2; }

        /* ══ Modales ══ */
        .modal-overlay {
            position:fixed; inset:0; z-index:1000; display:none; justify-content:center; align-items:center; padding:24px;
            background:rgba(0,0,0,.28); -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px);
        }
        .modal-overlay.open { display:flex; animation:ovIn .25s ease-out; }
        .modal-box {
            background:var(--surface); border-radius:22px; width:min(480px,92vw); max-height:calc(100vh - 48px); overflow-y:auto;
            box-shadow:var(--elev-float); animation:modalIn .5s var(--ease);
        }
        @keyframes ovIn    { from{opacity:0} to{opacity:1} }
        @keyframes modalIn { from{opacity:0;transform:translateY(12px) scale(.96)} to{opacity:1;transform:none} }
        @keyframes popIn   { from{opacity:0;transform:translateY(-4px) scale(.98)} to{opacity:1;transform:none} }
        @keyframes fadeUp  { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }
        .modal-head { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:22px 24px 4px; }
        .modal-head h3 { font-family:var(--font-display); font-size:21px; font-weight:600; letter-spacing:-.02em; color:var(--ink); }
        .modal-head h3 > i { display:none; }
        .modal-close {
            width:30px; height:30px; border-radius:50%; border:none; cursor:pointer; flex-shrink:0;
            display:flex; align-items:center; justify-content:center; background:var(--fill-2); color:var(--ink-2); font-size:13px;
            transition:background-color .2s var(--ease), color .2s var(--ease), transform .3s var(--ease);
        }
        .modal-close:hover { background:rgba(0,0,0,.1); color:var(--ink); }
        .modal-close:active { transform:scale(.92); }
        .modal-body { padding:20px 24px 24px; display:flex; flex-direction:column; gap:16px; }
        .form-row { display:flex; flex-direction:column; gap:6px; }
        .form-row label { font-size:13px; font-weight:500; color:var(--ink-2); }
        .form-row textarea { resize:vertical; min-height:80px; }
        .modal-foot { display:flex; gap:10px; justify-content:flex-end; padding:16px 24px 20px; border-top:1px solid var(--line); background:transparent; }

        /* ══ Diálogos (confirmar / avisar) ══ */
        .dlg-overlay {
            position:fixed; inset:0; z-index:3000; display:none; justify-content:center; align-items:center; padding:24px;
            background:rgba(0,0,0,.28); -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px);
        }
        .dlg-overlay.open { display:flex; animation:ovIn .25s ease-out; }
        .dlg-box {
            background:var(--surface); border-radius:22px; width:min(380px,92vw); text-align:center; padding:28px 24px 20px;
            box-shadow:var(--elev-float); animation:modalIn .5s var(--ease);
        }
        .dlg-icon { width:52px; height:52px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:21px; margin-bottom:14px; }
        .dlg-title { font-family:var(--font-display); font-size:19px; font-weight:600; letter-spacing:-.015em; color:var(--ink); margin-bottom:6px; }
        .dlg-msg { font-size:14px; color:var(--ink-2); line-height:1.5; }
        .dlg-msg strong { color:var(--ink); font-weight:600; }
        .dlg-foot { display:flex; gap:10px; justify-content:center; margin-top:24px; }
        .dlg-foot > button { flex:1; }
        .dlg-ok { color:#fff; }
        .dlg-ok:hover { filter:brightness(.92); }
        .dlg-danger  .dlg-icon { background:#FEF2F2; color:var(--danger); }         .dlg-danger  .dlg-ok { background:var(--danger); }
        .dlg-warning .dlg-icon { background:#FFF7E6; color:#B45309; }               .dlg-warning .dlg-ok { background:#B45309; }
        .dlg-info    .dlg-icon { background:var(--accent-soft); color:var(--accent); } .dlg-info    .dlg-ok { background:var(--accent); }
        .dlg-success .dlg-icon { background:var(--accent-soft); color:var(--accent); } .dlg-success .dlg-ok { background:var(--accent); }

        /* ══ Responsivo ══ */
        @media (max-width:1024px) {
            .sections-wrap { padding:32px 28px 80px; }
            .top-bar { padding:0 20px; }
            .search-bar { width:260px; }
        }
        @media (max-width:700px) {
            .sidebar {
                position:absolute; top:var(--topbar-h); height:calc(100% - var(--topbar-h));
                background:rgba(245,245,247,.88); -webkit-backdrop-filter:saturate(180%) blur(20px); backdrop-filter:saturate(180%) blur(20px);
                box-shadow:var(--shadow-md);
                transition:transform .45s var(--ease), visibility 0s linear 0s;
            }
            .sidebar.hidden {
                margin-left:0; transform:translateX(-100%);
                transition:transform .45s var(--ease), visibility 0s linear .45s;
            }
            .sections-wrap { padding:24px 16px 64px; }
            .top-bar { padding:0 12px; gap:10px; }
            .top-left { flex:1; }
            .search-bar { width:auto; flex:1; }
            .search-bar .kbd, .user-badge span { display:none; }
            .search-res { min-width:0; }
            .stat-card { padding:16px 18px; }
            .stat-card .stat-icon { display:none; }
            .logout-btn { font-size:0; gap:0; width:32px; padding:0; justify-content:center; }
            .logout-btn i { font-size:13px; }
        }
        @media (prefers-reduced-motion:reduce) {
            *, *::before, *::after { animation-duration:.01ms !important; animation-iteration-count:1 !important; transition-duration:.01ms !important; scroll-behavior:auto !important; }
        }
    </style>
</head>
<body>

<nav class="sidebar" id="sidebar" aria-label="Menú principal">
<?php require_once __DIR__ . '/permisos.php'; $__dueno = es_dueno(); ?>
    <div class="logo-wrap">
        <div class="logo-icon"><i class="fa-solid fa-recycle" aria-hidden="true"></i></div>
        <div class="logo-text">Recicladora Díaz</div>
        <div class="logo-sub">Panel de administración</div>
    </div>

    <div class="nav-scroll">
        <div class="nav-group">
            <p class="nav-group-label" id="nav-g-operacion">Operación</p>
            <ul class="nav-menu" aria-labelledby="nav-g-operacion">
                <li><a href="index.php?menu=dashboard" <?= ($pagina_activa ?? '') === 'dashboard' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gauge-high" aria-hidden="true"></i><span>Dashboard</span></a></li>
                <li><a href="index.php?menu=compras&opc=tabla" <?= ($pagina_activa ?? '') === 'compras' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-receipt" aria-hidden="true"></i><span>Compras</span></a></li>
<?php if ($__dueno): ?>
                <li><a href="index.php?menu=ventas" <?= ($pagina_activa ?? '') === 'ventas' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-dollar-sign" aria-hidden="true"></i><span>Ventas</span></a></li>
<?php endif; ?>
                <li><a href="index.php?menu=material&opc=tabla" <?= ($pagina_activa ?? '') === 'material' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-box-archive" aria-hidden="true"></i><span>Materiales</span></a></li>
<?php if ($__dueno): ?>
                <li><a href="index.php?menu=tickets&opc=tabla" <?= ($pagina_activa ?? '') === 'tickets' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-ticket" aria-hidden="true"></i><span>Comprobantes</span></a></li>
<?php endif; ?>
            </ul>
        </div>

        <div class="nav-group">
            <p class="nav-group-label" id="nav-g-seguimiento">Seguimiento</p>
            <ul class="nav-menu" aria-labelledby="nav-g-seguimiento">
                <li><a href="index.php?menu=calendario" <?= ($pagina_activa ?? '') === 'calendario' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i><span>Calendario</span></a></li>
<?php if ($__dueno): ?>
                <li><a href="index.php?menu=metas&opc=tabla" <?= ($pagina_activa ?? '') === 'metas' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-leaf" aria-hidden="true"></i><span>Metas ambientales</span></a></li>
                <li><a href="index.php?menu=usuarios&opc=tabla" <?= ($pagina_activa ?? '') === 'usuarios' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-users" aria-hidden="true"></i><span>Usuarios</span></a></li>
<?php endif; ?>
            </ul>
        </div>

<?php if ($__dueno): ?>
        <div class="nav-group">
            <p class="nav-group-label" id="nav-g-sistema">Sistema</p>
            <ul class="nav-menu" aria-labelledby="nav-g-sistema">
                <li><a href="index.php?menu=respaldos&opc=tabla" <?= ($pagina_activa ?? '') === 'respaldos' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-database" aria-hidden="true"></i><span>Respaldos</span></a></li>
                <li><a href="index.php?menu=logs&opc=tabla" <?= ($pagina_activa ?? '') === 'logs' ? 'class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i><span>Logs</span></a></li>
            </ul>
        </div>
<?php endif; ?>
    </div>

    <div class="sidebar-footer"><span>Recicladora Díaz</span><span>&copy; <?= date('Y') ?></span></div>
</nav>

<main class="main-content">
    <header class="top-bar">
        <div class="top-left">
            <button class="menu-btn" onclick="toggleSidebar()" title="Menú">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="search-bar" id="buscador">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="buscarInput" placeholder="Buscar…" autocomplete="off" aria-label="Buscar en el sistema">
                <kbd class="kbd" aria-hidden="true">⌘K</kbd>
                <div class="search-res" id="buscarRes" role="listbox"></div>
            </div>
        </div>
        <div class="top-right">
            <div class="user-badge">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 1)) ?>
                </div>
                <span><?= e($_SESSION['nombre'] ?? 'Admin') ?></span>
            </div>
            <a href="index.php?menu=logout" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión
            </a>
        </div>
    </header>
    <div class="sections-wrap">