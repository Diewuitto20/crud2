<?php

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/permisos.php';

while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q     = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
$dueno = es_dueno();
$res   = [];

$agregar = function (string $grupo, string $icono, string $titulo, string $detalle, string $url) use (&$res) {
    $res[] = compact('grupo', 'icono', 'titulo', 'detalle', 'url');
};
$norm = fn(string $s) => strtr(mb_strtolower($s), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);

/* Módulos */
$modulos = [
    ['Dashboard',            'fa-gauge-high',      'index.php?menu=dashboard',           false, 'inicio resumen graficas indicadores'],
    ['Materiales',           'fa-box-archive',     'index.php?menu=material&opc=tabla',  false, 'materiales catalogo precios inventario stock'],
    ['Calendario',           'fa-calendar-days',   'index.php?menu=calendario',          false, 'agenda eventos citas'],
    ['Compras',              'fa-receipt',         'index.php?menu=compras&opc=tabla',   false, 'registro comprar entradas mostrador kilos'],
    ['Usuarios',             'fa-users',           'index.php?menu=usuarios&opc=tabla',  true,  'empleados cuentas roles'],
    ['Ventas',               'fa-dollar-sign',     'index.php?menu=ventas',              true,  'vender salidas recicladoras'],
    ['Comprobantes',         'fa-ticket',          'index.php?menu=tickets&opc=tabla',   true,  'facturas tickets recibos rfc'],
    ['Metas ambientales',    'fa-leaf',            'index.php?menu=metas&opc=tabla',     true,  'objetivos impacto co2'],
    ['Respaldos',            'fa-database',        'index.php?menu=respaldos&opc=tabla', true,  'backup copia seguridad restaurar'],
    ['Logs',                 'fa-clipboard-list',  'index.php?menu=logs&opc=tabla',      true,  'bitacora auditoria actividad historial'],
];
$nq = $norm($q);
foreach ($modulos as [$nombre, $ico, $url, $soloDueno, $claves]) {
    if ($soloDueno && !$dueno) continue;
    if ($nq === '' || mb_strpos($norm($nombre . ' ' . $claves), $nq) !== false) $agregar('Ir a', $ico, $nombre, 'Módulo', $url);
}

if (mb_strlen($q) >= 2) {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $pdo  = get_pdo();
    $url  = fn(string $menu, string $t) => 'index.php?menu=' . $menu . '&q=' . rawurlencode($t);

    try {
        $st = $pdo->prepare("SELECT nombre, categoria, precio_kg FROM materiales WHERE nombre LIKE ? OR categoria LIKE ? ORDER BY nombre LIMIT 5");
        $st->execute([$like, $like]);
        foreach ($st as $r)
            $agregar('Materiales', 'fa-box-archive', $r['nombre'], $r['categoria'] . ' · $' . number_format((float)$r['precio_kg'], 2) . '/kg', $url('material&opc=tabla', $r['nombre']));
    } catch (PDOException $e) {}

    try {
        $st = $pdo->prepare("SELECT id_gestion_venta id, fecha, clasificacion, kilos, dinero_recibido FROM gestion_compras
                             WHERE clasificacion LIKE ? OR CAST(id_gestion_venta AS CHAR) = ? ORDER BY fecha DESC LIMIT 5");
        $st->execute([$like, ltrim($q, 'Cc-')]);
        foreach ($st as $r)
            $agregar('Compras', 'fa-receipt', 'C-' . $r['id'] . ' · ' . $r['clasificacion'],
                date('d/m/Y', strtotime($r['fecha'])) . ' · ' . number_format((float)$r['kilos'], 2) . ' kg · $' . number_format((float)$r['dinero_recibido'], 2),
                $url('compras&opc=tabla', $r['clasificacion']));
    } catch (PDOException $e) {}

    try {
        $st = $pdo->prepare("SELECT descripcion, fecha, hora FROM agenda WHERE descripcion LIKE ? ORDER BY fecha DESC LIMIT 5");
        $st->execute([$like]);
        foreach ($st as $r)
            $agregar('Calendario', 'fa-calendar-days', $r['descripcion'], date('d/m/Y', strtotime($r['fecha'])) . ($r['hora'] ? ' · ' . substr($r['hora'], 0, 5) : ''), $url('calendario', $r['descripcion']));
    } catch (PDOException $e) {}

    if ($dueno) {
        try {
            $st = $pdo->prepare("SELECT DISTINCT v.id_ventas, v.fecha, v.total, v.estado FROM ventas v
                                 LEFT JOIN Detalle_ventas d ON d.id_ventas = v.id_ventas
                                 WHERE v.id_ventas LIKE ? OR d.material LIKE ? ORDER BY v.fecha DESC LIMIT 5");
            $st->execute([$like, $like]);
            foreach ($st as $r)
                $agregar('Ventas', 'fa-dollar-sign', $r['id_ventas'], date('d/m/Y', strtotime($r['fecha'])) . ' · $' . number_format((float)$r['total'], 2) . ' · ' . $r['estado'], $url('ventas', $r['id_ventas']));
        } catch (PDOException $e) {}

        try {
            $st = $pdo->prepare("SELECT nombre, apellido_paterno, correo, rol FROM usuarios
                                 WHERE CONCAT_WS(' ', nombre, apellido_paterno, apellido_materno) LIKE ? OR correo LIKE ? ORDER BY nombre LIMIT 5");
            $st->execute([$like, $like]);
            foreach ($st as $r)
                $agregar('Usuarios', 'fa-user', trim($r['nombre'] . ' ' . $r['apellido_paterno']), $r['correo'] . ' · ' . ($r['rol'] === 'dueno' ? 'Dueño' : 'Empleado'), $url('usuarios&opc=tabla', $r['nombre']));
        } catch (PDOException $e) {}
    }
}

echo json_encode(['ok' => true, 'resultados' => $res], JSON_UNESCAPED_UNICODE);
exit;
