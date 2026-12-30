<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }} - {{ $expediente->nured_code }}</title>

    @include('expedientes.documento-pdf.estilos')
</head>
<body>
    <main class="doc-contenido">
        @include('expedientes.documento-pdf.encabezado', [
            'tituloDocumento' => mb_strtoupper($titulo),
            'codigoDocumento' => $expediente->nured_code,
            'logo' => $logo ?? null,
            'institucion' => $institucion ?? 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => $unidad ?? 'Unidad de Control y Fiscalización',
            'sistema' => $sistema ?? 'Sistema de Control y Fiscalización',
            'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? $titulo,
            'fechaDocumento' => $fechaDocumento ?? now(),
        ])

        <div class="doc-seccion">Datos del aviso</div>
        <table class="doc-datos">
            <tr>
                <th>Fecha de emisión</th>
                <td>{{ $fechaEmision ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Estado del expediente</th>
                <td>{{ $estado ?? 'Sin registro' }}</td>
            </tr>
            @if (! empty($fechaLimite))
                <tr>
                    <th>Fecha límite</th>
                    <td>{{ $fechaLimite }}</td>
                </tr>
            @endif
        </table>

        <div class="doc-seccion">Detalle</div>
        <p class="doc-texto">{{ $detalle }}</p>

        @if (count($requisitos) > 0)
            <div class="doc-seccion">Requisitos observados</div>
            <table class="doc-partes">
                <thead>
                    <tr>
                        <th style="width: 8%;">N.º</th>
                        <th>Requisito</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requisitos as $index => $requisito)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $requisito }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>

    @include('expedientes.documento-pdf.pie', [
        'qr' => $qr ?? null,
        'urlVerificacion' => $urlVerificacion ?? '',
        'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? $titulo,
    ])
</body>
</html>
