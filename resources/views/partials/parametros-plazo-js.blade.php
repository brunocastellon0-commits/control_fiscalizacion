<script>
window.parametrosPlazoFactory = function (opciones = {}) {
    const params = new URLSearchParams(window.location.search);
    const opts = opciones || {};

    return {
        reglamentoId: opts.reglamentoId != null ? String(opts.reglamentoId) : (params.get('reglamento_id') || ''),
        reglamentos: [],
        items: [],
        tiposPlazo: [],
        subtiposPorTipo: {},
        modosCalculo: ['DIAS_HABILES', 'FECHA_MPA'],
        cargando: false,
        error: null,
        modal: false,
        guardando: false,
        _snapshot: null,
        congelado: opts.congelado ?? null,
        form: { id: null, tipo_plazo: null, subtipo: '', modo_calculo: 'DIAS_HABILES', dias_habiles: 1, activo: true },
        get reglamentoCongelado() {
            if (this.congelado !== null) {
                return !!this.congelado;
            }
            const r = this.reglamentos.find(x => String(x.id) === String(this.reglamentoId));
            return !!(r && r.esta_congelado);
        },
        get subtiposDisponibles() { return this.subtiposPorTipo[this.form.tipo_plazo] || []; },
        get tiposConSubtipos() { return Object.keys(this.subtiposPorTipo).filter(c => (this.subtiposPorTipo[c] || []).length > 0).map(c => this.nombreTipo(c)); },
        nombreTipo(codigo) { const t = this.tiposPlazo.find(x => x.codigo === codigo); return t ? t.nombre : codigo; },
        etiquetaModo(modo) { return modo === 'FECHA_MPA' ? 'Fecha límite del MPA' : 'Días hábiles'; },
        ayudaModo() {
            return this.form.modo_calculo === 'FECHA_MPA'
                ? 'No se calcula por días: la fecha límite la ingresa el usuario en el sistema al gestionar el expediente (MPA aprobado).'
                : 'La fecha límite se calcula automáticamente sumando los días hábiles y descontando los feriados.';
        },
        onTipoChange() { this.form.subtipo = ''; },
        onModoChange() {
            if (this.form.modo_calculo === 'FECHA_MPA') {
                this.form.dias_habiles = null;
            } else if (!this.form.dias_habiles) {
                this.form.dias_habiles = 1;
            }
        },
        cerrarModal(forzar = false) {
            if (this.guardando && !forzar) return;
            if (!forzar && !window.confirmarDescartar(this.form, this._snapshot)) return;
            this.modal = false;
            this.error = null;
        },
        notificarCambio() { window.dispatchEvent(new CustomEvent('parametros-plazo-cambiados')); },
        async init() {
            if (this.congelado === null) {
                await this.cargarReglamentos();
            }
            if (this.reglamentoId) {
                await this.cargar();
            }
        },
        async cargarReglamentos() {
            const { ok, data } = await window.apiFetch('/api/admin/reglamentos?per_page=200');
            if (ok) {
                this.reglamentos = data.data || [];
            }
        },
        async cargar() {
            if (!this.reglamentoId) { this.items = []; return; }
            this.cargando = true;
            this.error = null;
            try {
                const { ok, data } = await window.apiFetch(`/api/admin/parametros-plazo?reglamento_id=${this.reglamentoId}`);
                if (!ok) throw new Error(data?.message || 'Error');
                this.items = data.data || [];
                this.tiposPlazo = data.tipos_plazo || this.tiposPlazo;
                this.subtiposPorTipo = data.subtipos_por_tipo || {};
                this.modosCalculo = data.modos_calculo || this.modosCalculo;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.cargando = false;
            }
        },
        abrirCrear() {
            this.error = null;
            this.form = { id: null, tipo_plazo: this.tiposPlazo[0]?.codigo || null, subtipo: '', modo_calculo: 'DIAS_HABILES', dias_habiles: 1, activo: true };
            this._snapshot = window.snapshotFormulario(this.form);
            this.modal = true;
        },
        abrirEditar(p) {
            this.error = null;
            this.form = { id: p.id, tipo_plazo: p.tipo_plazo, subtipo: p.subtipo || '', modo_calculo: p.modo_calculo || 'DIAS_HABILES', dias_habiles: p.modo_calculo === 'FECHA_MPA' ? null : p.dias_habiles, activo: !!p.activo };
            this._snapshot = window.snapshotFormulario(this.form);
            this.modal = true;
        },
        async guardar() {
            this.error = null;
            this.guardando = true;
            try {
                const body = { ...this.form, reglamento_id: Number(this.reglamentoId), subtipo: this.form.subtipo || null, dias_habiles: this.form.modo_calculo === 'FECHA_MPA' ? null : (this.form.dias_habiles === '' ? null : Number(this.form.dias_habiles)) };
                const url = this.form.id ? `/api/admin/parametros-plazo/${this.form.id}` : '/api/admin/parametros-plazo';
                const { ok, data } = await window.apiFetch(url, { method: this.form.id ? 'PUT' : 'POST', body });
                if (!ok) throw new Error(data?.message || Object.values(data?.errors || {}).flat()[0] || 'Error');
                this._snapshot = window.snapshotFormulario(this.form);
                this.modal = false;
                this.error = null;
                if (window.apiToast) window.apiToast('exito', data.message || 'Guardado');
                await this.cargar();
                this.notificarCambio();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.guardando = false;
            }
        },
        async eliminar(p) {
            if (!confirm('¿Desactivar este parámetro?')) return;
            try {
                const { ok, data } = await window.apiFetch(`/api/admin/parametros-plazo/${p.id}`, { method: 'DELETE' });
                if (!ok) throw new Error(data?.message || 'Error');
                await this.cargar();
                this.notificarCambio();
            } catch (e) {
                this.error = e.message;
            }
        },
    };
};
</script>
