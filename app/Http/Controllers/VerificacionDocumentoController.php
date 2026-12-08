<?php

namespace App\Http\Controllers;

use App\Models\Expediente;
use App\Services\DocumentoPdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Verificación pública de las constancias impresas.
 *
 * La ruta exige una firma válida y solo expone el NURED, el tipo de documento
 * y su fecha de emisión; nunca nombres, documentos de identidad ni el resumen
 * de los hechos.
 */
class VerificacionDocumentoController extends Controller
{
    public function __construct(
        protected DocumentoPdfService $documentoPdf,
    ) {}

    public function __invoke(string $nured, string $tipo): View|Response
    {
        if (! in_array($tipo, [
            DocumentoPdfService::TIPO_BOLETA_APERTURA,
            DocumentoPdfService::TIPO_FICHA_SORTEO,
        ], true)) {
            abort(404);
        }

        $etiquetaTipo = $this->documentoPdf->etiquetaTipoDocumento($tipo);

        $expediente = Expediente::where('nured_code', $nured)->first();

        if ($expediente === null) {
            return response()->view('expedientes.documento-verificacion', [
                'disponible' => false,
                'nured' => $nured,
                'etiquetaTipo' => $etiquetaTipo,
                'fechaEmision' => null,
            ], 404);
        }

        $fechaEmision = $tipo === DocumentoPdfService::TIPO_BOLETA_APERTURA
            ? $expediente->fecha_ingreso
            : $expediente->actuados()
                ->whereHas('tipoActuado', fn ($query) => $query->where('codigo', 'ACT_SORTEO_INICIAL'))
                ->latest('id')
                ->first()?->fecha_hora;

        return view('expedientes.documento-verificacion', [
            'disponible' => true,
            'nured' => $expediente->nured_code,
            'etiquetaTipo' => $etiquetaTipo,
            'fechaEmision' => $fechaEmision ?? $expediente->fecha_ingreso,
        ]);
    }
}
