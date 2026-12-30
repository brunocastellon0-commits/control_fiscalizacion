<style>
    @page {
        margin: 14mm 14mm 14mm 14mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 9.5px;
        line-height: 1.35;
        color: #1f2937;
        margin: 0;
        padding: 0;
    }

    .doc-contenido {
        padding-bottom: 56mm;
    }

    .doc-encabezado {
        width: 100%;
        border-bottom: 2px solid #0f4c3a;
        padding-bottom: 6px;
        margin-bottom: 8px;
    }

    .doc-encabezado-tabla {
        width: 100%;
        border-collapse: collapse;
    }

    .doc-encabezado-tabla td {
        vertical-align: middle;
    }

    .doc-logo-celda {
        width: 245px;
        padding-right: 12px;
        vertical-align: top;
    }

    .doc-logo {
        width: 230px;
        display: block;
    }

    .doc-institucion {
        font-size: 12px;
        font-weight: bold;
        color: #0f4c3a;
        letter-spacing: 0.5px;
    }

    .doc-unidad {
        font-size: 9px;
        color: #374151;
        margin-top: 1px;
    }

    .doc-sistema {
        font-size: 7px;
        color: #6b7280;
        margin-top: 1px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .doc-marca {
        width: 118px;
        text-align: right;
        vertical-align: middle;
    }

    .doc-marca-etiqueta {
        font-size: 7px;
        font-weight: bold;
        color: #0f4c3a;
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .doc-marca-tipo {
        font-size: 7px;
        color: #6b7280;
        margin-top: 2px;
        line-height: 1.25;
    }

    .doc-titulo {
        background: #0f4c3a;
        color: #ffffff;
        text-align: center;
        font-size: 14px;
        font-weight: bold;
        letter-spacing: 0.9px;
        text-transform: uppercase;
        padding: 7px 10px;
        margin-top: 9px;
    }

    .doc-identificador {
        background: #e8f0ec;
        border: 1px solid #b7c9bf;
        border-top: none;
    }

    .doc-identificador-tabla {
        width: 100%;
        border-collapse: collapse;
    }

    .doc-identificador-tabla td {
        vertical-align: middle;
        padding: 5px 8px;
        border-left: 1px solid #c9d8d0;
    }

    .doc-identificador-tabla td.doc-identificador-codigo {
        border-left: none;
        width: 42%;
    }

    .doc-identificador-tabla td.doc-identificador-tipo {
        width: 35%;
    }

    .doc-identificador-tabla td.doc-identificador-fecha {
        width: 23%;
        text-align: right;
    }

    .doc-identificador-etiqueta {
        display: block;
        font-size: 6.5px;
        font-weight: bold;
        color: #4b5563;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 1px;
    }

    .doc-identificador-codigo {
        font-family: "DejaVu Sans Mono", monospace;
        font-size: 12px;
        font-weight: bold;
        color: #0f4c3a;
        letter-spacing: 0.4px;
    }

    .doc-identificador-valor {
        font-size: 8px;
        font-weight: bold;
        color: #1f2937;
    }

    .doc-identificador-fecha .doc-identificador-valor {
        font-weight: normal;
        color: #374151;
    }

    .doc-seccion {
        font-size: 9px;
        font-weight: bold;
        color: #0f4c3a;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        border-bottom: 1.5px solid #0f4c3a;
        padding-bottom: 2px;
        margin: 12px 0 5px 0;
    }

    table.doc-datos {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }

    table.doc-datos th {
        width: 28%;
        text-align: left;
        background: #f3f6f4;
        border: 1px solid #cbd5e1;
        padding: 4px 7px;
        font-size: 8px;
        font-weight: bold;
        color: #374151;
    }

    table.doc-datos td {
        border: 1px solid #cbd5e1;
        padding: 4px 7px;
        font-size: 9px;
        color: #111827;
        vertical-align: top;
    }

    table.doc-partes {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }

    table.doc-partes th {
        background: #0f4c3a;
        color: #ffffff;
        font-size: 8px;
        text-align: left;
        padding: 4px 6px;
        border: 1px solid #0f4c3a;
    }

    table.doc-partes td {
        border: 1px solid #cbd5e1;
        padding: 4px 6px;
        vertical-align: top;
        font-size: 8.5px;
        color: #111827;
    }

    table.doc-partes tbody tr:nth-child(even) td {
        background: #f8faf9;
    }

    .doc-sin-registro {
        padding: 5px 8px;
        border: 1px dashed #a7b8ae;
        background: #f8faf9;
        color: #6b7280;
        font-size: 8.5px;
        margin-bottom: 8px;
    }

    .doc-texto {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        padding: 6px 8px;
        min-height: 34px;
        margin: 0;
        font-size: 9px;
        color: #111827;
    }

    .doc-destacado {
        border: 1px solid #0f4c3a;
        border-left: 4px solid #0f4c3a;
        background: #e8f0ec;
        padding: 8px 10px;
        margin-bottom: 8px;
    }

    .doc-destacado .doc-nombre {
        font-size: 12px;
        font-weight: bold;
        color: #0f4c3a;
    }

    .doc-destacado .doc-rol {
        font-size: 8.5px;
        color: #374151;
        margin-top: 2px;
    }

    .doc-nota {
        margin-top: 10px;
        padding: 6px 8px;
        background: #f8faf9;
        border: 1px solid #e5e7eb;
        font-size: 7px;
        color: #6b7280;
    }

    .doc-pie {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        border-top: 1.5px solid #0f4c3a;
        padding-top: 5px;
    }

    .doc-pie-tabla {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .doc-pie-tabla td {
        vertical-align: middle;
    }

    .doc-pie-qr {
        width: 125px;
        padding: 0;
    }

    .doc-pie-qr img {
        display: block;
        width: 125px;
        height: 125px;
    }

    .doc-pie-texto {
        padding-left: 0;
        padding-right: 10px;
    }

    .doc-pie-titulo {
        font-size: 9px;
        font-weight: bold;
        color: #0f4c3a;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .doc-pie-descripcion {
        font-size: 7.5px;
        color: #4b5563;
        margin-top: 1px;
        line-height: 1.25;
    }

    .doc-pie-url {
        font-size: 6.8px;
        color: #6b7280;
        margin-top: 2px;
        line-height: 1.2;
        word-break: break-all;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .doc-pie-tipo {
        width: 145px;
        text-align: right;
        vertical-align: middle;
    }

    .doc-pie-tipo strong {
        display: block;
        font-size: 8px;
        color: #0f4c3a;
        line-height: 1.25;
    }

    .doc-pie-tipo span {
        display: block;
        font-size: 7px;
        color: #6b7280;
        margin-top: 2px;
        line-height: 1.2;
    }
</style>
