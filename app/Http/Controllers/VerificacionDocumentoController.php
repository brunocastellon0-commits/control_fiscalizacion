<?php

namespace App\Http\Controllers;

use App\Models\Expediente;
use App\Services\DocumentoPdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Verificación pública de las constancias impresas.
 *
 * La ruta exige una firma válida y solo expone datos de identificación del
 * documento y un estado general del trámite; nunca nombres, documentos de
 * identidad, resumen de los hechos ni información interna del expediente.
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

        $expediente = Expediente::query()
            ->select(['id', 'nured_code', 'fecha_ingreso', 'estado_actual_id'])
            ->with('estadoActual:id,codigo')
            ->where('nured_code', $nured)
            ->first();

        if ($expediente === null) {
            return response()->view('expedientes.documento-verificacion', [
                'disponible' => false,
                'nured' => $nured,
                'etiquetaTipo' => $etiquetaTipo,
                'fechaEmision' => null,
                'estadoTramite' => null,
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
            'estadoTramite' => $this->estadoPublico($expediente->estadoActual?->codigo),
        ]);
    }

    /**
     * Etiqueta pública y general del estado del trámite.
     *
     * Solo devuelve texto ciudadano; nunca códigos internos ni datos sensibles.
     */
    private function estadoPublico(?string $codigoEstado): string
    {
        return match ($codigoEstado) {
            'PENDIENTE_SORTEO' => 'Recepcionado en ventanilla',
            'EN_EVALUACION' => 'Pendiente de aprobación',
            'OBSERVADO', 'EN_SUBSANACION' => 'Observado',
            'ADMITIDO',
            'EN_PLANIFICACION',
            'PENDIENTE_VISTO_BUENO',
            'EN_EJECUCION',
            'PENDIENTE_APROBACION_AMPLIACION',
            'PENDIENTE_VISTO_BUENO_FINAL',
            'LISTO_PARA_REPARTO',
            'PENDIENTE_REMISION_TRANSPARENCIA',
            'REMITIDO_UNIDAD_EXTERNA' => 'Aprobado / en proceso',
            'RECHAZADO', 'EN_IMPUGNACION' => 'Rechazado',
            'CONCLUIDO',
            'CONCLUIDO_REMITIDO',
            'DERIVADO_TRANSPARENCIA',
            'ARCHIVO_DEFINITIVO',
            'ARCHIVO_POR_ABANDONO' => 'Proceso concluido / caso cerrado',
            default => 'En trámite',
        };
    }
}
