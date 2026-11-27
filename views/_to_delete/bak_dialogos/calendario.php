<?php
require_once __DIR__ . '/data.php';

$nombres_meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                  'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$meses_cortos  = ['','ENE','FEB','MAR','ABR','MAY','JUN','JUL','AGO','SEP','OCT','NOV','DIC'];

function fecha_valida(string $f): bool {
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}

/* ── crear / editar / eliminar ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $mes_r  = (int)($_POST['mes']  ?? date('n'));
    $anio_r = (int)($_POST['anio'] ?? date('Y'));

    if ($action === 'crear' || $action === 'editar') {
        $tipo   = $_POST['tipo'] ?? '';
        $titulo = mb_substr(trim($_POST['titulo'] ?? ''), 0, 120);
        $desc   = trim($_POST['descripcion'] ?? '');
        $fecha  = $_POST['fecha'] ?? '';
        $hora   = preg_match('/^\d{2}:\d{2}$/', $_POST['hora'] ?? '') ? $_POST['hora'] : '00:00';

        if (isset(TIPOS_EVENTO[$tipo]) && $titulo !== '' && fecha_valida($fecha)) {
            $etiqueta = tipo_evento($tipo)['nombre'] . ": $titulo ($fecha)";
            if ($action === 'crear') {
                evento_crear($tipo, $titulo, $desc, $fecha, $hora);
                auditar('calendario', 'crear', $etiqueta);
            } else {
                $id = (int)($_POST['id'] ?? 0);
                if (evento_obtener($id)) {
                    evento_actualizar($id, $tipo, $titulo, $desc, $fecha, $hora);
                    auditar('calendario', 'editar', $etiqueta);
                }
            }
            $mes_r  = (int)substr($fecha, 5, 2);
            $anio_r = (int)substr($fecha, 0, 4);
        }
    } elseif ($action === 'eliminar') {
        $ev = evento_obtener((int)($_POST['id'] ?? 0));
        if ($ev) {
            evento_eliminar($ev['id']);
            auditar('calendario', 'eliminar', tipo_evento($ev['tipo'])['nombre'] . ": {$ev['titulo']} ({$ev['fecha']})");
        }
    }
    header("Location: index.php?menu=calendario&mes=$mes_r&anio=$anio_r");
    exit;
}

/* ── Mes mostrado ── */
$mes_actual  = (int)($_GET['mes']  ?? date('n'));
$anio_actual = (int)($_GET['anio'] ?? date('Y'));
if ($mes_actual < 1 || $mes_actual > 12)        $mes_actual  = (int)date('n');
if ($anio_actual < 2000 || $anio_actual > 2100) $anio_actual = (int)date('Y');

$primer_dia = (int)date('w', mktime(0,0,0,$mes_actual,1,$anio_actual));
$dias_mes   = (int)date('t', mktime(0,0,0,$mes_actual,1,$anio_actual));
$hoy_str    = date('Y-m-d');

$mes_ant  = $mes_actual === 1  ? 12 : $mes_actual - 1;
$anio_ant = $mes_actual === 1  ? $anio_actual - 1 : $anio_actual;
$mes_sig  = $mes_actual === 12 ? 1  : $mes_actual + 1;
$anio_sig = $mes_actual === 12 ? $anio_actual + 1 : $anio_actual;
$es_mes_hoy = $mes_actual === (int)date('n') && $anio_actual === (int)date('Y');

/* ── Eventos ── */
$todos_eventos = eventos_leer();
$prefijo_mes   = sprintf('%04d-%02d', $anio_actual, $mes_actual);

$eventos_por_dia = [];
$eventos_js      = [];
foreach ($todos_eventos as $ev) {
    $eventos_js[$ev['id']] = $ev;
    if (str_starts_with($ev['fecha'], $prefijo_mes)) {
        $eventos_por_dia[(int)substr($ev['fecha'], 8, 2)][] = $ev;
    }
}

$proximos = array_slice(array_values(array_filter($todos_eventos, fn($e) => $e['fecha'] >= $hoy_str)), 0, 5);

$pagina_activa = 'calendario';
$titulo_pagina = 'Calendario';
require_once __DIR__ . '/layout_header.php';
?>

