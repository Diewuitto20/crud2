<?php
require_once __DIR__ . '/data.php';

$titulo_pagina = 'Metas Ambientales';
$pagina_activa = 'metas';

define('METAS_FILE',   __DIR__ . '/metas.json');

function metas_leer(): array {
    if (!file_exists(METAS_FILE)) return [];
    $data = json_decode(file_get_contents(METAS_FILE), true);
    return is_array($data) ? $data : [];
}
function metas_guardar(array $m): void {
    file_put_contents(METAS_FILE, json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
function tickets_leer2(): array {
    /* El avance de las metas se calcula con los kilos de Registro de compras */
    return array_map(fn($c) => ['material' => $c['clasificacion'], 'peso' => (float)$c['kilos'], 'fecha' => $c['fecha']], compras_leer());
}

const DURACIONES_META = [1 => '1 mes', 2 => '2 meses', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'];
function duracion_valida($d): int { $d = (int)$d; return isset(DURACIONES_META[$d]) ? $d : 1; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'crear') {
        $all   = metas_leer();
        $all[] = [
            'id'          => uniqid(),
            'nombre'      => trim($_POST['nombre']      ?? ''),
            'material'    => trim($_POST['material']    ?? ''),
            'meta_kg'     => floatval($_POST['meta_kg'] ?? 0),
            'mes'         => intval($_POST['mes']       ?? date('n')),
            'año'         => intval($_POST['año']       ?? date('Y')),
            'duracion'    => duracion_valida($_POST['duracion'] ?? 1),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'creado_en'   => date('Y-m-d H:i:s'),
        ];
        metas_guardar($all);
        header('Location: index.php?menu=metas&opc=tabla'); exit;
    }
    if ($action === 'editar') {
        $id  = $_POST['id'] ?? '';
        $all = metas_leer();
        foreach ($all as &$m) {
            if ($m['id'] !== $id) continue;
            $m['nombre']      = trim($_POST['nombre']      ?? $m['nombre']);
            $m['material']    = trim($_POST['material']    ?? $m['material']);
            $m['meta_kg']     = floatval($_POST['meta_kg'] ?? $m['meta_kg']);
            $m['mes']         = intval($_POST['mes']       ?? $m['mes']);
            $m['año']         = intval($_POST['año']       ?? $m['año']);
            $m['duracion']    = duracion_valida($_POST['duracion'] ?? ($m['duracion'] ?? 1));
            $m['descripcion'] = trim($_POST['descripcion'] ?? '');
            $m['editado_en']  = date('Y-m-d H:i:s');
            auditar('metas', 'editar', $m['nombre']);
            break;
        }
        unset($m);
        metas_guardar($all);
        header('Location: index.php?menu=metas&opc=tabla'); exit;
    }
    if ($action === 'eliminar') {
        $id  = $_POST['id'] ?? '';
        $all = array_values(array_filter(metas_leer(), fn($m) => $m['id'] !== $id));
        metas_guardar($all);
        header('Location: index.php?menu=metas&opc=tabla'); exit;
    }
}

$meses_es = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
             'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

$tickets_all = tickets_leer2();

/* Calcular progreso de cada meta */
$metas = [];
foreach (metas_leer() as $m) {
    $m['duracion'] = duracion_valida($m['duracion'] ?? 1);
    $ini = sprintf('%04d-%02d-01', $m['año'], $m['mes']);
    $fin = date('Y-m-t', strtotime("$ini +" . ($m['duracion'] - 1) . " month"));
    $actual = array_sum(array_column(
        array_filter($tickets_all, function ($t) use ($m, $ini, $fin) {
            $f = substr((string)$t['fecha'], 0, 10);
            return $t['material'] === $m['material'] && $f >= $ini && $f <= $fin;
        }),
        'peso'
    ));
    $pct = $m['meta_kg'] > 0 ? min(100, round(($actual / $m['meta_kg']) * 100, 1)) : 0;
    $mf  = (int)date('n', strtotime($fin));
    $periodo = $m['duracion'] === 1
        ? ($meses_es[$m['mes']] ?? '') . ' ' . $m['año']
        : mb_substr($meses_es[$m['mes']], 0, 3) . ' ' . $m['año'] . ' – ' . mb_substr($meses_es[$mf], 0, 3) . ' ' . date('Y', strtotime($fin));
    $metas[] = array_merge($m, ['actual' => $actual, 'pct' => $pct, 'mes_nombre' => $meses_es[$m['mes']] ?? '', 'periodo' => $periodo]);
}
usort($metas, fn($a,$b) => ($b['año'] <=> $a['año']) ?: ($b['mes'] <=> $a['mes']));

/* Impacto ambiental acumulado desde tickets */
$por_mat = [];
foreach ($tickets_all as $t) {
    $por_mat[$t['material']] = ($por_mat[$t['material']] ?? 0) + $t['peso'];
}
$kg_pet      = $por_mat['PET']     ?? 0;
$kg_carton   = $por_mat['Cartón']  ?? 0;
$kg_aluminio = $por_mat['Aluminio'] ?? 0;
$kg_papel    = $por_mat['Papel']   ?? 0;
$co2         = ($kg_pet * 1.5) + ($kg_carton * 0.9) + ($kg_aluminio * 9.0) + ($kg_papel * 1.1);
$arboles     = round($co2 / 21, 1);
$agua        = round(($kg_pet * 17) + ($kg_papel * 10));
$total_rec   = array_sum($por_mat);

include 'layout_header.php';
?>

<style>
.progress-bar-wrap{background:var(--fill-2);border-radius:var(--radius-pill);height:8px;overflow:hidden;margin-top:10px}
.progress-bar-fill{height:100%;border-radius:var(--radius-pill);background:var(--accent);transition:width .8s var(--ease)}
.progress-bar-fill.warn{background:#D97706}
.progress-bar-fill.dang{background:#DC2626}
.progress-bar-fill.succ{background:#059669}
.impact-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:32px}
.impact-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-card);padding:20px 22px;color:var(--text-dark);display:flex;flex-direction:column;gap:4px}
.impact-card .ic-icon{width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:var(--accent-soft);color:var(--accent);font-size:14px;margin-bottom:10px}
.impact-card .ic-value{font-family:var(--font-display);font-size:28px;font-weight:600;letter-spacing:-.025em;line-height:1.1;font-variant-numeric:tabular-nums}
.impact-card .ic-label{font-size:13px;color:var(--text-gray)}
.meta-card{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-card);padding:22px 24px;margin-bottom:16px}
.metas-sec{font-family:var(--font-display);font-size:17px;font-weight:600;letter-spacing:-.015em;color:var(--text-dark);margin:0 0 14px}
.metas-sec i{display:none}
.meta-card-head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px}
.meta-nums{display:flex;justify-content:space-between;margin-top:8px;font-size:12px;color:var(--text-gray)}
</style>

