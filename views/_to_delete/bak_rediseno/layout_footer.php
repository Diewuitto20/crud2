</div>
</main>

<div class="dlg-overlay" id="dlgOverlay">
    <div class="dlg-box" id="dlgBox">
        <div class="dlg-icon"><i class="fa-solid" id="dlgIcono"></i></div>
        <h3 class="dlg-title" id="dlgTitulo"></h3>
        <p class="dlg-msg" id="dlgMensaje"></p>
        <div class="dlg-foot">
            <button type="button" class="btn-cancel" id="dlgCancelar" onclick="cerrarDialogo(false)">Cancelar</button>
            <button type="button" class="dlg-ok" id="dlgOk" onclick="cerrarDialogo(true)"></button>
        </div>
    </div>
</div>

<script>
    function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow = 'hidden'; }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow = ''; }

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape')
            document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
    });

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('hidden');
    }

    /* ── Diálogos globales ── */
    const DLG_ICONOS = { danger:'fa-trash', warning:'fa-triangle-exclamation', info:'fa-circle-info', success:'fa-circle-check' };
    let _dlgOk = null, _dlgCancel = null;

    function escHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function confirmar({ titulo, mensaje = '', tipo = 'danger', icono, textoOk = 'Eliminar', textoCancelar = 'Cancelar', onOk, onCancel, soloAceptar = false }) {
        const ic = icono || DLG_ICONOS[tipo] || DLG_ICONOS.info;
        document.getElementById('dlgBox').className        = 'dlg-box dlg-' + tipo;
        document.getElementById('dlgIcono').className      = 'fa-solid ' + ic;
        document.getElementById('dlgTitulo').textContent   = titulo;
        document.getElementById('dlgMensaje').innerHTML    = mensaje;
        document.getElementById('dlgOk').innerHTML         = '<i class="fa-solid ' + ic + '"></i> ' + escHtml(textoOk);
        const cancelar = document.getElementById('dlgCancelar');
        cancelar.textContent   = textoCancelar;
        cancelar.style.display = soloAceptar ? 'none' : '';
        _dlgOk = onOk || null; _dlgCancel = onCancel || null;
        document.getElementById('dlgOverlay').classList.add('open');
        document.getElementById('dlgOk').focus();
    }

    function avisar({ titulo, mensaje = '', tipo = 'info', icono, textoOk = 'Entendido', onOk }) {
        confirmar({ titulo, mensaje, tipo, icono, textoOk, onOk, soloAceptar: true });
    }

    function cerrarDialogo(aceptado) {
        document.getElementById('dlgOverlay').classList.remove('open');
        const cb = aceptado ? _dlgOk : _dlgCancel;
        _dlgOk = _dlgCancel = null;
        if (cb) cb();
    }

    /* Para botones o formularios: onclick / onsubmit="return confirmarEnvio(this, {...})" */
    function confirmarEnvio(el, opciones) {
        const form = el.tagName === 'FORM' ? el : el.closest('form');
        confirmar({ ...opciones, onOk: () => form.submit() });
        return false;
    }

    document.getElementById('dlgOverlay').addEventListener('click', e => { if (e.target.id === 'dlgOverlay') cerrarDialogo(false); });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && document.getElementById('dlgOverlay').classList.contains('open')) cerrarDialogo(false);
    });

    /* Compatibilidad con llamadas anteriores */
    function mostrarConfirm(o) {
        confirmar({ titulo: o.titulo ?? o.title, mensaje: escHtml(o.mensaje ?? o.msg ?? ''), tipo: o.tipo || 'danger',
                    icono: o.icono, textoOk: o.txtOk || 'Confirmar', onOk: o.onOk });
    }
    function cerrarConfirm() { cerrarDialogo(false); }

    /* ── Buscador global ── */
    (function () {
        const inp = document.getElementById('buscarInput'), caja = document.getElementById('buscarRes');
        if (!inp) return;
        const norm = t => String(t ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
        const resaltar = (t, q) => {
            const s = escHtml(t); if (!q) return s;
            const i = norm(t).indexOf(norm(q));
            return i < 0 ? s : escHtml(t.slice(0, i)) + '<mark>' + escHtml(t.slice(i, i + q.length)) + '</mark>' + escHtml(t.slice(i + q.length));
        };
        let items = [], act = -1, timer = null, ctrl = null, filtradas = 0;

        function filtrarTablas(q) {
            const nq = norm(q.trim()); let visibles = 0, total = 0;
            document.querySelectorAll('.sections-wrap table tbody tr').forEach(tr => {
                if (tr.querySelector('td[colspan]')) return;
                total++;
                const ok = !nq || norm(tr.textContent).includes(nq);
                tr.classList.toggle('fila-oculta', !ok);
                if (ok) visibles++;
            });
            filtradas = nq && total ? visibles : -1;
        }

        function pintar(lista, q) {
            items = lista; act = lista.length ? 0 : -1;
            let html = filtradas >= 0 ? `<div class="sr-filtro"><i class="fa-solid fa-filter"></i> ${filtradas} fila(s) coinciden en esta página</div>` : '';
            let grupo = '';
            lista.forEach((r, i) => {
                if (r.grupo !== grupo) { grupo = r.grupo; html += `<div class="sr-grupo">${escHtml(grupo)}</div>`; }
                html += `<a class="sr-item${i === 0 ? ' act' : ''}" href="${escHtml(r.url)}" data-i="${i}" role="option">
                    <i class="fa-solid ${escHtml(r.icono)}"></i><div><b>${resaltar(r.titulo, q)}</b><small>${resaltar(r.detalle, q)}</small></div></a>`;
            });
            if (!lista.length) html += `<div class="sr-vacio">Sin resultados para “${escHtml(q)}”</div>`;
            caja.innerHTML = html; caja.classList.add('open');
            caja.querySelectorAll('.sr-item').forEach(a => a.addEventListener('mouseenter', () => marcar(+a.dataset.i)));
        }
        function marcar(i) {
            act = i;
            caja.querySelectorAll('.sr-item').forEach(a => a.classList.toggle('act', +a.dataset.i === i));
            const el = caja.querySelector('.sr-item.act'); if (el) el.scrollIntoView({ block: 'nearest' });
        }
        async function buscar() {
            const q = inp.value.trim();
            filtrarTablas(q);
            if (ctrl) ctrl.abort(); ctrl = new AbortController();
            try {
                const r = await fetch('index.php?menu=buscar&q=' + encodeURIComponent(q), { signal: ctrl.signal, credentials: 'same-origin' });
                const j = await r.json();
                if (document.activeElement === inp) pintar(j.resultados || [], q);
            } catch (e) { if (e.name !== 'AbortError') caja.classList.remove('open'); }
        }

        inp.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(buscar, 180); });
        inp.addEventListener('focus', buscar);
        inp.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); marcar((act + 1) % items.length); }
            else if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); marcar((act - 1 + items.length) % items.length); }
            else if (e.key === 'Enter') { e.preventDefault(); if (items[act]) location.href = items[act].url; }
            else if (e.key === 'Escape') { caja.classList.remove('open'); inp.blur(); }
        });
        document.addEventListener('click', e => { if (!e.target.closest('#buscador')) caja.classList.remove('open'); });
        document.addEventListener('keydown', e => {
            const escribiendo = /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
            if ((e.key === '/' && !escribiendo) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) { e.preventDefault(); inp.focus(); inp.select(); }
        });

        const q0 = new URLSearchParams(location.search).get('q');
        if (q0) { inp.value = q0; window.addEventListener('load', () => filtrarTablas(q0)); }
    })();
</script>
</body>
</html>