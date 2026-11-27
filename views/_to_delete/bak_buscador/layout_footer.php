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
</script>
</body>
</html>