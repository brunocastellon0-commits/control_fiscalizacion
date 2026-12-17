<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación de documento — {{ $nured }}</title>

    <style>
        :root {
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #eef3f0;
            color: #1f2937;
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            line-height: 1.5;
        }

        .pagina {
            width: 100%;
            max-width: 760px;
            margin: 0 auto;
            padding: 34px 20px 28px;
        }

        .marca {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 22px;
        }

        .marca-logo {
            width: 185px;
            height: auto;
            flex: 0 0 auto;
        }

        .marca-institucion {
            color: #0f4c3a;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .marca-unidad {
            color: #4b5563;
            font-size: 12px;
            margin-top: 2px;
        }

        .tarjeta {
            background: #ffffff;
            border: 1px solid #d7e2dc;
            border-radius: 14px;
            box-shadow: 0 16px 40px rgba(15, 76, 58, 0.08);
            overflow: hidden;
        }

        .estado {
            display: flex;
            gap: 14px;
            align-items: flex-start;
            padding: 22px 24px;
        }

        .estado-ok {
            background: #e8f0ec;
            border-bottom: 1px solid #c9d8d0;
        }

        .estado-no-disponible {
            background: #fef3c7;
            border-bottom: 1px solid #fde68a;
        }

        .estado-icono {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            background: #0f4c3a;
        }

        .estado-no-disponible .estado-icono {
            background: #b45309;
        }

        .estado h1 {
            margin: 0;
            color: #0f4c3a;
            font-size: 21px;
            line-height: 1.25;
        }

        .estado-no-disponible h1 {
            color: #92400e;
        }

        .estado p {
            margin: 4px 0 0;
            color: #4b5563;
            font-size: 13.5px;
        }

        .contenido {
            padding: 22px 24px 24px;
        }

        .datos {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d7e2dc;
            border-radius: 10px;
            overflow: hidden;
        }

        .datos tr + tr {
            border-top: 1px solid #e5ebe7;
        }

        .datos th {
            width: 34%;
            padding: 12px 14px;
            text-align: left;
            vertical-align: top;
            background: #f8faf9;
            color: #4b5563;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .datos td {
            padding: 12px 14px;
            color: #111827;
            font-size: 14px;
            font-weight: 600;
            vertical-align: top;
        }

        .datos .nured {
            color: #0f4c3a;
            font-family: "Cascadia Mono", Consolas, monospace;
            font-size: 15px;
            letter-spacing: 0.4px;
        }

        .privacidad {
            margin: 18px 0 0;
            padding: 12px 14px;
            background: #f8faf9;
            border: 1px solid #e5ebe7;
            border-radius: 9px;
            color: #6b7280;
            font-size: 11.5px;
        }

        .pie {
            margin-top: 18px;
            text-align: center;
            color: #6b7280;
            font-size: 11px;
        }

        @media (max-width: 560px) {
            .pagina {
                padding: 22px 14px;
            }

            .marca {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }

            .marca-logo {
                width: 165px;
            }

            .estado,
            .contenido {
                padding-left: 17px;
                padding-right: 17px;
            }

            .datos th,
            .datos td {
                display: block;
                width: 100%;
            }

            .datos th {
                padding-bottom: 4px;
            }

            .datos td {
                padding-top: 0;
            }
        }
    </style>
</head>
<body>
    <main class="pagina">
        <header class="marca">
            <img src="{{ asset('images/logo-login.png') }}" alt="Consejo de la Magistratura" class="marca-logo">
            <div>
                <div class="marca-institucion">CONSEJO DE LA MAGISTRATURA</div>
                <div class="marca-unidad">Unidad de Control y Fiscalización</div>
            </div>
        </header>

        <section class="tarjeta">
            @if ($disponible)
                <div class="estado estado-ok">
                    <div class="estado-icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6L9 17l-5-5"/>
                        </svg>
                    </div>
                    <div>
                        <h1>Documento verificado</h1>
                        <p>La firma del enlace es válida y corresponde a un documento emitido por el sistema.</p>
                    </div>
                </div>

                <div class="contenido">
                    <table class="datos">
                        <tr>
                            <th>NURED</th>
                            <td class="nured">{{ $nured }}</td>
                        </tr>
                        <tr>
                            <th>Tipo de documento</th>
                            <td>{{ $etiquetaTipo }}</td>
                        </tr>
                        <tr>
                            <th>Fecha de emisión</th>
                            <td>{{ $fechaEmision?->format('d/m/Y H:i') ?? 'Sin registro' }}</td>
                        </tr>
                        <tr>
                            <th>Estado del trámite</th>
                            <td>{{ $estadoTramite ?? 'En trámite' }}</td>
                        </tr>
                    </table>

                    <p class="privacidad">
                        Esta página solo muestra datos de identificación del documento y el estado general del trámite. No expone información personal del expediente.
                    </p>
                </div>
            @else
                <div class="estado estado-no-disponible">
                    <div class="estado-icono" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4"/>
                            <path d="M12 17h.01"/>
                            <path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h1>Documento no disponible</h1>
                        <p>No se encontró un documento asociado a este código.</p>
                    </div>
                </div>

                <div class="contenido">
                    <table class="datos">
                        <tr>
                            <th>NURED</th>
                            <td class="nured">{{ $nured }}</td>
                        </tr>
                        <tr>
                            <th>Tipo de documento</th>
                            <td>{{ $etiquetaTipo }}</td>
                        </tr>
                    </table>

                    <p class="privacidad">
                        Verifique que el código QR haya sido escaneado desde un documento oficial. Esta página no expone información personal del expediente.
                    </p>
                </div>
            @endif
        </section>

        <footer class="pie">
            Consejo de la Magistratura — Unidad de Control y Fiscalización
        </footer>
    </main>
</body>
</html>
