<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\IncluyeDocumentosExpediente;
use App\Models\Expediente;
use App\Models\Usuario;
use App\Services\AmpliacionService;
use App\Services\DescargoFinancieroService;
use App\Services\PasosExpedienteService;
use App\Services\PlanificacionService;
use App\Services\RecepcionBandejaService;
use App\Services\SemaforoPlazoService;
use App\Services\TransparenciaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpedienteResource extends JsonResource
{
    use IncluyeDocumentosExpediente;

    /**
     * Transforma un expediente a su representacion del workstation,
     * incluyendo el semaforo del plazo vigente mas urgente.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Expediente $expediente */
        $expediente = $this->resource;

        return [
            'id' => $expediente->id,
            'nured_code' => $expediente->nured_code,
            // Alias temporal para las vistas existentes; siempre contiene NURED.
            'nurej_code' => $expediente->nured_code,
            'expediente_padre_id' => $expediente->expediente_padre_id,
            'nurej_padre_id' => $expediente->expediente_padre_id,
            'via' => $expediente->via,
            'numero_hoja_ruta' => $expediente->numero_hoja_ruta,
            'reglamento' => $this->whenLoaded('reglamento', fn () => $expediente->reglamento ? [
                'id' => $expediente->reglamento->id,
                'codigo' => $expediente->reglamento->codigo,
                'nombre' => $expediente->reglamento->nombre,
                'version' => $expediente->reglamento->version,
            ] : null),
            'estado_actual' => $this->whenLoaded('estadoActual', fn () => $expediente->estadoActual ? [
                'id' => $expediente->estadoActual->id,
                'codigo' => $expediente->estadoActual->codigo,
                'nombre' => $expediente->estadoActual->nombre,
                'es_final' => (bool) $expediente->estadoActual->es_final,
                'estado_padre' => $expediente->estadoActual->padre ? [
                    'id' => $expediente->estadoActual->padre->id,
                    'codigo' => $expediente->estadoActual->padre->codigo,
                    'nombre' => $expediente->estadoActual->padre->nombre,
                ] : null,
            ] : null),
            'naturaleza' => $expediente->naturaleza,
            'resumen_hechos' => $expediente->resumen_hechos,
            'fecha_ingreso' => $expediente->fecha_ingreso?->format('Y-m-d H:i:s'),
            'creador' => $this->whenLoaded('creador', fn () => $expediente->creador ? [
                'id' => $expediente->creador->id,
                'nombres' => $expediente->creador->nombres,
                'apellidos' => $expediente->creador->apellidos,
            ] : null),
            'asignacion_activa' => $this->whenLoaded('asignacionActiva', fn () => $expediente->asignacionActiva ? [
                'id' => $expediente->asignacionActiva->id,
                'usuario' => $expediente->asignacionActiva->usuario ? [
                    'id' => $expediente->asignacionActiva->usuario->id,
                    'nombres' => $expediente->asignacionActiva->usuario->nombres,
                    'apellidos' => $expediente->asignacionActiva->usuario->apellidos,
                ] : null,
                'rol' => $expediente->asignacionActiva->rol ? [
                    'id' => $expediente->asignacionActiva->rol->id,
                    'codigo' => $expediente->asignacionActiva->rol->codigo,
                    'nombre' => $expediente->asignacionActiva->rol->nombre,
                ] : null,
            ] : null),
            'recepcionado' => $this->when(
                $expediente->relationLoaded('asignacionActiva'),
                fn () => app(RecepcionBandejaService::class)->fueRecibido($expediente)
            ),
            'partes_vigentes' => ParteResource::collection($this->whenLoaded('partesVigentes')),
            'plazos' => PlazoResource::collection($this->whenLoaded('plazos')),
            'actuados' => ActuadoResource::collection($this->whenLoaded('actuados')),
            'pasos' => $this->whenLoaded('actuados', fn () => app(PasosExpedienteService::class)->calcular($expediente)),
            'solicitud_incompetencia' => $this->whenLoaded('actuados', fn () => app(TransparenciaService::class)->resumenSolicitud($expediente)),
            'boleta_apertura' => $this->documentoBoletaApertura($expediente),
            'ficha_sorteo' => $this->documentoFichaSorteo($expediente),
            'sem_plazo' => $this->semPlazoMasUrgente($expediente),
        ];
    }

    /**
     * Metadata que consume el workstation, junto con las comprobaciones de autorización de backend.
     *
     * @return array<string, mixed>
     */
    public static function metadataWorkstation(Usuario $usuario, Expediente $expediente): array
    {
        $ampliacion = app(AmpliacionService::class)->configuracionWorkstation($expediente);
        $descargos = app(DescargoFinancieroService::class)->configuracionWorkstation($expediente);
        $ampliacion['ampliacion_puede_solicitar'] = $ampliacion['ampliacion_configurada']
            && $usuario->can('solicitarAmpliacion', $expediente);
        $descargos['descargos_puede_comunicar'] = $descargos['descargos_configurados']
            && $usuario->can('comunicarHallazgos', $expediente);
        $descargos['descargos_puede_recibir'] = $descargos['descargos_configurados']
            && $usuario->can('recibirDescargos', $expediente);

        return [
            'planificacion_actuado_codigo' => $usuario->can('cargarPlanificacion', $expediente)
                ? PlanificacionService::catalogoPlanificacionParaRol($expediente, $usuario->rol_id)?->codigo
                : null,
            ...$ampliacion,
            ...$descargos,
        ];
    }

    /**
     * Calcula el semaforo del plazo vigente mas urgente (fecha limite mas
     * proxima) del expediente. Retorna null si no hay plazos cargados.
     *
     * @return array<string, mixed>|null
     */
    protected function semPlazoMasUrgente(?Expediente $expediente): ?array
    {
        $plazoUrgente = $expediente?->plazos
            ?->where('estado', 'VIGENTE')
            ->sortBy('fecha_limite')
            ->first();

        if ($plazoUrgente === null) {
            return null;
        }

        return app(SemaforoPlazoService::class)->evaluarPlazo($plazoUrgente);
    }
}
