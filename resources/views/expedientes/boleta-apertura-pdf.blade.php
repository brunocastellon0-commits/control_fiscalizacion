<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recepción de causa — {{ $expediente->nured_code }}</title>

    @include('expedientes.documento-pdf.estilos')
</head>
<body>
    <main class="doc-contenido">
        @include('expedientes.documento-pdf.encabezado', [
            'tituloDocumento' => 'RECEPCIÓN DE CAUSA',
            'codigoDocumento' => $expediente->nured_code,
            'logo' => $logo ?? null,
            'institucion' => $institucion ?? 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => $unidad ?? 'Unidad de Control y Fiscalización',
            'sistema' => $sistema ?? 'Sistema de Control y Fiscalización',
            'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Recepción de causa',
            'fechaDocumento' => $fechaDocumento ?? $expediente->fecha_ingreso ?? now(),
        ])

        @php
            $denunciantes = $expediente->partesVigentes->where('tipo', 'DENUNCIANTE');
            $denunciados = $expediente->partesVigentes->where('tipo', 'DENUNCIADO');
        @endphp

        <div class="doc-seccion">Datos de recepción</div>

        <table class="doc-datos">
            <tr>
                <th>Fecha de recepción</th>
                <td>{{ $expediente->fecha_ingreso?->format('d/m/Y') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Hora de recepción</th>
                <td>{{ $expediente->fecha_ingreso?->format('H:i') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Registrado por</th>
                <td>{{ trim(($expediente->creador?->nombres ?? '').' '.($expediente->creador?->apellidos ?? '')) ?: $generadoPor }}</td>
            </tr>
        </table>

        <div class="doc-seccion">Denunciantes</div>

        @if ($denunciantes->isEmpty())
            <div class="doc-sin-registro">Sin denunciantes registrados.</div>
        @else
            <table class="doc-partes">
                <thead>
                    <tr>
                        <th style="width: 8%;">N.º</th>
                        <th>Nombre completo</th>
                        <th style="width: 20%;">Documento</th>
                        <th style="width: 26%;">Cargo / institución</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($denunciantes as $parte)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $parte->nombre_completo }}</td>
                            <td>{{ $parte->documento_identidad ?? '—' }}</td>
                            <td>{{ $parte->cargo_institucion ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="doc-seccion">Denunciados</div>

        @if ($denunciados->isEmpty())
            <div class="doc-sin-registro">Sin denunciados registrados.</div>
        @else
            <table class="doc-partes">
                <thead>
                    <tr>
                        <th style="width: 8%;">N.º</th>
                        <th>Nombre completo</th>
                        <th style="width: 20%;">Documento</th>
                        <th style="width: 26%;">Cargo / institución</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($denunciados as $parte)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $parte->nombre_completo }}</td>
                            <td>{{ $parte->documento_identidad ?? '—' }}</td>
                            <td>{{ $parte->cargo_institucion ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="doc-seccion">Resumen de los hechos</div>
        <p class="doc-texto">{{ $expediente->resumen_hechos ?: 'Sin resumen registrado.' }}</p>

        <div class="doc-nota">
            Constancia informativa de recepción. No sustituye a los actuados procesales del expediente.
        </div>
    </main>

    @include('expedientes.documento-pdf.pie', [
        'qr' => $qr ?? null,
        'urlVerificacion' => $urlVerificacion ?? '',
        'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Recepción de causa',
    ])
</body>
</html>
