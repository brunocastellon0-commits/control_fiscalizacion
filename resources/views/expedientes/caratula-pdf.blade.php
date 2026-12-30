<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Carátula oficial - {{ $expediente->nured_code }}</title>

    @include('expedientes.documento-pdf.estilos')

    <style>
        .marca-agua {
            position: fixed;
            top: 40%;
            left: 8%;
            width: 84%;
            text-align: center;
            font-size: 44px;
            font-weight: bold;
            color: #1b5e20;
            opacity: 0.06;
            transform: rotate(-32deg);
            z-index: -1;
        }

        table.sello-contenedor {
            margin-top: 18px;
            width: 100%;
            border-collapse: collapse;
        }

        table.sello-contenedor td {
            vertical-align: bottom;
        }

        .sello {
            width: 240px;
            border: 2px dashed #1b5e20;
            padding: 8px;
            text-align: center;
            color: #1b5e20;
        }

        .sello .titulo-sello {
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.8px;
        }

        .sello .hash {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8px;
            word-break: break-all;
            margin: 4px 0;
            color: #14532d;
        }

        .sello .leyenda {
            font-size: 6.5px;
            color: #4b5563;
            line-height: 1.25;
        }

        .firma {
            text-align: center;
            font-size: 8.5px;
            color: #374151;
        }

        .firma .linea {
            border-top: 1px solid #374151;
            width: 210px;
            margin: 28px auto 3px auto;
        }
    </style>
</head>
<body>
    <div class="marca-agua">CONSEJO DE LA MAGISTRATURA</div>

    <main class="doc-contenido">
        @include('expedientes.documento-pdf.encabezado', [
            'tituloDocumento' => 'CARÁTULA OFICIAL',
            'codigoDocumento' => $expediente->nured_code,
            'logo' => $logo ?? null,
            'institucion' => $institucion ?? 'CONSEJO DE LA MAGISTRATURA',
            'unidad' => $unidad ?? 'Unidad de Control y Fiscalización',
            'sistema' => $sistema ?? 'Sistema de Control y Fiscalización',
            'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Carátula oficial - Foja Cero',
            'fechaDocumento' => $fechaDocumento ?? $generadoEn ?? now(),
        ])

        <div class="doc-seccion">Identificación procesal</div>

        <table class="doc-datos">
            <tr>
                <th>NURED padre</th>
                <td>{{ $expediente->padre?->nured_code ?? 'Sin NURED padre' }}</td>
            </tr>
            <tr>
                <th>NURED derivados</th>
                <td>
                    @if ($expediente->hijos->isEmpty())
                        Sin derivaciones registradas
                    @else
                        {{ $expediente->hijos->pluck('nured_code')->implode(', ') }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>Fecha de ingreso</th>
                <td>{{ $expediente->fecha_ingreso?->format('d/m/Y H:i') ?? 'Sin registro' }}</td>
            </tr>
            <tr>
                <th>Origen de ingreso</th>
                <td>
                    @if ($expediente->via === \App\Models\Expediente::VIA_INGRESO_DISTRITAL)
                        Ingreso desde distrital
                    @elseif ($expediente->via === \App\Models\Expediente::VIA_INGRESO_VERBAL)
                        Ingreso verbal
                    @else
                        {{ $expediente->via }}
                    @endif
                </td>
            </tr>
            @if ($expediente->numero_hoja_ruta)
                <tr>
                    <th>Número de hoja de ruta</th>
                    <td>{{ $expediente->numero_hoja_ruta }}</td>
                </tr>
            @endif
            <tr>
                <th>Reglamento</th>
                <td>
                    {{ $expediente->reglamento?->codigo ?? 'Sin reglamento' }}
                    @if ($expediente->reglamento?->nombre)
                        - {{ $expediente->reglamento->nombre }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>Estado actual</th>
                <td>{{ $expediente->estadoActual?->nombre ?? 'Sin estado' }}</td>
            </tr>
            <tr>
                <th>Registrado por</th>
                <td>{{ trim(($expediente->creador?->nombres ?? '').' '.($expediente->creador?->apellidos ?? '')) ?: 'Sin registro' }}</td>
            </tr>
        </table>

        <div class="doc-seccion">Partes intervinientes</div>

        @if ($expediente->partesVigentes->isEmpty())
            <div class="doc-sin-registro">Sin partes vigentes registradas.</div>
        @else
            <table class="doc-partes">
                <thead>
                    <tr>
                        <th style="width: 20%;">Tipo</th>
                        <th>Nombre completo</th>
                        <th style="width: 22%;">Documento</th>
                        <th style="width: 24%;">Cargo / institución</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expediente->partesVigentes as $parte)
                        <tr>
                            <td>{{ $parte->tipo }}</td>
                            <td>{{ $parte->nombre_completo }}</td>
                            <td>{{ $parte->documento_identidad ?? '-' }}</td>
                            <td>{{ $parte->cargo_institucion ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="doc-seccion">Síntesis de los hechos</div>
        <p class="doc-texto">{{ $expediente->resumen_hechos ?: 'Sin síntesis registrada.' }}</p>

        <table class="sello-contenedor">
            <tr>
                <td>
                    <div class="sello">
                        <div class="titulo-sello">SELLO DE CUSTODIA</div>
                        <div class="hash">{{ $sello }}</div>
                        <div class="leyenda">
                            Huella SHA-256 de la identificación de la causa y del último
                            actuado registrado. Verificable contra la cadena de custodia.
                        </div>
                    </div>
                </td>
                <td>
                    <div class="firma">
                        <div class="linea"></div>
                        <div>{{ $generadoPor ?: 'Funcionario del sistema' }}</div>
                        <div style="font-size: 7.5px; color: #6b7280;">Documento generado por el sistema</div>
                    </div>
                </td>
            </tr>
        </table>
    </main>

    @include('expedientes.documento-pdf.pie', [
        'qr' => $qr ?? null,
        'urlVerificacion' => $urlVerificacion ?? '',
        'etiquetaTipoDocumento' => $etiquetaTipoDocumento ?? 'Carátula oficial',
    ])
</body>
</html>
