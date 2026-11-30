<?php

namespace App\Http\Resources;

use App\Models\Expediente;
use App\Models\TransferenciaUnidad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpedienteUnidadResource extends JsonResource
{
    /**
     * Fila de la bandeja de entrada y detalle de solo lectura de una
     * unidad externa. No expone adjuntos, actuados, plazos ni acciones de
     * escritura: la unidad consulta lo que se le remitió. Las
     * `transferencias` llegan ya filtradas a la unidad del usuario.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Expediente $expediente */
        $expediente = $this->resource;

        return [
            'id' => $expediente->id,
            'nurej_code' => $expediente->nurej_code,
            'via' => $expediente->via,
            'numero_hoja_ruta' => $expediente->numero_hoja_ruta,
            'naturaleza' => $expediente->naturaleza,
            'fecha_ingreso' => $expediente->fecha_ingreso?->format('Y-m-d H:i:s'),
            'resumen_hechos' => $expediente->resumen_hechos,
            'reglamento' => $this->whenLoaded('reglamento', fn () => $expediente->reglamento ? [
                'id' => $expediente->reglamento->id,
                'codigo' => $expediente->reglamento->codigo,
                'nombre' => $expediente->reglamento->nombre,
            ] : null),
            'estado_actual' => $this->whenLoaded('estadoActual', fn () => $expediente->estadoActual ? [
                'id' => $expediente->estadoActual->id,
                'codigo' => $expediente->estadoActual->codigo,
                'nombre' => $expediente->estadoActual->nombre,
                'es_final' => (bool) $expediente->estadoActual->es_final,
            ] : null),
            'transferencias' => $this->whenLoaded('transferenciasUnidad', fn () => $expediente->transferenciasUnidad
                ->map(fn (TransferenciaUnidad $transferencia) => [
                    'id' => $transferencia->id,
                    'tipo' => $transferencia->tipo,
                    'fecha' => $transferencia->fecha?->format('Y-m-d H:i:s'),
                    'motivo' => $transferencia->motivo,
                ])
                ->values()),
        ];
    }
}
