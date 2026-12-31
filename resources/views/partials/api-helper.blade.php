<script>
    // apiFetch: cliente HTTP con sesión stateful (cookies HttpOnly + CSRF).
    // Adjunta la cookie XSRF-TOKEN y lanza/alimenta el sistema de toasts.
    window.apiFetch = async function (url, options = {}) {
        const opts = options || {};
        const method = (opts.method || 'GET').toUpperCase();
        const headers = opts.headers || {};

        headers['Accept'] = 'application/json';

        if (opts.body && !(opts.body instanceof FormData) && method !== 'GET' && method !== 'HEAD') {
            headers['Content-Type'] = 'application/json';
        }

        if (method !== 'GET' && method !== 'HEAD') {
            const xsrf = document.cookie
                .split('; ')
                .find(row => row.startsWith('XSRF-TOKEN='));
            if (xsrf) {
                headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf.split('=')[1]);
            }
        }

        let body = opts.body;
        if (body && !(body instanceof FormData) && typeof body !== 'string') {
            body = JSON.stringify(body);
        }

        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers,
            body: method === 'GET' || method === 'HEAD' ? undefined : body,
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 401) {
            window.location.href = '/login';
            throw new Error('Sesión expirada. Inicie sesión nuevamente.');
        }

        return { ok: response.ok, status: response.status, data };
    };

    // apiToast: muestra notificaciones temporales (éxito, error, validación).
    window.apiToast = function (tipo, mensaje, errores = null) {
        const detalle = errores
            ? Object.values(errores).flat().map(e => `• ${e}`).join('\n')
            : null;
        window.dispatchEvent(new CustomEvent('toast', {
            detail: { tipo, mensaje, detalle },
        }));
    };

    // snapshotFormulario / confirmarDescartar: protegen los modales frente a cierres accidentales.
    window.snapshotFormulario = function (form) {
        const normalizar = (valor) => {
            if (valor === null || valor === undefined) {
                return '';
            }
            if (typeof valor === 'object') {
                return JSON.stringify(valor);
            }
            return String(valor);
        };
        return JSON.stringify(Object.fromEntries(
            Object.entries(form || {}).map(([clave, valor]) => [clave, normalizar(valor)])
        ));
    };

    window.confirmarDescartar = function (form, snapshot, adicionalCambio = false) {
        if (adicionalCambio || window.snapshotFormulario(form) !== snapshot) {
            return window.confirm('Hay cambios sin guardar. ¿Descartarlos?');
        }
        return true;
    };

    // imprimirPdf: abre el documento en una nueva ventana y dispara la
    // impresi?n ah? para conservar el HTML/estilos originales (logo, QR, colores).
    window.imprimirPdf = async function ({ url, titulo = 'Documento PDF', alCerrar = null } = {}) {
        if (!url) {
            window.apiToast('error', 'El documento PDF no est? disponible.');
            return;
        }

        const destino = new URL(url, window.location.href);
        const separador = destino.search ? '&' : '?';
        const ruta = destino.pathname + destino.search + separador + 'impresion=1';

        const ventana = window.open(ruta, '_blank');

        if (!ventana) {
            window.apiToast('error', 'No se pudo abrir la ventana de impresi?n. Permita las ventanas emergentes e intente nuevamente.');
            return;
        }

        const notificarCierre = () => {
            if (typeof alCerrar === 'function') {
                alCerrar();
            }
        };

        try {
            ventana.addEventListener('afterprint', notificarCierre, { once: true });
        } catch (e) {
            // Si el navegador no permite escuchar el evento, igual se imprimi?.
        }

        ventana.addEventListener('load', () => {
            try {
                ventana.focus();
                ventana.print();
            } catch (e) {
                window.apiToast('error', 'El documento se abri?, pero no se pudo iniciar la impresi?n autom?ticamente.');
            }
        }, { once: true });
    };
</script>