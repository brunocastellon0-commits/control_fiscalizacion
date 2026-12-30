<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Formato de rechazo — {{ $expediente->nured_code }}</title>

    @include('expedientes.documento-pdf.estilos')

    <style>
        table.doc-firmas {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
        }

        table.doc-firmas td {
            width: 50%;
            vertical-align: top;
            padding: 24px 10px 4px 0;
            font-size: 9px;
            color: #374151;
        }

        table.doc-firmas td small {
            display: block;
            margin-top: 3px;
            font-size: 7.5px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <main class="doc-contenido">
        @include('expedientes.documento-pdf.encabezado', [
            'tituloDocumento' => 'FORMATO DE RECHAZO',
            'codigoDocumento' => $expediente->nured_code,
            'logo' => $logo ?? null,
            'institucion' => $institucion ?? 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => $unidad ?? 'Unidad de Control y Fiscalización',
            'sistema' => $sistema ?? 'Sistema de Control y Fiscalización',
            'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Formato de rechazo',
            'fechaDocumento' => $fechaDocumento ?? $actuado->fecha_hora ?? now(),
        ])

        @php
            $origenes = [
                \App\Models\Expediente::VIA_INGRESO_VERBAL => 'Ingreso verbal',
                \App\Models\Expediente::VIA_INGRESO_DISTRITAL => 'Ingreso desde distrital',
            ];
            $naturalezas = ['JURISDICCIONAL' => 'Jurisdiccional', 'ADMINISTRATIVA' => 'Administrativa'];
        @endphp

        <div class="doc-seccion">Datos del expediente</div>

        <table class="doc-datos">
            <tr>
                <th>Fecha de ingreso</th>
                <td>{{ $expediente->fecha_ingreso?->format('d/m/Y') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Origen de ingreso</th>
                <td>{{ $origenes[$expediente->via] ?? $expediente->via }}</td>
            </tr>
            @if ($expediente->numero_hoja_ruta)
                <tr>
                    <th>Número de hoja de ruta</th>
                    <td>{{ $expediente->numero_hoja_ruta }}</td>
                </tr>
            @endif
            <tr>
                <th>Naturaleza</th>
                <td>{{ $naturalezas[$expediente->naturaleza] ?? $expediente->naturaleza ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Reglamento</th>
                <td>
                    {{ $expediente->reglamento?->codigo ?? 'Sin reglamento' }}
                    @if ($expediente->reglamento?->nombre)
                        — {{ $expediente->reglamento->nombre }}
                    @endif
                </td>
            </tr>
        </table>

        <div class="doc-seccion">Motivos del rechazo</div>
        @if ($esSubsanacion)
            <p class="doc-texto">{{ $motivo ?: 'Rechazo de la subsanación presentada por el interesado.' }}</p>
            @if ($requisitosSubsanacion->isNotEmpty())
                <table class="doc-partes" style="margin-top: 6px;">
                    <thead>
                        <tr>
                            <th style="width: 8%;">N.º</th>
                            <th>Requisito</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requisitosSubsanacion as $indice => $requisito)
                            <tr>
                                <td>{{ $indice + 1 }}</td>
                                <td>{{ $requisito->nombre ?? $requisito->codigo ?? 'Requisito #'.$requisito->id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @elseif ($faltantes->isEmpty())
            <div class="doc-sin-registro">Sin requisitos faltantes registrados.</div>
        @else
            <table class="doc-partes">
                <thead>
                    <tr>
                        <th style="width: 8%;">N.º</th>
                        <th>Requisito</th>
                        <th style="width: 25%;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($faltantes as $indice => $evaluacion)
                        <tr>
                            <td>{{ $indice + 1 }}</td>
                            <td>
                                {{ $evaluacion->requisito?->nombre
                                    ?? $evaluacion->requisito?->codigo
                                    ?? 'Requisito #'.$evaluacion->requisito_id }}
                            </td>
                            <td>No cumple</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($documentoAdjunto)
            <div class="doc-nota" style="margin-top: 6px;">
                El rechazo se sustenta en el documento adjunto que forma parte integrante del presente formato y en el cual constan los motivos y fundamentos de la decisión.
            </div>
        @endif

        <div class="doc-seccion">Plazo para impugnar</div>
        @if ($plazo)
            <table class="doc-datos">
                <tr>
                    <th>Fecha límite</th>
                    <td>{{ $plazo->fecha_limite?->format('d/m/Y') ?? 'Sin registro' }}</td>
                </tr>
                <tr>
                    <th>Días hábiles otorgados</th>
                    <td>{{ $plazo->dias_habiles_otorgados }}</td>
                </tr>
            </table>
            <div class="doc-nota">Plazo de 1 día hábil para remitir la impugnación (RN-08).</div>
        @else
            <div class="doc-sin-registro">Sin plazo de impugnación parametrizado para este reglamento.</div>
        @endif

        <div class="doc-seccion">Actuado emisor</div>
        <table class="doc-datos">
            <tr>
                <th>Fecha y hora</th>
                <td>{{ $actuado->fecha_hora?->format('d/m/Y H:i') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Tipo de actuado</th>
                <td>{{ $actuado->tipoActuado?->nombre ?? 'Acto de rechazo' }} — N.º {{ $actuado->id }}</td>
            </tr>
            <tr>
                <th>Emitido por</th>
                <td>
                    {{ trim(($actuado->usuario?->nombres ?? '').' '.($actuado->usuario?->apellidos ?? '')) ?: 'Sin registro' }}
                    @if ($actuado->usuario?->rol?->nombre)
                        — {{ $actuado->usuario->rol->nombre }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>Fecha de impresión</th>
                <td>{{ $generadoEn->format('d/m/Y H:i') }}</td>
            </tr>
        </table>

        <div class="doc-seccion">Verificación</div>
        <p class="doc-texto">Sello de verificación: <strong>{{ $sello }}</strong></p>

        <table class="doc-firmas">
            <tr>
                <td>
                    Entregado por: ___________________________________
                    <small>
                        {{ trim(($actuado->usuario?->nombres ?? '').' '.($actuado->usuario?->apellidos ?? '')) ?: 'Nombre del funcionario' }}
                    </small>
                </td>
                <td>
                    Recibido por: ___________________________________
                    <small>Documento de identidad: ______________________</small>
                </td>
            </tr>
        </table>
    </main>

    @include('expedientes.documento-pdf.pie', [
        'qr' => $qr ?? null,
        'urlVerificacion' => $urlVerificacion ?? '',
        'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Formato de rechazo',
    ])
</body>
</html>
