<?php

namespace App\Http\Resources;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\Expediente;
use App\Models\TransferenciaUnidad;
use App\Models\Usuario;
use App\Services\TransferenciaUnidadService;
use App\Services\TransparenciaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpedienteUnidadResource extends JsonResource
{
    /**
     * Fila de la bandeja de entrada y detalle de solo lectura de una
     * unidad externa. No expone el listado completo de actuados ni plazos:
     * solo lo necesario para comprender la derivación recibida (motivo,
     * documentos de respaldo y su historial), con el resumen CTR-10
     * reutilizado de TransparenciaService. Las `transferencias` llegan ya
     * filtradas a la unidad del usuario.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Expediente $expediente */
        $expediente = $this->resource;

        $transferencias = $expediente->relationLoaded('transferenciasUnidad')
            ? $expediente->transferenciasUnidad
            : collect();

        $remision = $transferencias->first(
            fn (TransferenciaUnidad $transferencia): bool => $transferencia->tipo === TransferenciaUnidadService::TIPO_REMISION
        );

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
            'unidad_origen' => $remision?->actuado?->usuario?->unidad?->nombre,
            'unidad_destino' => $remision?->unidad?->nombre,
            'transferencias' => $this->whenLoaded('transferenciasUnidad', fn () => $transferencias
                ->map(fn (TransferenciaUnidad $transferencia) => [
                    'id' => $transferencia->id,
                    'tipo' => $transferencia->tipo,
                    'fecha' => $transferencia->fecha?->format('Y-m-d H:i:s'),
                    'motivo' => $transferencia->motivo,
                    'unidad' => $transferencia->unidad ? [
                        'id' => $transferencia->unidad->id,
                        'nombre' => $transferencia->unidad->nombre,
                    ] : null,
                    'unidad_origen' => $transferencia->actuado?->usuario?->unidad?->nombre,
                    'responsable' => $this->responsable($transferencia->actuado?->usuario),
                    'adjuntos' => $transferencia->actuado
                        ? $transferencia->actuado->adjuntos
                            ->map(fn (Adjunto $adjunto) => [
                                'id' => $adjunto->id,
                                'nombre_original' => $adjunto->nombre_original,
                                'mime_type' => $adjunto->mime_type,
                                'tamanio_bytes' => $adjunto->tamanio_bytes,
                                'url_descarga' => '/api/adjuntos/'.$adjunto->id.'/descargar',
                            ])
                            ->values()
                        : [],
                ])
                ->values()),
            'solicitud_incompetencia' => $this->whenLoaded('actuados', fn () => app(TransparenciaService::class)->resumenSolicitud($expediente)),
            'historial_derivacion' => $this->whenLoaded('actuados', fn () => $this->historialDerivacion($expediente)),
        ];
    }

    /**
     * Línea de tiempo de la derivación: solicitud → visto bueno → remisión
     * → recepción. Solo los actuados CTR-10 y las transferencias ya
     * asociadas al expediente; nunca expone el listado completo de
     * actuados.
     *
     * @return array<int, array<string, mixed>>
     */
    private function historialDerivacion(Expediente $expediente): array
    {
        $items = [];

        foreach ($expediente->actuados as $actuado) {
            $codigo = $actuado->tipoActuado?->codigo;

            if ($codigo === TransparenciaService::CODIGO_ACT_SOLICITUD) {
                $items[] = [
                    'fecha' => $actuado->fecha_hora?->format('Y-m-d H:i:s'),
                    'tipo' => 'solicitud',
                    'titulo' => 'Solicitud de incompetencia',
                    'detalle' => $actuado->contenido['descripcion'] ?? null,
                    'responsable' => $this->responsable($actuado->usuario),
                    'adjuntos' => $this->adjuntosActuado($actuado),
                    'orden' => 0,
                ];
            }

            if ($codigo === TransparenciaService::CODIGO_ACT_VB) {
                $aprobado = (bool) ($actuado->contenido['aprobado'] ?? false);

                $items[] = [
                    'fecha' => $actuado->fecha_hora?->format('Y-m-d H:i:s'),
                    'tipo' => 'visto_bueno',
                    'titulo' => $aprobado ? 'Visto bueno: derivación aprobada' : 'Visto bueno: derivación rechazada',
                    'detalle' => $actuado->contenido['observaciones'] ?? $actuado->contenido['descripcion'] ?? null,
                    'responsable' => $this->responsable($actuado->usuario),
                    'adjuntos' => $this->adjuntosActuado($actuado),
                    'orden' => 1,
                ];
            }
        }

        foreach ($expediente->transferenciasUnidad as $transferencia) {
            $esRecepcion = $transferencia->tipo === TransferenciaUnidadService::TIPO_RECEPCION;

            $items[] = [
                'fecha' => $transferencia->fecha?->format('Y-m-d H:i:s'),
                'tipo' => $esRecepcion ? 'recepcion' : 'remision',
                'titulo' => $esRecepcion ? 'Recepción de la causa' : 'Remisión a su unidad',
                'detalle' => $transferencia->motivo,
                'responsable' => $this->responsable($transferencia->actuado?->usuario),
                'adjuntos' => $this->adjuntosActuado($transferencia->actuado),
                'orden' => $esRecepcion ? 3 : 2,
            ];
        }

        usort($items, fn (array $a, array $b): int => [$a['fecha'] ?? '', $a['orden']] <=> [$b['fecha'] ?? '', $b['orden']]);

        foreach ($items as &$item) {
            unset($item['orden']);
        }
        unset($item);

        return $items;
    }

    /**
     * @return array{nombres: string, apellidos: string, rol: array{codigo: string, nombre: string}|null}|null
     */
    private function responsable(?Usuario $usuario): ?array
    {
        if ($usuario === null) {
            return null;
        }

        return [
            'nombres' => $usuario->nombres,
            'apellidos' => $usuario->apellidos,
            'rol' => $usuario->rol === null ? null : [
                'codigo' => $usuario->rol->codigo,
                'nombre' => $usuario->rol->nombre,
            ],
        ];
    }

    /**
     * @return array<int, array{id: int, nombre_original: string, mime_type: string|null, url: string, url_descarga: string}>
     */
    private function adjuntosActuado(?Actuado $actuado): array
    {
        if ($actuado === null || ! $actuado->relationLoaded('adjuntos')) {
            return [];
        }

        return $actuado->adjuntos
            ->map(fn (Adjunto $adjunto): array => [
                'id' => $adjunto->id,
                'nombre_original' => $adjunto->nombre_original,
                'mime_type' => $adjunto->mime_type,
                'url' => '/api/adjuntos/'.$adjunto->id.'/descargar?inline=1',
                'url_descarga' => '/api/adjuntos/'.$adjunto->id.'/descargar',
            ])
            ->values()
            ->all();
    }
}
