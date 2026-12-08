<footer class="doc-pie">
    <table class="doc-pie-tabla">
        <tr>
            <td class="doc-pie-qr">
                @if ($qr)
                    <img src="{{ $qr }}" alt="Código QR de verificación">
                @endif
            </td>
            <td class="doc-pie-texto">
                <div class="doc-pie-titulo">Verificación de autenticidad</div>
                <div class="doc-pie-descripcion">
                    Escanee el código QR o ingrese a la siguiente dirección para confirmar que este documento fue emitido por el sistema.
                </div>
                <div class="doc-pie-url">{{ $urlVerificacion }}</div>
            </td>
            <td class="doc-pie-tipo">
                <strong>{{ $etiquetaTipoDocumento }}</strong>
                <span>Documento generado por el sistema</span>
            </td>
        </tr>
    </table>
</footer>
