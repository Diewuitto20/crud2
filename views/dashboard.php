<?php

require_once __DIR__ . '/data.php';

$dueno      = es_dueno();
$catalogo   = materiales_leer();
$nombres    = array_column($catalogo, 'nombre');

$titulo_pagina = 'Dashboard';
$pagina_activa = 'dashboard';
require_once __DIR__ . '/layout_header.php';
?>

<style>
.db-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:28px; }
.db-title { font-family:var(--font-display); font-size:clamp(28px, 1.6vw + 16px, 40px); font-weight:700; letter-spacing:-.03em; line-height:1.08; color:var(--text-dark); }
.db-sub   { font-size:14px; color:var(--text-gray); margin-top:8px; }
.db-acc   { display:flex; gap:8px; flex-wrap:wrap; position:relative; }
.db-btn {
    display:inline-flex; align-items:center; gap:7px; border:1px solid var(--border); background:var(--white);
    color:var(--text-dark); border-radius:var(--radius-pill); height:34px; padding:0 14px; font-size:13px; font-weight:500;
    cursor:pointer; font-family:inherit; transition:var(--transition);
}
.db-btn:hover { border-color:var(--line-strong); }
.db-btn:disabled { opacity:.45; cursor:default; transform:none; }
.db-btn.prim  { background:var(--green-dark); border-color:var(--green-dark); color:#fff; }
.db-btn.prim:hover { background:var(--green-mid); color:#fff; }

.db-filtros {
    position:sticky; top:calc(var(--topbar-h) + 12px); z-index:20; background:rgba(255,255,255,.82);
    -webkit-backdrop-filter:saturate(180%) blur(16px); backdrop-filter:saturate(180%) blur(16px); border:1px solid var(--border);
    border-radius:var(--radius-card); padding:16px 18px; margin-bottom:24px;
    display:flex; flex-direction:column; gap:12px;
}
.db-chips { display:flex; flex-wrap:wrap; gap:6px; }
.db-chip {
    border:0; background:var(--fill-2); color:var(--text-dark); border-radius:var(--radius-pill);
    padding:7px 13px; font-size:13px; font-weight:500; cursor:pointer; font-family:inherit; transition:var(--transition);
}
.db-chip:hover  { background:rgba(0,0,0,.1); }
.db-chip:active { transform:scale(.97); }
.db-chip.activo { background:var(--text-dark); color:#fff; }
.db-fila { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; }
.db-campo { display:flex; flex-direction:column; gap:4px; min-width:140px; }
.db-campo label { font-size:12.5px; font-weight:500; color:var(--text-gray); }
.db-campo input, .db-campo select {
    border:1px solid var(--line-strong); border-radius:10px; padding:7px 10px; font-size:13.5px;
    font-family:inherit; color:var(--text-dark); background:var(--white); outline:none;
}
.db-campo input:focus, .db-campo select:focus { border-color:var(--accent); box-shadow:0 0 0 4px var(--accent-ring); }
.db-seg { display:inline-flex; gap:2px; padding:2px; background:var(--fill-2); border-radius:10px; }
.db-seg button { border:0; background:transparent; padding:6px 12px; border-radius:8px; font-size:13px; font-weight:500; color:var(--text-dark); cursor:pointer; font-family:inherit; transition:background-color .2s var(--ease), box-shadow .2s var(--ease); }
.db-seg button.activo { background:var(--white); box-shadow:0 1px 2px rgba(0,0,0,.1), 0 0 0 .5px rgba(0,0,0,.04); }
.db-tag {
    display:inline-flex; align-items:center; gap:6px; background:var(--green-light); color:var(--green-dark);
    border-radius:var(--radius-pill); padding:5px 10px 5px 12px; font-size:12.5px; font-weight:500;
}
.db-tag button { border:0; background:transparent; color:inherit; cursor:pointer; font-size:13px; padding:0 2px; }
.db-comp { font-size:12px; color:var(--text-gray); margin-left:auto; }

.db-menu {
    position:absolute; right:0; top:calc(100% + 6px); background:#fff; border:1px solid var(--border);
    border-radius:14px; box-shadow:var(--shadow-md); padding:14px 16px; min-width:250px; z-index:30; display:none; transform-origin:top right;
}
.db-menu.open { display:block; animation:popIn .28s var(--ease); }
.db-menu h4 { font-size:13px; font-weight:600; color:var(--text-gray); margin:0 0 6px; }
.db-menu label { display:flex; align-items:center; gap:9px; padding:6px 2px; font-size:13.5px; cursor:pointer; color:var(--text-dark); }
.db-menu input { accent-color:var(--green-dark); width:16px; height:16px; }
.db-menu .db-reset { margin-top:8px; width:100%; justify-content:center; }

.kpi-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:16px; margin-bottom:24px; }
.kpi {
    background:var(--white); border:1px solid var(--border); border-radius:var(--radius-card);
    padding:20px 22px; display:flex; flex-direction:column; gap:8px;
}
.kpi-top { display:flex; justify-content:space-between; align-items:center; }
.kpi-lbl { font-size:13px; color:var(--text-gray); font-weight:500; }
.kpi-ico { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:var(--fill) !important; color:var(--ink-2); font-size:13px; }
.kpi-ico[style*="dc2626"] { background:#FEF2F2 !important; color:#DC2626; }
.kpi-val { font-family:var(--font-display); font-size:28px; font-weight:600; line-height:1.1; color:var(--text-dark); letter-spacing:-.025em; font-variant-numeric:tabular-nums; }
.kpi-pie { font-size:12px; color:var(--text-gray); display:flex; gap:6px; align-items:center; flex-wrap:wrap; }
.delta { font-weight:600; border-radius:var(--radius-pill); padding:1px 7px; font-size:11.5px; font-variant-numeric:tabular-nums; }
.delta.up   { background:#dcfce7; color:#15803d; }
.delta.down { background:#fee2e2; color:#b91c1c; }
.delta.neu  { background:#f3f4f6; color:#6b7280; }

.db-grid { display:grid; grid-template-columns:repeat(12,1fr); gap:16px; }
.w { background:var(--white); border:1px solid var(--border); border-radius:var(--radius-card); padding:24px; min-width:0; }
.w.s4 { grid-column:span 4 } .w.s5 { grid-column:span 5 } .w.s6 { grid-column:span 6 } .w.s7 { grid-column:span 7 } .w.s8 { grid-column:span 8 } .w.s12 { grid-column:span 12 }
@media(max-width:1100px){ .w.s4,.w.s5,.w.s6,.w.s7,.w.s8 { grid-column:span 12 } }
.w.oculto { display:none; }
.w-head { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:18px; flex-wrap:wrap; }
.w-title { font-family:var(--font-display); font-size:17px; font-weight:600; letter-spacing:-.015em; color:var(--text-dark); }
.w-hint  { font-size:12px; color:var(--text-gray); }
.chart { position:relative; height:280px; }
.chart.alto { height:340px; }
.vacio { display:flex; align-items:center; justify-content:center; height:100%; min-height:120px; color:var(--text-gray); font-size:13px; text-align:center; }

.alertas { background:var(--white); border:1px solid rgba(220,38,38,.22); }
.alertas .w-title { color:#b91c1c; }
.al-lista { display:flex; flex-wrap:wrap; gap:8px; }
.al-item { background:#FEF2F2; border:0; border-radius:var(--radius-pill); padding:7px 14px; font-size:13px; color:#991b1b; cursor:pointer; transition:background-color .2s var(--ease), transform .45s var(--ease); }
.al-item:hover { background:#FDE6E6; }
.al-item b { font-weight:700; }

.inv-lista { display:flex; flex-direction:column; gap:10px; max-height:340px; overflow:auto; padding-right:4px; }
.inv-it { cursor:pointer; border-radius:10px; padding:6px 8px; transition:background-color .2s var(--ease); }
.inv-it:hover { background:var(--fill); }
.inv-it.sel { background:var(--green-light); }
.inv-fila { display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px; gap:8px; }
.inv-fila b { color:var(--text-dark); }
.inv-fila span { color:var(--text-gray); white-space:nowrap; }
.barra { height:8px; background:var(--fill-2); border-radius:6px; position:relative; overflow:hidden; }
.barra i { position:absolute; inset:0 auto 0 0; border-radius:6px; }
.barra em { position:absolute; top:-2px; bottom:-2px; width:2px; background:#f97316; }

.tabla-wrap { overflow:auto; }
.tabla { width:100%; border-collapse:collapse; font-size:13.5px; font-variant-numeric:tabular-nums; }
.tabla th { text-align:left; font-size:12px; font-weight:600; color:var(--text-gray); padding:10px; border-bottom:1px solid var(--border); white-space:nowrap; cursor:pointer; user-select:none; }
.tabla th.num, .tabla td.num { text-align:right; }
.tabla th .ord { opacity:.35; margin-left:4px; }
.tabla th.act .ord { opacity:1; color:var(--green-dark); }
.tabla td { padding:11px 10px; border-bottom:1px solid var(--border); color:var(--text-dark); }
.tabla tr:hover td { background:rgba(0,0,0,.02); }
.pill { display:inline-block; padding:2px 9px; border-radius:var(--radius-pill); font-size:11.5px; font-weight:600; }
.pill.c { background:#dbeafe; color:#1d4ed8; }
.pill.v { background:#dcfce7; color:#15803d; }
.pos { color:#15803d; font-weight:700; } .neg { color:#b91c1c; font-weight:700; }
.mov-ctl { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.mov-ctl input { border:1px solid var(--line-strong); border-radius:10px; padding:7px 12px; font-size:13px; font-family:inherit; min-width:190px; outline:none; }
.pag { display:flex; justify-content:space-between; align-items:center; margin-top:12px; font-size:12.5px; color:var(--text-gray); gap:10px; flex-wrap:wrap; }
.pag div { display:flex; gap:6px; }

.cargando .kpi, .cargando .w { opacity:.55; transition:opacity .2s; }
.db-error { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; border-radius:10px; padding:12px 14px; font-size:13px; margin-bottom:14px; display:none; }
</style>

<div class="db-head">
    <div>
        <div class="db-title">Dashboard</div>
        <div class="db-sub" id="dbSub">Cargando…</div>
    </div>
    <div class="db-acc">
        <button type="button" class="db-btn" id="btnRefrescar"><i class="fa-solid fa-rotate"></i> Actualizar</button>
        <button type="button" class="db-btn" id="btnVistas"><i class="fa-solid fa-sliders"></i> Personalizar</button>
        <?php if ($dueno): ?>
        <button type="button" class="db-btn prim" id="btnPdf"><i class="fa-solid fa-file-pdf"></i> Resumen PDF</button>
        <?php endif; ?>
        <div class="db-menu" id="menuVistas">
            <h4>Secciones visibles</h4>
            <div id="listaVistas"></div>
            <button type="button" class="db-btn db-reset" id="btnReset"><i class="fa-solid fa-arrow-rotate-left"></i> Restablecer</button>
        </div>
    </div>
</div>

<div class="db-filtros">
    <div class="db-chips" id="chips">
        <button type="button" class="db-chip" data-p="hoy">Hoy</button>
        <button type="button" class="db-chip" data-p="ayer">Ayer</button>
        <button type="button" class="db-chip" data-p="7d">Últimos 7 días</button>
        <button type="button" class="db-chip" data-p="30d">Últimos 30 días</button>
        <button type="button" class="db-chip" data-p="mes">Este mes</button>
        <button type="button" class="db-chip" data-p="mes_ant">Mes anterior</button>
        <button type="button" class="db-chip" data-p="3m">Últimos 3 meses</button>
        <button type="button" class="db-chip" data-p="anio">Este año</button>
    </div>
    <div class="db-fila">
        <div class="db-campo"><label for="fDesde">Desde</label><input type="date" id="fDesde"></div>
        <div class="db-campo"><label for="fHasta">Hasta</label><input type="date" id="fHasta"></div>
        <div class="db-campo" style="min-width:190px">
            <label for="fMaterial">Material</label>
            <select id="fMaterial">
                <option value="">Todos los materiales</option>
                <?php foreach ($nombres as $n): ?><option value="<?= e($n) ?>"><?= e($n) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="db-campo">
            <label>Mostrar en gráficas</label>
            <div class="db-seg" id="segUnidad">
                <button type="button" data-u="monto">Dinero ($)</button>
                <button type="button" data-u="kg">Kilos</button>
            </div>
        </div>
        <span id="tagMaterial"></span>
        <span class="db-comp" id="dbComp"></span>
    </div>
</div>

<div class="db-error" id="dbError"></div>

<div id="dbRaiz">
    <div class="kpi-grid" id="kpis"></div>

    <div class="db-grid">
        <div class="w s12 alertas" data-w="alertas" id="wAlertas">
            <div class="w-head"><div class="w-title"><i class="fa-solid fa-triangle-exclamation"></i> Materiales bajo el mínimo</div><div class="w-hint">Clic para filtrar por ese material</div></div>
            <div class="al-lista" id="alLista"></div>
        </div>

        <div class="w s8" data-w="tendencia">
            <div class="w-head"><div class="w-title" id="tTend">Compras vs ventas</div><div class="w-hint" id="hTend"></div></div>
            <div class="chart alto"><canvas id="cTend"></canvas></div>
        </div>

        <div class="w s4" data-w="categorias">
            <div class="w-head"><div class="w-title">Compras por categoría (kg)</div></div>
            <div class="chart alto"><canvas id="cCat"></canvas></div>
        </div>

        <div class="w s7" data-w="materiales">
            <div class="w-head"><div class="w-title" id="tMat">Movimiento por material</div><div class="w-hint">Clic en una barra para filtrar</div></div>
            <div class="chart alto"><canvas id="cMat"></canvas></div>
        </div>

        <div class="w s5" data-w="inventario">
            <div class="w-head"><div class="w-title">Inventario actual</div><div class="w-hint">Ocupación vs capacidad · <span style="color:#f97316">▌</span> mínimo</div></div>
            <div class="inv-lista" id="invLista"></div>
        </div>

        <div class="w s5" data-w="semana">
            <div class="w-head"><div class="w-title">¿Qué días llega más material?</div><div class="w-hint">Compras por día de la semana</div></div>
            <div class="chart"><canvas id="cSem"></canvas></div>
        </div>

        <?php if ($dueno): ?>
        <div class="w s7" data-w="rentabilidad">
            <div class="w-head"><div class="w-title">Rentabilidad por material</div><div class="w-hint">Precio promedio del periodo</div></div>
            <div class="tabla-wrap"><table class="tabla" id="tRent"></table></div>
        </div>
        <?php endif; ?>

        <div class="w s12" data-w="movimientos">
            <div class="w-head">
                <div class="w-title">Movimientos del periodo</div>
                <div class="mov-ctl">
                    <input type="search" id="movBuscar" placeholder="Buscar material o folio…">
                    <?php if ($dueno): ?>
                    <div class="db-seg" id="segTipo">
                        <button type="button" data-t="" class="activo">Todos</button>
                        <button type="button" data-t="Compra">Compras</button>
                        <button type="button" data-t="Venta">Ventas</button>
                    </div>
                    <?php endif; ?>
                    <button type="button" class="db-btn" id="btnCsv"><i class="fa-solid fa-file-csv"></i> Exportar</button>
                </div>
            </div>
            <div class="tabla-wrap"><table class="tabla" id="tMov"></table></div>
            <div class="pag"><span id="movInfo"></span><div><button type="button" class="db-btn" id="movAnt">‹ Anterior</button><button type="button" class="db-btn" id="movSig">Siguiente ›</button></div></div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    const DUENO = <?= $dueno ? 'true' : 'false' ?>;
    const CLAVE = 'rd_dashboard_v2';
    const COL = { compra:'#2563eb', venta:'#16a34a', gan:'#0d9488', alerta:'#dc2626', aviso:'#f97316', gris:'#9ca3af' };
    const PALETA = ['#1a5632','#2563eb','#16a34a','#f59e0b','#7c3aed','#0d9488','#db2777','#64748b','#ea580c','#0891b2'];
    const VISTAS = [
        ['kpis','Indicadores'], ['alertas','Alertas de inventario'], ['tendencia','Tendencia en el tiempo'],
        ['categorias','Compras por categoría'], ['materiales','Movimiento por material'], ['inventario','Inventario actual'],
        ['semana','Compras por día de la semana'], ...(DUENO ? [['rentabilidad','Rentabilidad por material']] : []),
        ['movimientos','Tabla de movimientos'],
    ];

    const $ = id => document.getElementById(id);
    const nf = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 2 });
    const mf = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const kg = v => nf.format(v) + ' kg';
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
    const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const fCorta = s => { const [y, m, d] = s.slice(0, 10).split('-'); return `${d}/${m}/${y}`; };

    /* ── Estado persistente ── */
    const def = { preset: 'mes', desde: '', hasta: '', material: '', unidad: DUENO ? 'monto' : 'kg', ocultas: [] };
    let st = { ...def };
    try { st = { ...def, ...JSON.parse(localStorage.getItem(CLAVE) || '{}') }; } catch (e) {}
    const guardar = () => { try { localStorage.setItem(CLAVE, JSON.stringify(st)); } catch (e) {} };

    function rango(p) {
        const h = new Date(); h.setHours(0, 0, 0, 0);
        const y = h.getFullYear(), m = h.getMonth(), menos = n => { const d = new Date(h); d.setDate(d.getDate() - n); return d; };
        return {
            hoy: [h, h], ayer: [menos(1), menos(1)], '7d': [menos(6), h], '30d': [menos(29), h],
            mes: [new Date(y, m, 1), h], mes_ant: [new Date(y, m - 1, 1), new Date(y, m, 0)],
            '3m': [new Date(y, m - 2, 1), h], anio: [new Date(y, 0, 1), h],
        }[p];
    }
    if (st.preset) { const r = rango(st.preset); if (r) { st.desde = iso(r[0]); st.hasta = iso(r[1]); } }
    if (!st.desde || !st.hasta) { const r = rango('mes'); st.desde = iso(r[0]); st.hasta = iso(r[1]); st.preset = 'mes'; }

    /* ── Controles ── */
    const chips = document.querySelectorAll('#chips .db-chip');
    function pintarControles() {
        chips.forEach(c => c.classList.toggle('activo', c.dataset.p === st.preset));
        $('fDesde').value = st.desde; $('fHasta').value = st.hasta;
        $('fMaterial').value = st.material;
        document.querySelectorAll('#segUnidad button').forEach(b => b.classList.toggle('activo', b.dataset.u === st.unidad));
        $('tagMaterial').innerHTML = st.material
            ? `<span class="db-tag"><i class="fa-solid fa-filter"></i> ${esc(st.material)} <button type="button" id="quitarMat" title="Quitar filtro">✕</button></span>` : '';
        if (st.material) $('quitarMat').onclick = () => cambiar({ material: '' });
        document.querySelectorAll('.w[data-w]').forEach(w => w.classList.toggle('oculto', st.ocultas.includes(w.dataset.w)));
        $('kpis').style.display = st.ocultas.includes('kpis') ? 'none' : '';
    }
    function cambiar(p) { Object.assign(st, p); guardar(); pintarControles(); cargar(); }

    chips.forEach(c => c.addEventListener('click', () => { const r = rango(c.dataset.p); cambiar({ preset: c.dataset.p, desde: iso(r[0]), hasta: iso(r[1]) }); }));
    ['fDesde', 'fHasta'].forEach(id => $(id).addEventListener('change', () => {
        if ($('fDesde').value && $('fHasta').value) cambiar({ preset: '', desde: $('fDesde').value, hasta: $('fHasta').value });
    }));
    $('fMaterial').addEventListener('change', e => cambiar({ material: e.target.value }));
    document.querySelectorAll('#segUnidad button').forEach(b => b.addEventListener('click', () => { st.unidad = b.dataset.u; guardar(); pintarControles(); if (datos) dibujar(); }));
    $('btnRefrescar').addEventListener('click', cargar);
    if (DUENO) $('btnPdf').addEventListener('click', () => window.open(`exportar_pdf_resumen.php?desde=${st.desde}&hasta=${st.hasta}`, '_blank'));

    /* Personalizar secciones */
    $('listaVistas').innerHTML = VISTAS.map(([k, n]) => `<label><input type="checkbox" value="${k}"> ${n}</label>`).join('');
    const checks = $('listaVistas').querySelectorAll('input');
    const syncChecks = () => checks.forEach(c => c.checked = !st.ocultas.includes(c.value));
    checks.forEach(c => c.addEventListener('change', () => {
        st.ocultas = [...checks].filter(x => !x.checked).map(x => x.value); guardar(); pintarControles();
        Object.values(graf).forEach(g => g && g.resize());
    }));
    $('btnVistas').addEventListener('click', e => { e.stopPropagation(); syncChecks(); $('menuVistas').classList.toggle('open'); });
    $('menuVistas').addEventListener('click', e => e.stopPropagation());
    document.addEventListener('click', () => $('menuVistas').classList.remove('open'));
    $('btnReset').addEventListener('click', () => { st.ocultas = []; guardar(); syncChecks(); pintarControles(); });

    /* ── Carga de datos ── */
    let datos = null, ctrl = null;
    async function cargar() {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        $('dbRaiz').classList.add('cargando'); $('dbError').style.display = 'none';
        try {
            const q = new URLSearchParams({ menu: 'dashboard', api: '1', desde: st.desde, hasta: st.hasta, material: st.material });
            const r = await fetch('index.php?' + q, { signal: ctrl.signal, credentials: 'same-origin' });
            const j = await r.json();
            if (!j.ok) throw new Error(j.error || 'Error');
            datos = j; dibujar();
        } catch (e) {
            if (e.name === 'AbortError') return;
            $('dbError').textContent = 'No se pudieron cargar los datos. Intente actualizar.';
            $('dbError').style.display = 'block';
        } finally { $('dbRaiz').classList.remove('cargando'); }
    }

    /* ── KPIs ── */
    function delta(act, ant, inverso = false) {
        if (!ant) return act ? '<span class="delta neu">nuevo</span>' : '<span class="delta neu">—</span>';
        const v = (act - ant) / Math.abs(ant) * 100, bueno = inverso ? v <= 0 : v >= 0;
        return `<span class="delta ${Math.abs(v) < 0.5 ? 'neu' : (bueno ? 'up' : 'down')}">${v >= 0 ? '▲' : '▼'} ${nf.format(Math.abs(v).toFixed(1))}%</span>`;
    }
    function kpi(lbl, ico, color, val, pie) {
        return `<div class="kpi"><div class="kpi-top"><span class="kpi-lbl">${lbl}</span><span class="kpi-ico" style="background:${color}"><i class="fa-solid ${ico}"></i></span></div>
                <div class="kpi-val">${val}</div><div class="kpi-pie">${pie}</div></div>`;
    }
    function dibujarKpis() {
        const k = datos.kpi, c = k.compras, vs = ' vs periodo anterior', h = [];
        const pc = c.act.kg ? c.act.monto / c.act.kg : 0, pcA = c.ant.kg ? c.ant.monto / c.ant.kg : 0;
        h.push(kpi('Pagado en compras', 'fa-hand-holding-dollar', COL.compra, mf.format(c.act.monto), delta(c.act.monto, c.ant.monto, true) + vs));
        h.push(kpi('Material comprado', 'fa-scale-balanced', '#7c3aed', kg(c.act.kg), `${c.act.n} compras ${delta(c.act.kg, c.ant.kg)}`));
        if (DUENO && k.ventas) {
            const v = k.ventas, g = v.act.monto - c.act.monto, gA = v.ant.monto - c.ant.monto;
            h.push(kpi('Ventas', 'fa-arrow-trend-up', COL.venta, mf.format(v.act.monto), `${v.act.n} ventas · ${kg(v.act.kg)} ${delta(v.act.monto, v.ant.monto)}`));
            h.push(kpi('Ganancia del periodo', 'fa-sack-dollar', g >= 0 ? COL.gan : COL.alerta,
                `<span class="${g >= 0 ? '' : 'neg'}">${mf.format(g)}</span>`,
                `ventas − compras · margen ${v.act.monto ? nf.format((g / v.act.monto * 100).toFixed(1)) : 0}% ${delta(g, gA)}`));
        }
        h.push(kpi('Precio promedio de compra', 'fa-tag', '#f59e0b', pc ? mf.format(pc) + '<span style="font-size:13px;font-weight:600"> /kg</span>' : '—', delta(pc, pcA, true) + vs));
        const inv = datos.inventario;
        h.push(kpi('Inventario en bodega', 'fa-warehouse', COL.compra, kg(inv.kg), DUENO ? `Valor estimado ${mf.format(inv.valor)}` : `${inv.items.length} materiales`));
        h.push(kpi('Alertas de inventario', 'fa-triangle-exclamation', inv.alertas.length ? COL.alerta : COL.gris, inv.alertas.length, 'materiales bajo el mínimo'));
        $('kpis').innerHTML = h.join('');
    }

    /* ── Gráficas ── */
    const graf = {};
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#6b7280';
    const fmtEje = v => st.unidad === 'monto' ? mf.format(v) : kg(v);
    function grafica(id, cfg) {
        if (graf[id] && graf[id].config.type !== cfg.type) { graf[id].destroy(); graf[id] = null; }
        if (graf[id]) { graf[id].data = cfg.data; graf[id].options = cfg.options; graf[id].update(); return; }
        graf[id] = new Chart($(id), cfg);
    }
    function vacio(id, txt) {
        const cv = $(id), cont = cv.parentElement;
        let v = cont.querySelector('.vacio');
        if (txt) { if (!v) { v = document.createElement('div'); v.className = 'vacio'; cont.appendChild(v); } v.textContent = txt; cv.style.display = 'none'; }
        else { if (v) v.remove(); cv.style.display = ''; }
        return !!txt;
    }

    function dibujarTendencia() {
        const s = datos.serie, u = st.unidad, gr = { dia: 'por día', semana: 'por semana', mes: 'por mes' }[datos.rango.gran];
        const comp = s['compras_' + u], vent = s['ventas_' + u];
        $('tTend').textContent = DUENO ? 'Compras vs ventas' : 'Compras en el tiempo';
        $('hTend').textContent = (u === 'monto' ? 'Dinero ' : 'Kilos ') + gr;
        const sets = [{ label: 'Compras', data: comp, borderColor: COL.compra, backgroundColor: COL.compra + '22', fill: true, tension: .3, pointRadius: s.labels.length > 40 ? 0 : 3 }];
        if (DUENO) sets.push({ label: 'Ventas', data: vent, borderColor: COL.venta, backgroundColor: COL.venta + '22', fill: true, tension: .3, pointRadius: s.labels.length > 40 ? 0 : 3 });
        if (vacio('cTend', comp.concat(DUENO ? vent : []).some(x => x) ? '' : 'Sin movimientos en este periodo')) return;
        grafica('cTend', {
            type: s.labels.length === 1 ? 'bar' : 'line', data: { labels: s.labels, datasets: sets },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ` ${c.dataset.label}: ${fmtEje(c.parsed.y)}` } } },
                scales: { y: { beginAtZero: true, ticks: { callback: fmtEje }, grid: { color: '#f0f2f5' } }, x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } } } }
        });
    }

    function dibujarMateriales() {
        const u = st.unidad, m = datos.materiales.filter(x => x.c_kg || x.v_kg).slice(0, 12);
        $('tMat').textContent = 'Movimiento por material' + (u === 'monto' ? ' ($)' : ' (kg)');
        if (vacio('cMat', m.length ? '' : 'Sin movimientos en este periodo')) return;
        const sel = n => !st.material || st.material === n;
        const sets = [{ label: 'Comprado', data: m.map(x => u === 'monto' ? x.c_monto : x.c_kg), backgroundColor: m.map(x => sel(x.nombre) ? COL.compra : COL.compra + '40'), borderRadius: 5 }];
        if (DUENO) sets.push({ label: 'Vendido', data: m.map(x => u === 'monto' ? x.v_monto : x.v_kg), backgroundColor: m.map(x => sel(x.nombre) ? COL.venta : COL.venta + '40'), borderRadius: 5 });
        grafica('cMat', {
            type: 'bar', data: { labels: m.map(x => x.nombre), datasets: sets },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                onClick: (e, el) => { if (el.length) { const n = m[el[0].index].nombre; cambiar({ material: st.material === n ? '' : n }); } },
                onHover: (e, el) => e.native.target.style.cursor = el.length ? 'pointer' : 'default',
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ` ${c.dataset.label}: ${fmtEje(c.parsed.x)}` } } },
                scales: { x: { beginAtZero: true, ticks: { callback: fmtEje }, grid: { color: '#f0f2f5' } }, y: { grid: { display: false } } } }
        });
    }

    function dibujarCategorias() {
        const c = datos.categorias;
        if (vacio('cCat', c.kg.length ? '' : 'Sin compras en este periodo')) return;
        const tot = c.kg.reduce((a, b) => a + b, 0);
        grafica('cCat', {
            type: 'doughnut', data: { labels: c.labels, datasets: [{ data: c.kg, backgroundColor: PALETA, borderColor: '#fff', borderWidth: 2, hoverOffset: 8 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
                    tooltip: { callbacks: { label: x => ` ${x.label}: ${kg(x.parsed)} (${nf.format((x.parsed / tot * 100).toFixed(1))}%)` } } } }
        });
    }

    function dibujarSemana() {
        const s = datos.semana, max = Math.max(...s.n);
        if (vacio('cSem', max ? '' : 'Sin compras en este periodo')) return;
        grafica('cSem', {
            type: 'bar',
            data: { labels: s.labels, datasets: [{ label: 'Compras', data: s.n, backgroundColor: s.n.map(v => v === max ? COL.venta : '#86efac'), borderRadius: 6 }] },
            options: { responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ` ${c.parsed.y} compras · ${kg(s.kg[c.dataIndex])}` } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0f2f5' } }, x: { grid: { display: false } } } }
        });
    }

    function dibujarInventario() {
        const inv = datos.inventario;
        $('wAlertas').classList.toggle('oculto', st.ocultas.includes('alertas') || !inv.alertas.length);
        $('alLista').innerHTML = inv.alertas.map(a =>
            `<div class="al-item" data-m="${esc(a.nombre)}"><b>${esc(a.nombre)}</b>: ${kg(a.existencia)} (mín. ${kg(a.stock_min)})</div>`).join('');
        $('invLista').innerHTML = inv.items.length ? inv.items.map(it => {
            const cap = it.stock_max > 0 ? it.stock_max : Math.max(it.existencia, it.stock_min, 1);
            const pct = Math.max(0, Math.min(100, it.existencia / cap * 100)), minPct = Math.min(100, it.stock_min / cap * 100);
            const color = it.existencia < it.stock_min ? COL.alerta : (pct >= 90 ? COL.aviso : COL.venta);
            return `<div class="inv-it${st.material === it.nombre ? ' sel' : ''}" data-m="${esc(it.nombre)}">
                <div class="inv-fila"><b>${esc(it.nombre)}</b><span>${kg(it.existencia)}${it.stock_max > 0 ? ' / ' + kg(it.stock_max) : ''}${DUENO ? ' · ' + mf.format(it.valor) : ''}</span></div>
                <div class="barra"><i style="width:${pct}%;background:${color}"></i><em style="left:${minPct}%"></em></div></div>`;
        }).join('') : '<div class="vacio">No hay materiales registrados</div>';
        document.querySelectorAll('#invLista .inv-it, #alLista .al-item').forEach(el =>
            el.addEventListener('click', () => cambiar({ material: st.material === el.dataset.m ? '' : el.dataset.m })));
    }

    /* ── Tablas ── */
    function tablaOrdenable(tabla, cols, filas, orden, alOrdenar) {
        const th = cols.map(c => `<th class="${c.num ? 'num' : ''}${orden.k === c.k ? ' act' : ''}" data-k="${c.k}">${c.t}<span class="ord">${orden.k === c.k ? (orden.d > 0 ? '▲' : '▼') : '↕'}</span></th>`).join('');
        const tb = filas.length ? filas.map(f => '<tr>' + cols.map(c => `<td class="${c.num ? 'num' : ''}">${c.f ? c.f(f) : esc(f[c.k])}</td>`).join('') + '</tr>').join('')
                                : `<tr><td colspan="${cols.length}" class="vacio" style="height:80px">Sin registros</td></tr>`;
        tabla.innerHTML = `<thead><tr>${th}</tr></thead><tbody>${tb}</tbody>`;
        tabla.querySelectorAll('th').forEach(h => h.addEventListener('click', () => alOrdenar(h.dataset.k)));
    }
    const ordenar = (arr, o) => [...arr].sort((a, b) => { const x = a[o.k], y = b[o.k]; return (typeof x === 'number' ? x - y : String(x).localeCompare(String(y), 'es')) * o.d; });

    let ordRent = { k: 'margen_total', d: -1 };
    function dibujarRentabilidad() {
        if (!DUENO) return;
        const filas = datos.materiales.filter(m => m.c_kg || m.v_kg).map(m => {
            const pc = m.c_kg ? m.c_monto / m.c_kg : 0, pv = m.v_kg ? m.v_monto / m.v_kg : 0;
            return { ...m, pc, pv, mkg: pc && pv ? pv - pc : 0, margen_total: pc && pv ? (pv - pc) * m.v_kg : 0 };
        });
        const cols = [
            { k: 'nombre', t: 'Material' },
            { k: 'pc', t: 'Compra $/kg', num: 1, f: r => r.pc ? mf.format(r.pc) : '—' },
            { k: 'pv', t: 'Venta $/kg', num: 1, f: r => r.pv ? mf.format(r.pv) : '—' },
            { k: 'mkg', t: 'Margen $/kg', num: 1, f: r => r.pc && r.pv ? `<span class="${r.mkg >= 0 ? 'pos' : 'neg'}">${mf.format(r.mkg)}</span>` : '—' },
            { k: 'v_kg', t: 'Kg vendidos', num: 1, f: r => kg(r.v_kg) },
            { k: 'margen_total', t: 'Ganancia est.', num: 1, f: r => r.margen_total ? `<span class="${r.margen_total >= 0 ? 'pos' : 'neg'}">${mf.format(r.margen_total)}</span>` : '—' },
        ];
        tablaOrdenable($('tRent'), cols, ordenar(filas, ordRent), ordRent, k => { ordRent = { k, d: ordRent.k === k ? -ordRent.d : -1 }; dibujarRentabilidad(); });
    }

    let ordMov = { k: 'fecha', d: -1 }, pag = 0, tipo = '';
    const POR_PAG = 15;
    function movFiltrados() {
        const q = $('movBuscar').value.trim().toLowerCase();
        return ordenar(datos.movimientos.filter(m => (!tipo || m.tipo === tipo) && (!q || (m.material + ' ' + m.ref).toLowerCase().includes(q))), ordMov);
    }
    function dibujarMovimientos() {
        const f = movFiltrados(), total = f.length, paginas = Math.max(1, Math.ceil(total / POR_PAG));
        pag = Math.min(pag, paginas - 1);
        const cols = [
            { k: 'fecha', t: 'Fecha', f: r => fCorta(r.fecha) },
            ...(DUENO ? [{ k: 'tipo', t: 'Tipo', f: r => `<span class="pill ${r.tipo === 'Compra' ? 'c' : 'v'}">${r.tipo}</span>` }] : []),
            { k: 'ref', t: 'Folio' },
            { k: 'material', t: 'Material' },
            { k: 'kg', t: 'Kilos', num: 1, f: r => kg(r.kg) },
            { k: 'monto', t: 'Importe', num: 1, f: r => mf.format(r.monto) },
        ];
        tablaOrdenable($('tMov'), cols, f.slice(pag * POR_PAG, (pag + 1) * POR_PAG), ordMov, k => { ordMov = { k, d: ordMov.k === k ? -ordMov.d : -1 }; dibujarMovimientos(); });
        const sk = f.reduce((a, r) => a + r.kg, 0), sm = f.reduce((a, r) => a + r.monto, 0);
        $('movInfo').textContent = total ? `${total} registros · ${kg(sk)} · ${mf.format(sm)} — página ${pag + 1} de ${paginas}` : '';
        $('movAnt').disabled = pag === 0; $('movSig').disabled = pag >= paginas - 1;
    }
    $('movBuscar').addEventListener('input', () => { pag = 0; dibujarMovimientos(); });
    $('movAnt').addEventListener('click', () => { pag--; dibujarMovimientos(); });
    $('movSig').addEventListener('click', () => { pag++; dibujarMovimientos(); });
    if (DUENO) document.querySelectorAll('#segTipo button').forEach(b => b.addEventListener('click', () => {
        tipo = b.dataset.t; pag = 0;
        document.querySelectorAll('#segTipo button').forEach(x => x.classList.toggle('activo', x === b));
        dibujarMovimientos();
    }));
    $('btnCsv').addEventListener('click', () => {
        if (!datos) return;
        const c = v => `"${String(v).replace(/"/g, '""')}"`;
        const filas = [['Fecha', 'Tipo', 'Folio', 'Material', 'Kilos', 'Importe']].concat(
            movFiltrados().map(r => [r.fecha.slice(0, 10), r.tipo, r.ref, r.material, r.kg.toFixed(2), r.monto.toFixed(2)]));
        const blob = new Blob(['﻿' + filas.map(f => f.map(c).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `movimientos_${st.desde}_a_${st.hasta}${st.material ? '_' + st.material.replace(/\W+/g, '-') : ''}.csv`;
        a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
    });

    /* ── Render general ── */
    function dibujar() {
        const r = datos.rango;
        $('dbSub').textContent = (r.desde === r.hasta ? `Día ${fCorta(r.desde)}` : `Del ${fCorta(r.desde)} al ${fCorta(r.hasta)} (${r.dias} días)`)
            + (st.material ? ` · ${st.material}` : '') + ` · actualizado ${new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' })}`;
        $('dbComp').textContent = `Comparado con: ${fCorta(r.ant_desde)} – ${fCorta(r.ant_hasta)}`;
        dibujarKpis(); dibujarInventario(); dibujarTendencia(); dibujarMateriales();
        dibujarCategorias(); dibujarSemana(); dibujarRentabilidad(); dibujarMovimientos();
    }

    pintarControles();
    cargar();
})();
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
