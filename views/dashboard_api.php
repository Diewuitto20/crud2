<?php

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/permisos.php';

while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function fecha_ok(?string $f): ?string {
    $d = DateTime::createFromFormat('!Y-m-d', (string)$f);
    return ($d && $d->format('Y-m-d') === $f) ? $f : null;
}
function rango_sql(string $col): string { return "$col >= ? AND $col < DATE_ADD(?, INTERVAL 1 DAY)"; }

$hoy   = new DateTimeImmutable('today');
$desde = fecha_ok($_GET['desde'] ?? null) ?? $hoy->modify('first day of this month')->format('Y-m-d');
$hasta = fecha_ok($_GET['hasta'] ?? null) ?? $hoy->format('Y-m-d');
if ($desde > $hasta) [$desde, $hasta] = [$hasta, $desde];
$d1 = new DateTimeImmutable($desde);
$d2 = new DateTimeImmutable($hasta);
if ($d1->diff($d2)->days > 1830) { $d1 = $d2->modify('-1830 days'); $desde = $d1->format('Y-m-d'); }
$dias     = $d1->diff($d2)->days + 1;
$antHasta = $d1->modify('-1 day')->format('Y-m-d');
$antDesde = $d1->modify("-{$dias} days")->format('Y-m-d');
$gran     = $dias <= 31 ? 'dia' : ($dias <= 186 ? 'semana' : 'mes');

$material = trim((string)($_GET['material'] ?? ''));
$dueno    = es_dueno();