<div class="section-header">
    <div class="section-title"><i class="fa-solid fa-leaf" style="color:var(--green-mid);margin-right:8px;"></i>Metas ambientales</div>
    <button class="btn-primary" onclick="nuevaMeta()"><i class="fa-solid fa-plus"></i> Nueva meta</button>
</div>

<div class="metas-sec">
    <i class="fa-solid fa-earth-americas" style="margin-right:6px;"></i>Impacto ambiental acumulado
</div>
<div class="impact-grid">
    <div class="impact-card"><div class="ic-icon"><i class="fa-solid fa-leaf"></i></div><div class="ic-value"><?= number_format($co2,1) ?> kg</div><div class="ic-label">CO₂ evitado</div></div>
    <div class="impact-card"><div class="ic-icon"><i class="fa-solid fa-tree"></i></div><div class="ic-value"><?= $arboles ?></div><div class="ic-label">Árboles equivalentes</div></div>
    <div class="impact-card"><div class="ic-icon"><i class="fa-solid fa-droplet"></i></div><div class="ic-value"><?= number_format($agua) ?> L</div><div class="ic-label">Agua ahorrada</div></div>
    <div class="impact-card"><div class="ic-icon"><i class="fa-solid fa-recycle"></i></div><div class="ic-value"><?= number_format($total_rec,1) ?> kg</div><div class="ic-label">Material reciclado</div></div>
