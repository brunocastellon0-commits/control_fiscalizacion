<header class="doc-encabezado">
    <table class="doc-encabezado-tabla">
        <tr>
            <td class="doc-logo-celda">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Consejo de la Magistratura" class="doc-logo">
                @endif
            </td>
            <td class="doc-institucional">
                <div class="doc-institucion">{{ $institucion }}</div>
                <div class="doc-unidad">{{ $unidad }}</div>
                <div class="doc-sistema">{{ $sistema }}</div>
            </td>
            <td class="doc-marca">
                <div class="doc-marca-etiqueta">Documento oficial</div>
                <div class="doc-marca-tipo">Emitido por el sistema institucional</div>
            </td>
        </tr>
    </table>

    <div class="doc-titulo">{{ $tituloDocumento }}</div>

    <div class="doc-identificador">
        <table class="doc-identificador-tabla">
            <tr>
                <td class="doc-identificador-codigo">
                    <span class="doc-identificador-etiqueta">NURED</span>
                    {{ $codigoDocumento }}
                </td>
                <td class="doc-identificador-tipo">
                    <span class="doc-identificador-etiqueta">Tipo de documento</span>
                    <span class="doc-identificador-valor">{{ $etiquetaTipoDocumento }}</span>
                </td>
                <td class="doc-identificador-fecha">
                    <span class="doc-identificador-etiqueta">Fecha del documento</span>
                    <span class="doc-identificador-valor">{{ $fechaDocumento->format('d/m/Y H:i') }}</span>
                </td>
            </tr>
        </table>
    </div>
</header>