try {
    $pdo = get_pdo();
    $catalogo = materiales_leer();
    $catNombre = [];
    foreach ($catalogo as $m) $catNombre[$m['nombre']] = $m;

    /* ── Totales ── */
    $totCompras = function (string $d, string $h) use ($pdo, $material): array {
        $sql = "SELECT COALESCE(SUM(kilos),0) kg, COALESCE(SUM(dinero_recibido),0) monto, COUNT(*) n
                FROM gestion_compras WHERE " . rango_sql('fecha');
        $p = [$d, $h];
        if ($material !== '') { $sql .= " AND clasificacion = ?"; $p[] = $material; }
        $st = $pdo->prepare($sql); $st->execute($p); $r = $st->fetch();
        return ['kg' => (float)$r['kg'], 'monto' => (float)$r['monto'], 'n' => (int)$r['n']];
    };
    $totVentas = function (string $d, string $h) use ($pdo, $material): array {
        try {
            if ($material === '') {
                $st = $pdo->prepare("SELECT COALESCE(SUM(total),0) monto, COUNT(*) n FROM ventas WHERE estado = 'Activa' AND " . rango_sql('fecha'));
                $st->execute([$d, $h]); $r = $st->fetch();
                $st = $pdo->prepare("SELECT COALESCE(SUM(d.cantidad),0) FROM Detalle_ventas d JOIN ventas v ON v.id_ventas = d.id_ventas
                                     WHERE v.estado = 'Activa' AND " . rango_sql('v.fecha'));
                $st->execute([$d, $h]);
                return ['kg' => (float)$st->fetchColumn(), 'monto' => (float)$r['monto'], 'n' => (int)$r['n']];
            }
            $st = $pdo->prepare("SELECT COALESCE(SUM(d.cantidad),0) kg, COALESCE(SUM(d.cantidad * d.precio),0) monto, COUNT(DISTINCT v.id_ventas) n
                                 FROM Detalle_ventas d JOIN ventas v ON v.id_ventas = d.id_ventas
                                 WHERE v.estado = 'Activa' AND d.material = ? AND " . rango_sql('v.fecha'));
            $st->execute([$material, $d, $h]); $r = $st->fetch();
            return ['kg' => (float)$r['kg'], 'monto' => (float)$r['monto'], 'n' => (int)$r['n']];
        } catch (PDOException $e) { return ['kg' => 0, 'monto' => 0, 'n' => 0]; }
    };

    $kpi = ['compras' => ['act' => $totCompras($desde, $hasta), 'ant' => $totCompras($antDesde, $antHasta)]];
    if ($dueno) $kpi['ventas'] = ['act' => $totVentas($desde, $hasta), 'ant' => $totVentas($antDesde, $antHasta)];

    /* ── Serie de tiempo ── */
    $claves = []; $etiquetas = [];
    $mesesC = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    for ($t = $d1; $t <= $d2; $t = $t->modify('+1 day')) {
        if ($gran === 'dia')        { $k = $t->format('Y-m-d'); $lbl = $t->format('j') . ' ' . $mesesC[$t->format('n') - 1]; }
        elseif ($gran === 'semana') { $l = $t->modify('monday this week'); $k = $l->format('Y-m-d'); $lbl = 'Sem ' . $l->format('j') . ' ' . $mesesC[$l->format('n') - 1]; }
        else                        { $k = $t->format('Y-m'); $lbl = $mesesC[$t->format('n') - 1] . ' ' . $t->format('Y'); }
        if (!isset($claves[$k])) { $claves[$k] = count($claves); $etiquetas[] = $lbl; }
    }
    $clave = function (string $f) use ($gran): string {
        $t = new DateTimeImmutable($f);
        return $gran === 'dia' ? $t->format('Y-m-d') : ($gran === 'semana' ? $t->modify('monday this week')->format('Y-m-d') : $t->format('Y-m'));
    };
    $vacio = array_fill(0, count($claves), 0.0);
    $serie = ['labels' => $etiquetas, 'compras_kg' => $vacio, 'compras_monto' => $vacio, 'ventas_kg' => $vacio, 'ventas_monto' => $vacio];

    $sql = "SELECT DATE(fecha) f, SUM(kilos) kg, SUM(dinero_recibido) monto FROM gestion_compras WHERE " . rango_sql('fecha');
    $p = [$desde, $hasta];
    if ($material !== '') { $sql .= " AND clasificacion = ?"; $p[] = $material; }
    $st = $pdo->prepare($sql . " GROUP BY DATE(fecha)"); $st->execute($p);
    foreach ($st as $r) {
        $i = $claves[$clave($r['f'])] ?? null; if ($i === null) continue;
        $serie['compras_kg'][$i] += (float)$r['kg']; $serie['compras_monto'][$i] += (float)$r['monto'];
    }

    if ($dueno) {
        try {
            $sql = "SELECT DATE(v.fecha) f, SUM(d.cantidad) kg, SUM(d.cantidad * d.precio) monto
                    FROM Detalle_ventas d JOIN ventas v ON v.id_ventas = d.id_ventas
                    WHERE v.estado = 'Activa' AND " . rango_sql('v.fecha');
            $p = [$desde, $hasta];
            if ($material !== '') { $sql .= " AND d.material = ?"; $p[] = $material; }
            $st = $pdo->prepare($sql . " GROUP BY DATE(v.fecha)"); $st->execute($p);
            foreach ($st as $r) {
                $i = $claves[$clave($r['f'])] ?? null; if ($i === null) continue;
                $serie['ventas_kg'][$i] += (float)$r['kg'];
                if ($material !== '') $serie['ventas_monto'][$i] += (float)$r['monto'];
            }
            if ($material === '') {
                $st = $pdo->prepare("SELECT DATE(fecha) f, SUM(total) monto FROM ventas WHERE estado = 'Activa' AND " . rango_sql('fecha') . " GROUP BY DATE(fecha)");
                $st->execute([$desde, $hasta]);
                foreach ($st as $r) {
                    $i = $claves[$clave($r['f'])] ?? null; if ($i === null) continue;
                    $serie['ventas_monto'][$i] += (float)$r['monto'];
                }
            }
        } catch (PDOException $e) { /* sin detalle por material */ }
    }

    /* ── Por material (periodo completo, sin filtro de material) ── */
    $porMat = [];
    $base = fn(string $n) => ['nombre' => $n, 'categoria' => $catNombre[$n]['categoria'] ?? 'Sin categoría', 'c_kg' => 0.0, 'c_monto' => 0.0, 'v_kg' => 0.0, 'v_monto' => 0.0];
    $st = $pdo->prepare("SELECT clasificacion n, SUM(kilos) kg, SUM(dinero_recibido) monto FROM gestion_compras WHERE " . rango_sql('fecha') . " GROUP BY clasificacion");
    $st->execute([$desde, $hasta]);
    foreach ($st as $r) {
        $n = (string)$r['n']; $porMat[$n] ??= $base($n);
        $porMat[$n]['c_kg'] += (float)$r['kg']; $porMat[$n]['c_monto'] += (float)$r['monto'];
    }
    if ($dueno) {
        try {
            $st = $pdo->prepare("SELECT d.material n, SUM(d.cantidad) kg, SUM(d.cantidad * d.precio) monto
                                 FROM Detalle_ventas d JOIN ventas v ON v.id_ventas = d.id_ventas
                                 WHERE v.estado = 'Activa' AND d.material IS NOT NULL AND " . rango_sql('v.fecha') . " GROUP BY d.material");
            $st->execute([$desde, $hasta]);
            foreach ($st as $r) {
                $n = (string)$r['n']; $porMat[$n] ??= $base($n);
                $porMat[$n]['v_kg'] += (float)$r['kg']; $porMat[$n]['v_monto'] += (float)$r['monto'];
            }
        } catch (PDOException $e) {}
    }
    $porMat = array_values($porMat);
    usort($porMat, fn($a, $b) => ($b['c_kg'] + $b['v_kg']) <=> ($a['c_kg'] + $a['v_kg']));

    $categorias = [];
    foreach ($porMat as $m) if ($m['c_kg'] > 0) $categorias[$m['categoria']] = ($categorias[$m['categoria']] ?? 0) + $m['c_kg'];
    arsort($categorias);

    /* ── Compras por día de la semana ── */
    $sql = "SELECT DAYOFWEEK(fecha) d, COUNT(*) n, SUM(kilos) kg FROM gestion_compras WHERE " . rango_sql('fecha');
    $p = [$desde, $hasta];
    if ($material !== '') { $sql .= " AND clasificacion = ?"; $p[] = $material; }
    $st = $pdo->prepare($sql . " GROUP BY DAYOFWEEK(fecha)"); $st->execute($p);
    $semana = ['labels' => ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'], 'n' => array_fill(0, 7, 0), 'kg' => array_fill(0, 7, 0.0)];
    foreach ($st as $r) { $i = ((int)$r['d'] + 5) % 7; $semana['n'][$i] = (int)$r['n']; $semana['kg'][$i] = (float)$r['kg']; }

    /* ── Inventario actual ── */
    $exis = existencias_leer();
    $inv = ['kg' => 0.0, 'valor' => 0.0, 'items' => [], 'alertas' => []];
    foreach ($catalogo as $m) {
        $ex = (float)($exis[$m['id_material']]['existencia'] ?? 0);
        $it = [
            'nombre' => $m['nombre'], 'existencia' => $ex,
            'stock_min' => (float)$m['stock_min'], 'stock_max' => (float)$m['stock_max'],
            'precio_kg' => (float)$m['precio_kg'], 'valor' => max(0, $ex) * (float)$m['precio_kg'],
        ];
        $inv['kg'] += max(0, $ex); $inv['valor'] += $it['valor'];
        $inv['items'][] = $it;
        if ($ex < $it['stock_min']) $inv['alertas'][] = $it;
    }
    usort($inv['items'], fn($a, $b) => $b['existencia'] <=> $a['existencia']);

    /* ── Movimientos del periodo ── */
    $mov = [];
    $sql = "SELECT id_gestion_venta id, fecha, clasificacion material, kilos kg, dinero_recibido monto FROM gestion_compras WHERE " . rango_sql('fecha');
    $p = [$desde, $hasta];
    if ($material !== '') { $sql .= " AND clasificacion = ?"; $p[] = $material; }
    $st = $pdo->prepare($sql . " ORDER BY fecha DESC LIMIT 1000"); $st->execute($p);
    foreach ($st as $r) $mov[] = ['tipo' => 'Compra', 'ref' => 'C-' . $r['id'], 'fecha' => $r['fecha'], 'material' => $r['material'], 'kg' => (float)$r['kg'], 'monto' => (float)$r['monto']];
    if ($dueno) {
        try {
            $sql = "SELECT v.id_ventas id, v.fecha, d.material, d.cantidad kg, d.cantidad * d.precio monto
                    FROM Detalle_ventas d JOIN ventas v ON v.id_ventas = d.id_ventas
                    WHERE v.estado = 'Activa' AND " . rango_sql('v.fecha');
            $p = [$desde, $hasta];
            if ($material !== '') { $sql .= " AND d.material = ?"; $p[] = $material; }
            $st = $pdo->prepare($sql . " ORDER BY v.fecha DESC LIMIT 1000"); $st->execute($p);
            foreach ($st as $r) $mov[] = ['tipo' => 'Venta', 'ref' => $r['id'], 'fecha' => $r['fecha'], 'material' => $r['material'] ?? '—', 'kg' => (float)$r['kg'], 'monto' => (float)$r['monto']];
        } catch (PDOException $e) {}
    }
    usort($mov, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));

    echo json_encode([
        'ok'          => true,
        'dueno'       => $dueno,
        'rango'       => ['desde' => $desde, 'hasta' => $hasta, 'dias' => $dias, 'gran' => $gran, 'ant_desde' => $antDesde, 'ant_hasta' => $antHasta],
        'material'    => $material,
        'kpi'         => $kpi,
        'serie'       => $serie,
        'materiales'  => $porMat,
        'categorias'  => ['labels' => array_keys($categorias), 'kg' => array_values($categorias)],
        'semana'      => $semana,
        'inventario'  => $inv,
        'movimientos' => $mov,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('dashboard_api: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudieron cargar los datos del dashboard.']);
}
exit;