</div>

<div class="metas-sec">
    <i class="fa-solid fa-bullseye" style="margin-right:6px;"></i>Metas registradas
</div>

<?php if (empty($metas)): ?>
    <div class="table-card" style="padding:40px;text-align:center;color:var(--text-gray);">
        <i class="fa-solid fa-leaf" style="font-size:36px;color:#d1d5db;margin-bottom:12px;display:block;"></i>
        No hay metas registradas. Crea una para comenzar a medir tu impacto.
    </div>
<?php else: foreach ($metas as $m):
    $cls = $m['pct'] >= 100 ? 'succ' : ($m['pct'] >= 60 ? '' : ($m['pct'] >= 30 ? 'warn' : 'dang'));
?>
    <div class="meta-card">
        <div class="meta-card-head">
            <div>
                <div style="font-weight:600;font-size:15px;"><?= e($m['nombre']) ?></div>
                <div style="font-size:12px;color:var(--text-gray);margin-top:3px;">
                    <span class="badge badge-green"><?= e($m['material']) ?></span>
                    &nbsp;<?= e($m['periodo']) ?>
                    <?php if ($m['descripcion']): ?> · <?= e($m['descripcion']) ?><?php endif; ?>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="font-size:22px;font-weight:700;color:<?= $m['pct']>=100?'#059669':'var(--green-dark)' ?>;">
                    <?= $m['pct'] ?>%
                    <?php if ($m['pct'] >= 100): ?><i class="fa-solid fa-circle-check" style="font-size:16px;"></i><?php endif; ?>
                </span>
                <button type="button" class="btn-icon" title="Editar meta" onclick="editarMeta(<?= e(json_encode($m['id'])) ?>)"><i class="fa-solid fa-pen"></i></button>
                <form method="POST" action="index.php?menu=metas&opc=tabla" style="display:inline;" onsubmit="return confirmarEnvio(this, <?= e(json_encode(['titulo' => '¿Eliminar meta?', 'mensaje' => 'Se eliminará la meta <strong>' . e($m['nombre']) . '</strong>. Esta acción no se puede deshacer.'], JSON_UNESCAPED_UNICODE)) ?>)">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                    <button type="submit" class="btn-icon danger" title="Eliminar meta"><i class="fa-solid fa-trash"></i></button>
                </form>
            </div>
        </div>
        <div class="progress-bar-wrap"><div class="progress-bar-fill <?= $cls ?>" style="width:<?= $m['pct'] ?>%"></div></div>
        <div class="meta-nums">
            <span>Recibido: <strong><?= number_format($m['actual'],2) ?> kg</strong></span>
            <span>Meta: <strong><?= number_format($m['meta_kg'],2) ?> kg</strong></span>
            <span>Restante: <strong><?= number_format(max(0,$m['meta_kg']-$m['actual']),2) ?> kg</strong></span>
        </div>
    </div>
<?php endforeach; endif; ?>

