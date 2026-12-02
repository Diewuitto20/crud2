<?php


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo_pagina) ?> – Recicladora Diaz</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg:          #f0f2f5;
            --white:       #ffffff;
            --sidebar-w:   260px;
            --green-dark:  #1a5632;
            --green-mid:   #2e7d52;
            --green-light: #e8f5ee;
            --text-dark:   #1f2937;
            --text-gray:   #6b7280;
            --border:      #e5e7eb;
            --shadow-sm:   0 1px 4px rgba(0,0,0,.07);
            --shadow-md:   0 4px 16px rgba(0,0,0,.10);
            --radius-pill: 30px;
            --radius-card: 14px;
            --transition:  .2s ease;
        }
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Roboto',sans-serif; background:var(--bg); color:var(--text-dark); display:flex; height:100vh; overflow:hidden; }

        .sidebar { width:var(--sidebar-w); background:var(--white); height:100%; display:flex; flex-direction:column; padding:24px 16px; box-shadow:2px 0 12px rgba(0,0,0,.06); transition:transform var(--transition); z-index:100; flex-shrink:0; }
        .sidebar.hidden { transform:translateX(calc(-1 * var(--sidebar-w))); position:absolute; }
        .logo-wrap { background:var(--green-dark); border-radius:12px; padding:18px 12px; text-align:center; margin-bottom:28px; }
        .logo-wrap .logo-icon { font-size:28px; color:#fff; margin-bottom:6px; }
        .logo-wrap .logo-text { color:#fff; font-weight:700; font-size:15px; line-height:1.3; }
        .logo-wrap .logo-sub  { color:rgba(255,255,255,.65); font-size:11px; margin-top:2px; }
        .nav-menu { list-style:none; flex:1; overflow-y:auto; }
        .nav-menu li { margin-bottom:2px; }
        .nav-menu a { display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:10px; font-size:14.5px; color:var(--text-gray); text-decoration:none; transition:background var(--transition), color var(--transition); }
        .nav-menu a i { width:18px; text-align:center; font-size:15px; flex-shrink:0; }
        .nav-menu a:hover { background:#f3f4f6; color:var(--text-dark); }
        .nav-menu a.active { background:var(--green-light); color:var(--green-dark); font-weight:500; }
        .sidebar-footer { border-top:1px solid var(--border); padding-top:14px; font-size:12px; color:var(--text-gray); text-align:center; margin-top:8px; }

        
        .main-content { flex:1; display:flex; flex-direction:column; overflow:hidden; min-width:0; }
        .top-bar { background:var(--white); display:flex; justify-content:space-between; align-items:center; padding:14px 28px; border-bottom:1px solid var(--border); box-shadow:var(--shadow-sm); gap:16px; flex-shrink:0; }
        .top-left { display:flex; align-items:center; gap:16px; }
        .menu-btn { font-size:20px; cursor:pointer; color:var(--text-gray); transition:color var(--transition); background:none; border:none; }
        .menu-btn:hover { color:var(--text-dark); }
        .search-bar { display:flex; align-items:center; background:var(--bg); border:1px solid var(--border); border-radius:var(--radius-pill); padding:8px 16px; width:280px; transition:border-color var(--transition); }
        .search-bar:focus-within { border-color:var(--green-mid); background:#fff; }
        .search-bar i { color:var(--text-gray); font-size:14px; margin-right:10px; }
        .search-bar input { border:none; outline:none; font-size:14px; width:100%; background:transparent; }
        .search-bar { position:relative; width:340px; }
        .search-bar input::-webkit-search-cancel-button { cursor:pointer; }
        .search-res { position:absolute; left:0; right:0; top:calc(100% + 8px); background:#fff; border:1px solid var(--border); border-radius:12px; box-shadow:var(--shadow-md); max-height:420px; overflow-y:auto; z-index:2000; display:none; padding:6px; min-width:340px; }
        .search-res.open { display:block; }
        .sr-grupo { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:var(--text-gray); padding:8px 10px 4px; }
        .sr-item { display:flex; align-items:center; gap:11px; padding:8px 10px; border-radius:8px; text-decoration:none; color:var(--text-dark); cursor:pointer; }
        .sr-item i { width:30px; height:30px; border-radius:8px; background:var(--green-light); color:var(--green-dark); display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; margin:0; }
        .sr-item b { display:block; font-size:13.5px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sr-item small { display:block; font-size:12px; color:var(--text-gray); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sr-item div { min-width:0; }
        .sr-item.act, .sr-item:hover { background:#f3f4f6; }
        .sr-item mark { background:#fef08a; color:inherit; border-radius:2px; }
        .sr-vacio { padding:14px 10px; font-size:13px; color:var(--text-gray); text-align:center; }
        .sr-filtro { font-size:12px; color:var(--green-dark); background:var(--green-light); border-radius:8px; padding:7px 10px; margin-bottom:4px; }
        tr.fila-oculta { display:none; }
        .top-right { display:flex; align-items:center; gap:16px; }
        .user-badge { display:flex; align-items:center; gap:10px; font-size:14px; color:var(--text-dark); }
        .user-avatar { width:34px; height:34px; border-radius:50%; background:var(--green-dark); color:#fff; display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:600; flex-shrink:0; }
        .logout-btn { display:flex; align-items:center; gap:6px; font-size:14px; color:var(--text-gray); text-decoration:none; padding:7px 14px; border-radius:8px; border:1px solid var(--border); transition:all var(--transition); white-space:nowrap; }
        .logout-btn:hover { background:#fef2f2; color:#dc2626; border-color:#fca5a5; }

        .sections-wrap { flex:1; overflow-y:auto; padding:28px 32px; }
        .section-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
        .section-title { font-size:22px; font-weight:600; color:var(--text-dark); }

        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:14px; margin-bottom:24px; }
        .stat-card { background:var(--white); border-radius:var(--radius-card); padding:18px 20px; border:1px solid var(--border); }
        .stat-card .stat-label { font-size:12px; color:var(--text-gray); margin-bottom:6px; }
        .stat-card .stat-value { font-size:26px; font-weight:600; color:var(--text-dark); }
        .stat-card .stat-icon  { font-size:20px; color:var(--green-mid); float:right; margin-top:-4px; }

        .table-card { background:var(--white); border-radius:var(--radius-card); border:1px solid var(--border); overflow:hidden; box-shadow:var(--shadow-sm); }
        .data-table { width:100%; border-collapse:collapse; }
        .data-table th { background:#f9fafb; font-size:12px; font-weight:500; color:var(--text-gray); text-align:left; padding:12px 16px; border-bottom:1px solid var(--border); text-transform:uppercase; letter-spacing:.4px; }
        .data-table td { padding:13px 16px; font-size:14px; border-bottom:1px solid #f3f4f6; vertical-align:middle; }
        .data-table tr:last-child td { border-bottom:none; }
        .data-table tr:hover td { background:#fafafa; }
        .badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500; }
        .badge-green { background:#dcfce7; color:#15803d; }
        .badge-gray  { background:#f3f4f6; color:#6b7280; }
        .btn-icon { background:none; border:none; cursor:pointer; width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; font-size:14px; color:var(--text-gray); transition:background var(--transition), color var(--transition); }
        .btn-icon:hover { background:var(--green-light); color:var(--green-dark); }
        .btn-icon.danger:hover { background:#fef2f2; color:#dc2626; }
        .email-link { color:var(--green-mid); text-decoration:none; font-size:13px; }
        .email-link:hover { text-decoration:underline; }

        
        .btn-primary { display:inline-flex; align-items:center; gap:8px; background:var(--green-dark); color:#fff; border:none; padding:10px 20px; border-radius:var(--radius-pill); font-size:14px; font-weight:500; cursor:pointer; transition:background var(--transition), box-shadow var(--transition); box-shadow:var(--shadow-sm); text-decoration:none; }
        .btn-primary:hover { background:var(--green-mid); box-shadow:var(--shadow-md); }
        .btn-primary:active { transform:scale(.97); }

       
        .cal-toolbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
        .cal-nav { display:flex; align-items:center; gap:10px; }
        .cal-nav-btn { background:var(--white); border:1px solid var(--border); width:34px; height:34px; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:14px; color:var(--text-gray); transition:all var(--transition); }
        .cal-nav-btn:hover { background:var(--green-light); color:var(--green-dark); border-color:var(--green-mid); }
        .cal-month { font-size:20px; font-weight:600; color:var(--text-dark); min-width:160px; text-align:center; }
        .cal-grid { background:var(--white); border-radius:var(--radius-card); border:1px solid var(--border); overflow:hidden; box-shadow:var(--shadow-sm); }
        .cal-grid table { width:100%; border-collapse:collapse; }
        .cal-grid th { background:var(--green-dark); color:#fff; text-align:center; padding:10px 0; font-size:12px; font-weight:500; letter-spacing:.5px; }
        .cal-grid td { border:1px solid #f0f2f5; height:90px; padding:8px; vertical-align:top; font-size:13px; color:var(--text-gray); width:14.28%; }
        .cal-grid td.today { background:var(--green-light); color:var(--green-dark); font-weight:700; }
        .cal-grid td.today .day-num { background:var(--green-dark); color:#fff; width:24px; height:24px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; }
        .day-num { display:inline-block; }

       
        .day-dots { display:flex; justify-content:center; gap:3px; margin-top:4px; }
        .day-dot { width:6px; height:6px; border-radius:50%; background:var(--green-mid); display:inline-block; }

        
        .upcoming-section { margin-top:24px; background:var(--white); border-radius:var(--radius-card); border:1px solid var(--border); padding:20px 24px; box-shadow:var(--shadow-sm); }
        .upcoming-title { font-size:1rem; font-weight:600; margin-bottom:16px; color:var(--text-dark); }
        .upcoming-empty { text-align:center; color:var(--text-gray); padding:20px 0; font-size:.9rem; }
        .upcoming-list { list-style:none; display:flex; flex-direction:column; gap:12px; }
        .upcoming-item { display:flex; align-items:center; gap:14px; padding:12px 14px; border-radius:10px; background:var(--bg); transition:background var(--transition); }
        .upcoming-item:hover { background:#e9ebee; }
        .upcoming-date { display:flex; flex-direction:column; align-items:center; min-width:42px; background:var(--green-light); color:var(--green-dark); border-radius:8px; padding:6px 8px; line-height:1.1; }
        .upcoming-date--hoy { background:var(--green-dark); color:#fff; }
        .upcoming-day { font-size:1.2rem; font-weight:700; }
        .upcoming-mon { font-size:.65rem; text-transform:uppercase; letter-spacing:.04em; }
        .upcoming-info { flex:1; min-width:0; }
        .upcoming-name { font-weight:600; font-size:.95rem; margin:0 0 2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .upcoming-desc { font-size:.8rem; color:var(--text-gray); margin:0 0 3px; }
        .upcoming-time { font-size:.78rem; color:var(--text-gray); margin:0; }
        .upcoming-time i { margin-right:4px; }
        .upcoming-del { background:none; border:none; cursor:pointer; color:#ccc; font-size:.85rem; padding:6px; border-radius:6px; transition:color var(--transition), background var(--transition); }
        .upcoming-del:hover { color:#dc2626; background:#fef2f2; }

        
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; justify-content:center; align-items:center; z-index:1000; backdrop-filter:blur(2px); }
        .modal-overlay.open { display:flex; }
        .modal-box { background:var(--white); border-radius:16px; width:min(480px,92vw); box-shadow:var(--shadow-md); overflow:hidden; animation:fadeUp .2s ease; }
        @keyframes fadeUp { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }
        .modal-head { display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid var(--border); }
        .modal-head h3 { font-size:17px; font-weight:600; }
        .modal-close { background:none; border:none; cursor:pointer; width:30px; height:30px; border-radius:8px; font-size:16px; color:var(--text-gray); display:flex; align-items:center; justify-content:center; transition:background var(--transition); }
        .modal-close:hover { background:#f3f4f6; color:var(--text-dark); }
        .modal-body { padding:24px; display:flex; flex-direction:column; gap:14px; }
        .form-row { display:flex; flex-direction:column; gap:5px; }
        .form-row label { font-size:13px; color:var(--text-gray); font-weight:500; }
        .form-row input, .form-row select, .form-row textarea { border:1.5px solid var(--border); border-radius:10px; padding:10px 14px; font-size:14px; outline:none; transition:border-color var(--transition); font-family:inherit; }
        .form-row input:focus, .form-row select:focus, .form-row textarea:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(46,125,82,.1); }
        .modal-foot { display:flex; gap:10px; justify-content:flex-end; padding:16px 24px; border-top:1px solid var(--border); background:#fafafa; }
        .btn-cancel { padding:9px 20px; border-radius:var(--radius-pill); border:1px solid var(--border); background:var(--white); font-size:14px; cursor:pointer; transition:background var(--transition); }
        .btn-cancel:hover { background:#f3f4f6; }
        .btn-accept { padding:9px 20px; border-radius:var(--radius-pill); border:none; background:var(--green-dark); color:#fff; font-size:14px; font-weight:500; cursor:pointer; transition:background var(--transition); display:inline-flex; align-items:center; gap:6px; }
        .btn-accept:hover { background:var(--green-mid); }

        @media (max-width:700px) {
            .sidebar { position:absolute; height:100%; }
            .sections-wrap { padding:16px; }
            .top-bar { padding:10px 16px; }
            .search-bar { width:180px; }
        }
        /* DIÁLOGOS (confirmar / avisar) */
        .dlg-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:none; justify-content:center; align-items:center; z-index:3000; backdrop-filter:blur(2px); }
        .dlg-overlay.open { display:flex; }
        .dlg-box { background:var(--white); border-radius:16px; width:min(400px,92vw); box-shadow:var(--shadow-md); text-align:center; padding:28px 28px 24px; animation:fadeUp .2s ease; }
        .dlg-icon { width:56px; height:56px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:14px; }
        .dlg-title { font-size:18px; font-weight:600; color:var(--text-dark); margin-bottom:8px; }
        .dlg-msg { font-size:14px; color:var(--text-gray); line-height:1.5; }
        .dlg-msg strong { color:var(--text-dark); }
        .dlg-foot { display:flex; gap:10px; justify-content:center; margin-top:22px; }
        .dlg-ok { padding:9px 20px; border-radius:var(--radius-pill); border:none; color:#fff; font-size:14px; font-weight:500; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:filter var(--transition); }
        .dlg-ok:hover { filter:brightness(.9); }
        .dlg-danger  .dlg-icon { background:#fef2f2; color:#dc2626; }               .dlg-danger  .dlg-ok { background:#dc2626; }
        .dlg-warning .dlg-icon { background:#edf3e2; color:#4d6b1f; }               .dlg-warning .dlg-ok { background:#4d6b1f; }
        .dlg-info    .dlg-icon { background:var(--green-light); color:var(--green-mid); }  .dlg-info    .dlg-ok { background:var(--green-mid); }
        .dlg-success .dlg-icon { background:var(--green-light); color:var(--green-dark); } .dlg-success .dlg-ok { background:var(--green-dark); }
    </style>
</head>
<body>

<nav class="sidebar" id="sidebar">
    <div class="logo-wrap">
        <div class="logo-icon"><i class="fa-solid fa-recycle"></i></div>
        <div class="logo-text">Recicladora Diaz</div>
        <div class="logo-sub">Panel de administración</div>
    </div>

    <ul class="nav-menu">
        <li>
    <a href="index.php?menu=dashboard"
       <?= ($pagina_activa ?? '') === 'dashboard' ? 'class="active"' : '' ?>>
        <i class="fa-solid fa-gauge-high"></i> Dashboard
    </a>
</li>
<?php require_once __DIR__ . '/permisos.php'; $__dueno = es_dueno(); ?>
<?php if ($__dueno): ?>
<li>
            <a href="index.php?menu=usuarios&opc=tabla"
               <?= $pagina_activa === 'usuarios' ? 'class="active"' : '' ?>>
                <i class="fa-solid fa-users"></i> Usuarios
            </a>
        </li>
<?php endif; ?>
        <li>
            <a href="index.php?menu=material&opc=tabla"
               <?= $pagina_activa === 'material' ? 'class="active"' : '' ?>>
                <i class="fa-solid fa-box-archive"></i> Material
            </a>
        </li>
        <li>
            <a href="index.php?menu=calendario"
               <?= $pagina_activa === 'calendario' ? 'class="active"' : '' ?>>
                <i class="fa-solid fa-calendar-days"></i> Calendario
            </a>
        </li>
        <li>
            <a href="index.php?menu=compras&opc=tabla"
               <?= $pagina_activa === 'compras' ? 'class="active"' : '' ?>>
                <i class="fa-solid fa-receipt"></i> Registro de compras
            </a>
        </li>
<?php if ($__dueno): ?>
        <li>
        <a href="index.php?menu=respaldos&opc=tabla"
               <?= $pagina_activa === 'respaldos' ? 'class="active"' : '' ?>>
                <i class="fa-solid fa-database"></i> Respaldos
            </a>
        </li>
<?php endif; ?>
<?php if ($__dueno): ?>
        <li>
    <a href="index.php?menu=ventas"
       <?= $pagina_activa === 'ventas' ? 'class="active"' : '' ?>>
        <i class="fa-solid fa-dollar-sign"></i> Ventas
    </a>
</li>
<li>
    <a href="index.php?menu=tickets&opc=tabla"
       <?= $pagina_activa === 'tickets' ? 'class="active"' : '' ?>>
        <i class="fa-solid fa-ticket"></i> Comprobantes
    </a>
</li>
<li>
    <a href="index.php?menu=metas&opc=tabla"
       <?= $pagina_activa === 'metas' ? 'class="active"' : '' ?>>
        <i class="fa-solid fa-leaf"></i> Metas ambientales
    </a>
</li>
<?php endif; ?>
<?php if ($__dueno): ?>
<li>
    <a href="index.php?menu=logs&opc=tabla"
       <?= $pagina_activa === 'logs' ? 'class="active"' : '' ?>>
        <i class="fa-solid fa-clipboard-list"></i> Logs
    </a>
</li>
<?php endif; ?>

    </ul>

    <div class="sidebar-footer">Recicladora Diaz &copy; <?= date('Y') ?></div>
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