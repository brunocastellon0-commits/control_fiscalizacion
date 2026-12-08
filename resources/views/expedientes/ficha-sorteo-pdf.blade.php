<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Asignación por sorteo — {{ $expediente->nured_code }}</title>

    @include('expedientes.documento-pdf.estilos')
</head>
<body>
    <main class="doc-contenido">
        @include('expedientes.documento-pdf.encabezado', [
            'tituloDocumento' => 'FICHA DE ASIGNACIÓN POR SORTEO',
            'codigoDocumento' => $expediente->nured_code,
            'logo' => $logo ?? null,
            'institucion' => $institucion ?? 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => $unidad ?? 'Unidad de Control y Fiscalización',
            'sistema' => $sistema ?? 'Sistema de Control y Fiscalización',
            'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Ficha de asignación por sorteo',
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
                <th>Hora de ingreso</th>
                <td>{{ $expediente->fecha_ingreso?->format('H:i') ?? 'Sin registro' }}</td>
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
                <td>{{ $naturalezas[$expediente->naturaleza] ?? $expediente->naturaleza }}</td>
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

        <div class="doc-seccion">Funcionario asignado</div>

        <div class="doc-destacado">
            <div class="doc-nombre">{{ trim(($ganador->nombres ?? '').' '.($ganador->apellidos ?? '')) }}</div>
            <div class="doc-rol">{{ $ganador->rol?->nombre ?? 'Rol no disponible' }}</div>
        </div>

        <div class="doc-seccion">Detalle del sorteo</div>

        <table class="doc-datos">
            <tr>
                <th>Fecha del sorteo</th>
                <td>{{ $actuado->fecha_hora?->format('d/m/Y') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Hora del sorteo</th>
                <td>{{ $actuado->fecha_hora?->format('H:i') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Ejecutado por</th>
                <td>{{ trim(($encargada->nombres ?? '').' '.($encargada->apellidos ?? '')) }}</td>
            </tr>
            <tr>
                <th>Actuado de sorteo</th>
                <td>{{ $actuado->tipoActuado?->nombre ?? 'Sorteo inicial' }} — N.º {{ $actuado->id }}</td>
            </tr>
        </table>

        <div class="doc-seccion">Descripción del sorteo</div>
        <p class="doc-texto">{{ $descripcion ?: 'Sorteo probabilístico inicial.' }}</p>

        <div class="doc-nota">
            Constancia informativa de la asignación producida por el sorteo. No sustituye al actuado de sorteo.
        </div>
    </main>

    @include('expedientes.documento-pdf.pie', [
        'qr' => $qr ?? null,
        'urlVerificacion' => $urlVerificacion ?? '',
        'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Ficha de asignación por sorteo',
    ])
</body>
</html>