<div class="modal-overlay" id="modal-nueva-meta">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-leaf" style="color:var(--green-mid);margin-right:8px;"></i><span id="metaTituloModal">Nueva meta ambiental</span></h3>
            <button class="modal-close" onclick="closeModal('modal-nueva-meta')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="index.php?menu=metas&opc=tabla">
            <input type="hidden" name="action" id="metaAction" value="crear">
            <input type="hidden" name="id"     id="metaId"     value="">
            <div class="modal-body">
                <div class="form-row"><label>Nombre de la meta *</label><input type="text" name="nombre" id="metaNombre" required placeholder="Ej. Recolección mensual PET"></div>
                <div class="form-row">
                    <label>Material *</label>
                    <select name="material" id="metaMaterial" required>
                        <option value="">— Seleccionar —</option>
                        <option>PET</option><option>Cartón</option><option>Aluminio</option>
                        <option>Vidrio</option><option>Papel</option><option>Cobre</option><option>Hierro</option><option>Otro</option>
                    </select>
                </div>
                <div class="form-row"><label>Meta en kg *</label><input type="number" name="meta_kg" id="metaKg" step="0.1" min="1" required placeholder="Ej. 500"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-row">
                        <label>Mes de inicio *</label>
                        <select name="mes" id="metaMes" required onchange="actualizarPeriodo()">
                            <?php for ($i=1;$i<=12;$i++) echo "<option value='$i'" . (date('n')==$i?' selected':'') . ">{$meses_es[$i]}</option>"; ?>
                        </select>
                    </div>
                    <div class="form-row"><label>Año *</label><input type="number" name="año" id="metaAnio" oninput="actualizarPeriodo()" value="<?= date('Y') ?>" min="2020" max="2099" required></div>
                </div>
                <div class="form-row">
                    <label>Duración *</label>
                    <select name="duracion" id="metaDuracion" required onchange="actualizarPeriodo()">
                        <?php foreach (DURACIONES_META as $n => $txt): ?><option value="<?= $n ?>"><?= $txt ?></option><?php endforeach; ?>
                    </select>
                </div>
                <p id="metaPeriodo" style="font-size:12.5px;color:var(--green-dark);background:var(--green-light);border-radius:8px;padding:8px 12px;margin-top:-4px"></p>
                <div class="form-row"><label>Descripción (opcional)</label><textarea name="descripcion" id="metaDesc" rows="2" placeholder="Detalle de la meta…"></textarea></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn-cancel" onclick="closeModal('modal-nueva-meta')">Cancelar</button>
                <button type="submit" class="btn-accept"><i class="fa-solid fa-check"></i> <span id="metaBtnGuardar">Crear meta</span></button>
            </div>
        </form>
    </div>
</div>

<script>
const METAS = <?= json_encode(array_column($metas, null, 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;

function prepararMeta(m, editar) {
    document.getElementById('metaTituloModal').textContent = editar ? 'Editar meta ambiental' : 'Nueva meta ambiental';
    document.getElementById('metaBtnGuardar').textContent  = editar ? 'Guardar cambios' : 'Crear meta';
    document.getElementById('metaAction').value   = editar ? 'editar' : 'crear';
    document.getElementById('metaId').value       = editar ? m.id : '';
    document.getElementById('metaNombre').value   = m.nombre ?? '';
    document.getElementById('metaMaterial').value = m.material ?? '';
    document.getElementById('metaKg').value       = m.meta_kg ?? '';
    document.getElementById('metaMes').value      = m.mes ?? <?= (int)date('n') ?>;
    document.getElementById('metaAnio').value     = m['año'] ?? <?= (int)date('Y') ?>;
    document.getElementById('metaDuracion').value = m.duracion ?? 1;
    document.getElementById('metaDesc').value     = m.descripcion ?? '';
    actualizarPeriodo();
    openModal('modal-nueva-meta');
}

const MESES_META = ['','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
function actualizarPeriodo() {
    const mes  = parseInt(document.getElementById('metaMes').value);
    const anio = parseInt(document.getElementById('metaAnio').value);
    const dur  = parseInt(document.getElementById('metaDuracion').value) || 1;
    const nota = document.getElementById('metaPeriodo');
    if (!mes || !anio || anio < 2020) { nota.style.display = 'none'; return; }
    const fin  = new Date(anio, mes - 1 + dur, 0);
    const mf = fin.getMonth() + 1, af = fin.getFullYear();
    const rango = dur === 1
        ? '1 al ' + fin.getDate() + ' de ' + MESES_META[mes] + ' de ' + anio
        : '1 de ' + MESES_META[mes] + (af !== anio ? ' de ' + anio : '') + ' al ' + fin.getDate() + ' de ' + MESES_META[mf] + ' de ' + af;
    nota.style.display = '';
    nota.innerHTML = '<i class="fa-regular fa-calendar" style="margin-right:6px"></i>La meta abarca del <strong>' + rango + '</strong>. Se cuentan los kilos comprados de este material en ese periodo.';
}

function nuevaMeta()     { prepararMeta({}, false); }
function editarMeta(id)  { if (METAS[id]) prepararMeta(METAS[id], true); }
</script>

<?php include 'layout_footer.php'; ?>