<footer class="doc-pie">
    <table class="doc-pie-tabla">
        <tr>
            @if ($qr)
                <td class="doc-pie-qr">
                    <img src="{{ $qr }}" alt="Código QR de verificación">
                </td>
                <td class="doc-pie-texto">
                    <div class="doc-pie-titulo">Verificación de autenticidad</div>
                    <div class="doc-pie-descripcion">
                        Escanee el código QR o ingrese a la siguiente dirección para confirmar que este documento fue emitido por el sistema.
                    </div>
                    <div class="doc-pie-url"><a href="{{ $urlVerificacion }}" style="color: inherit; text-decoration: none;">{{ $urlVerificacion }}</a></div>
                </td>
            @else
                <td class="doc-pie-texto" style="padding-left: 0;">
                    <div class="doc-pie-titulo">Documento institucional</div>
                    <div class="doc-pie-descripcion">Documento generado por el sistema institucional.</div>
                </td>
            @endif
            <td class="doc-pie-tipo">
                <strong>{{ $etiquetaTipoDocumento }}</strong>
                <span>Documento generado por el sistema</span>
            </td>
        </tr>
    </table>
</footer>