<style>
    .cal-grid td.cal-dia { cursor:pointer; transition:background var(--transition); }
    .cal-grid td.cal-dia:hover { background:#f7faf8; }
    .cal-grid td.today:hover { background:var(--green-light); }
    .cal-chips { display:flex; flex-direction:column; gap:3px; margin-top:4px; }
    .cal-chip { display:flex; align-items:center; gap:4px; font-size:11px; font-weight:500; color:#fff; padding:2px 6px; border-radius:6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; cursor:pointer; }
    .cal-chip:hover { filter:brightness(1.1); }
    .cal-chip i { font-size:10px; }
    .cal-mas { font-size:11px; color:var(--text-gray); padding-left:4px; }
    a.cal-nav-btn { text-decoration:none; }
    .cal-hoy-btn { background:var(--white); border:1px solid var(--border); border-radius:8px; padding:7px 14px; font-size:13px; color:var(--text-gray); text-decoration:none; transition:all var(--transition); }
    .cal-hoy-btn:hover { background:var(--green-light); color:var(--green-dark); border-color:var(--green-mid); }
    .tipo-badge { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:500; padding:2px 8px; border-radius:20px; margin-bottom:4px; }
    .upcoming-acciones { display:flex; gap:2px; }
    .upcoming-edit { background:none; border:none; cursor:pointer; color:#aaa; font-size:.85rem; padding:6px; border-radius:6px; transition:color var(--transition), background var(--transition); }
    .upcoming-edit:hover { color:var(--green-dark); background:var(--green-light); }
    .form-row input:disabled { background:#f3f4f6; cursor:not-allowed; }
    .form-2col { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .btn-del-modal { margin-right:auto; padding:9px 16px; border-radius:var(--radius-pill); border:1px solid #fecaca; background:#fff; color:#dc2626; font-size:14px; cursor:pointer; display:none; align-items:center; gap:6px; }
    .btn-del-modal:hover { background:#fef2f2; }
    .confirm-box { width:min(400px,92vw); text-align:center; }
    .confirm-body { padding:28px 28px 8px; }
    .confirm-icon { width:56px; height:56px; border-radius:50%; background:#fef2f2; color:#dc2626; display:inline-flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:14px; }
    .confirm-body h3 { font-size:18px; font-weight:600; margin-bottom:8px; }
    .confirm-body p { font-size:14px; color:var(--text-gray); line-height:1.5; }
    .confirm-body strong { color:var(--text-dark); }
    .confirm-foot { justify-content:center; border-top:none; background:none; padding:20px 24px 24px; }
    .btn-danger { padding:9px 20px; border-radius:var(--radius-pill); border:none; background:#dc2626; color:#fff; font-size:14px; font-weight:500; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:background var(--transition); }
    .btn-danger:hover { background:#b91c1c; }
</style>

<div class="section-header">
    <h2 class="section-title">Calendario</h2>
    <button class="btn-primary" onclick="nuevoEvento()">
        <i class="fa-solid fa-plus"></i> Agregar evento
    </button>
</div>

<div class="cal-toolbar">
    <div class="cal-nav">
        <a class="cal-nav-btn" href="index.php?menu=calendario&mes=<?= $mes_ant ?>&anio=<?= $anio_ant ?>" title="Mes anterior">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <div class="cal-month">
            <?= e($nombres_meses[$mes_actual]) ?> <span style="color:var(--green-mid)"><?= $anio_actual ?></span>
        </div>
        <a class="cal-nav-btn" href="index.php?menu=calendario&mes=<?= $mes_sig ?>&anio=<?= $anio_sig ?>" title="Mes siguiente">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
    </div>
    <?php if (!$es_mes_hoy): ?>
        <a class="cal-hoy-btn" href="index.php?menu=calendario">Hoy</a>
    <?php endif; ?>
</div>

<div class="cal-grid">
    <table>
        <thead>
            <tr>
                <?php foreach (['DOM','LUN','MAR','MIÉ','JUE','VIE','SÁB'] as $d): ?>
                <th><?= $d ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $dia   = 1;
            $filas = ceil(($primer_dia + $dias_mes) / 7);
            for ($f = 0; $f < $filas; $f++):
            ?>
            <tr>
                <?php for ($c = 0; $c < 7; $c++):
                    $celda  = $f * 7 + $c;
                    $es_dia = ($celda >= $primer_dia && $dia <= $dias_mes);
                    $fecha_celda = $es_dia ? sprintf('%s-%02d', $prefijo_mes, $dia) : '';
                    $es_hoy = $fecha_celda === $hoy_str;
                    $clases = trim(($es_dia ? 'cal-dia ' : '') . ($es_hoy ? 'today' : ''));
                ?>
                <td class="<?= $clases ?>" <?= $es_dia ? "onclick=\"nuevoEvento('$fecha_celda')\"" : '' ?>>
                    <?php if ($es_dia): ?>
                        <span class="day-num"><?= $dia ?></span>
                        <?php if (!empty($eventos_por_dia[$dia])): ?>
                            <div class="cal-chips">
                                <?php foreach (array_slice($eventos_por_dia[$dia], 0, 2) as $ev):
                                    $t = tipo_evento($ev['tipo']); ?>
                                    <span class="cal-chip" style="background:<?= $t['color'] ?>"
                                          title="<?= e($t['nombre'] . ' · ' . $ev['titulo']) ?>"
                                          onclick="event.stopPropagation(); editarEvento(<?= $ev['id'] ?>)">
                                        <i class="fa-solid <?= $t['icono'] ?>"></i><?= e($ev['titulo']) ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if (count($eventos_por_dia[$dia]) > 2): ?>
                                    <span class="cal-mas">+<?= count($eventos_por_dia[$dia]) - 2 ?> más</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php $dia++; endif; ?>
                </td>
                <?php endfor; ?>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>
</div>

<!-- ── PRÓXIMOS EVENTOS ── -->
<div class="upcoming-section">
    <h3 class="upcoming-title">Próximos Eventos</h3>

    <?php if (empty($proximos)): ?>
        <p class="upcoming-empty">No hay eventos programados</p>
    <?php else: ?>
        <ul class="upcoming-list">
            <?php foreach ($proximos as $ev):
                $t   = tipo_evento($ev['tipo']);
                $ts  = strtotime($ev['fecha']);
                $fecha_fmt = date('d', $ts) . ' ' . $meses_cortos[(int)date('n', $ts)] . ' ' . date('Y', $ts);
            ?>
            <li class="upcoming-item">
                <div class="upcoming-date <?= $ev['fecha'] === $hoy_str ? 'upcoming-date--hoy' : '' ?>">
                    <span class="upcoming-day"><?= date('d', $ts) ?></span>
                    <span class="upcoming-mon"><?= $meses_cortos[(int)date('n', $ts)] ?></span>
                </div>
                <div class="upcoming-info">
                    <span class="tipo-badge" style="background:<?= $t['color'] ?>1a; color:<?= $t['color'] ?>">
                        <i class="fa-solid <?= $t['icono'] ?>"></i><?= e($t['nombre']) ?>
                    </span>
                    <p class="upcoming-name"><?= e($ev['titulo']) ?></p>
                    <?php if ($ev['descripcion'] !== ''): ?>
                        <p class="upcoming-desc"><?= e($ev['descripcion']) ?></p>
                    <?php endif; ?>
                    <p class="upcoming-time">
                        <i class="fa-regular fa-clock"></i><?= e($ev['hora']) ?> — <?= e($fecha_fmt) ?>
                    </p>
                </div>
                <div class="upcoming-acciones">
                    <button type="button" class="upcoming-edit" title="Editar evento" onclick="editarEvento(<?= $ev['id'] ?>)">
                        <i class="fa-solid fa-pen"></i>
                    </button>
                    <button type="button" class="upcoming-del" title="Eliminar evento" onclick="eliminarEvento(<?= $ev['id'] ?>)">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<!-- ── MODAL EVENTO (crear / editar) ── -->
<div class="modal-overlay" id="modalEvento">
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="evTituloModal">Agregar evento</h3>
            <button class="modal-close" onclick="closeModal('modalEvento')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="index.php?menu=calendario" id="formEvento">
            <input type="hidden" name="action" id="evAction" value="crear">
            <input type="hidden" name="id"     id="evId"     value="">
            <input type="hidden" name="mes"    value="<?= $mes_actual ?>">
            <input type="hidden" name="anio"   value="<?= $anio_actual ?>">
            <div class="modal-body">
                <div class="form-row">
                    <label for="evTipo">Tipo de evento</label>
                    <select name="tipo" id="evTipo" required onchange="cambiarTipo()">
                        <option value="" disabled selected>Selecciona un tipo…</option>
                        <?php foreach (TIPOS_EVENTO as $clave => $t): ?>
                            <option value="<?= $clave ?>"><?= e($t['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="evNombre">Nombre del evento</label>
                    <input type="text" name="titulo" id="evNombre" maxlength="120" required disabled
                           placeholder="Primero selecciona el tipo">
                </div>
                <div class="form-2col">
                    <div class="form-row">
                        <label for="evFecha">Fecha</label>
                        <input type="date" name="fecha" id="evFecha" required>
                    </div>
                    <div class="form-row">
                        <label for="evHora">Hora</label>
                        <input type="time" name="hora" id="evHora" value="09:00">
                    </div>
                </div>
                <div class="form-row">
                    <label for="evDesc">Descripción <span style="font-weight:400">(opcional)</span></label>
                    <textarea name="descripcion" id="evDesc" rows="3" placeholder="Detalles del evento…"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn-del-modal" id="evBtnEliminar" onclick="eliminarEvento(document.getElementById('evId').value)">
                    <i class="fa-solid fa-trash"></i> Eliminar
                </button>
                <button type="button" class="btn-cancel" onclick="closeModal('modalEvento')">Cancelar</button>
                <button type="submit" class="btn-accept" id="evBtnGuardar">Añadir evento</button>
            </div>
        </form>
    </div>
</div>

<!-- ── MODAL CONFIRMAR ELIMINACIÓN ── -->
<div class="modal-overlay" id="modalConfirmar">
    <div class="modal-box confirm-box">
        <div class="confirm-body">
            <div class="confirm-icon"><i class="fa-solid fa-trash"></i></div>
            <h3>¿Eliminar evento?</h3>
            <p>Se eliminará <strong id="confNombre"></strong> programado para el <strong id="confFecha"></strong>. Esta acción no se puede deshacer.</p>
        </div>
        <div class="modal-foot confirm-foot">
            <button type="button" class="btn-cancel" onclick="closeModal('modalConfirmar')">Cancelar</button>
            <button type="button" class="btn-danger" onclick="document.getElementById('formEliminar').submit()">
                <i class="fa-solid fa-trash"></i> Eliminar
            </button>
        </div>
    </div>
</div>

<form method="POST" action="index.php?menu=calendario" id="formEliminar" style="display:none">
    <input type="hidden" name="action" value="eliminar">
    <input type="hidden" name="id"     id="delId">
    <input type="hidden" name="mes"    value="<?= $mes_actual ?>">
    <input type="hidden" name="anio"   value="<?= $anio_actual ?>">
</form>

<script>
const EVENTOS = <?= json_encode($eventos_js, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
const MESES = ['','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
const SUGERENCIAS = {
    venta:         'Ej. Entrega de PET a recicladora',
    mantenimiento: 'Ej. Calibración de báscula',
    pago:          'Ej. Pago a proveedor de costales',
    inventario:    'Ej. Conteo mensual de cartón',
    reunion:       'Ej. Reunión con comprador',
    otro:          'Nombre del evento'
};

function cambiarTipo() {
    const tipo   = document.getElementById('evTipo').value;
    const nombre = document.getElementById('evNombre');
    nombre.disabled    = !tipo;
    nombre.placeholder = tipo ? SUGERENCIAS[tipo] : 'Primero selecciona el tipo';
    if (tipo) nombre.focus();
}

function prepararModal(modo, ev) {
    const editar = modo === 'editar';
    document.getElementById('evTituloModal').textContent = editar ? 'Editar evento' : 'Agregar evento';
    document.getElementById('evBtnGuardar').textContent  = editar ? 'Guardar cambios' : 'Añadir evento';
    document.getElementById('evBtnEliminar').style.display = editar ? 'inline-flex' : 'none';
    document.getElementById('evAction').value = modo;
    document.getElementById('evId').value     = editar ? ev.id : '';
    document.getElementById('evTipo').value   = ev.tipo || '';
    document.getElementById('evNombre').value = ev.titulo || '';
    document.getElementById('evFecha').value  = ev.fecha;
    document.getElementById('evHora').value   = ev.hora || '09:00';
    document.getElementById('evDesc').value   = ev.descripcion || '';
    const nombre = document.getElementById('evNombre');
    nombre.disabled    = !ev.tipo;
    nombre.placeholder = ev.tipo ? SUGERENCIAS[ev.tipo] : 'Primero selecciona el tipo';
    openModal('modalEvento');
}

function nuevoEvento(fecha) {
    prepararModal('crear', { fecha: fecha || '<?= $hoy_str ?>' });
}

function editarEvento(id) {
    if (EVENTOS[id]) prepararModal('editar', EVENTOS[id]);
}

function eliminarEvento(id) {
    const ev = EVENTOS[id];
    if (!ev) return;
    const [a, m, d] = ev.fecha.split('-');
    document.getElementById('confNombre').textContent = '"' + ev.titulo + '"';
    document.getElementById('confFecha').textContent  = parseInt(d) + ' de ' + MESES[parseInt(m)] + ' de ' + a;
    document.getElementById('delId').value = id;
    closeModal('modalEvento');
    openModal('modalConfirmar');
}
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
