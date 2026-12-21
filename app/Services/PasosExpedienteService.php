<?php

namespace App\Services;

use App\Models\Expediente;
use App\Models\Plazo;

/**
 * Deriva el estado de los pasos del workstation a partir del estado procesal
 * real y de los actuados inmutables ya registrados. Es información solo de
 * presentación: la autorización de cada acción sigue siendo competencia de
 * las policies y los FormRequests.
 */
class PasosExpedienteService
{
    private const ESTADOS_EVALUACION = [
        'EN_EVALUACION',
        'OBSERVADO',
        'EN_SUBSANACION',
        'RECHAZADO',
        'EN_IMPUGNACION',
    ];

    private const ESTADOS_POST_ADMISION = [
        'ADMITIDO',
        'EN_PLANIFICACION',
        'PENDIENTE_VISTO_BUENO',
        'EN_EJECUCION',
        'EN_INVESTIGACION',
        'EN_DESCARGOS',
        'PENDIENTE_APROBACION_AMPLIACION',
        'PENDIENTE_VISTO_BUENO_FINAL',
        'LISTO_PARA_REPARTO',
        'PENDIENTE_REMISION_TRANSPARENCIA',
        'CONCLUIDO',
        'CONCLUIDO_REMITIDO',
        'DERIVADO_TRANSPARENCIA',
    ];

    private const ESTADOS_POST_PLANIFICACION = [
        'EN_EJECUCION',
        'EN_INVESTIGACION',
        'EN_DESCARGOS',
        'PENDIENTE_APROBACION_AMPLIACION',
        'PENDIENTE_VISTO_BUENO_FINAL',
        'LISTO_PARA_REPARTO',
        'PENDIENTE_REMISION_TRANSPARENCIA',
        'CONCLUIDO',
        'CONCLUIDO_REMITIDO',
        'DERIVADO_TRANSPARENCIA',
    ];

    private const ESTADOS_EJECUCION = [
        'EN_EJECUCION',
        'EN_INVESTIGACION',
        'EN_DESCARGOS',
        'PENDIENTE_APROBACION_AMPLIACION',
    ];

    private const ESTADOS_POST_INFORME = [
        'PENDIENTE_VISTO_BUENO_FINAL',
        'LISTO_PARA_REPARTO',
        'PENDIENTE_REMISION_TRANSPARENCIA',
        'CONCLUIDO',
        'CONCLUIDO_REMITIDO',
        'DERIVADO_TRANSPARENCIA',
    ];

    private const ESTADOS_FINALES = [
        'CONCLUIDO',
        'CONCLUIDO_REMITIDO',
        'DERIVADO_TRANSPARENCIA',
        'ARCHIVO_DEFINITIVO',
        'ARCHIVO_POR_ABANDONO',
    ];

    private const ACTUADOS_INFORME_FINAL = [
        'ACT_INFORME_FINAL',
        'ACT_INFORME_AUDITORIA_FINANCIERA_CON_RESPONSABILIDAD',
        'ACT_INFORME_AUDITORIA_FINANCIERA_SIN_RESPONSABILIDAD',
        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD',
        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD',
        'ACT_INFORME_TECNICO_CON_RESPONSABILIDAD_RECOMENDACION',
        'ACT_INFORME_TECNICO_SIN_RESPONSABILIDAD_RECOMENDACION',
        'ACT_INFORME_AUDITORIA_JURIDICA_CON_RESPONSABILIDAD',
        'ACT_INFORME_AUDITORIA_JURIDICA_SIN_RESPONSABILIDAD',
    ];

    /**
     * @return array<int, array{codigo: string, numero: int, nombre: string, descripcion: string, estado: string, mensaje_bloqueo: ?string}>
     */
    public function calcular(Expediente $expediente): array
    {
        $estado = $expediente->estadoActual?->codigo ?? '';
        $actuados = $this->codigosActuados($expediente);
        $esAc055 = $expediente->reglamento?->codigo === DescargoFinancieroService::REGLAMENTO_AC055;
        $plazoDescargos = $esAc055
            ? Plazo::query()->where('expediente_id', $expediente->id)->where('tipo_plazo', 'DESCARGOS')->latest('id')->first()
            : null;

        $admision = in_array('ACT_ADMISION', $actuados, true)
            || in_array('ACT_RESOLUCION_REVOCA_RECHAZO', $actuados, true)
            || in_array($estado, self::ESTADOS_POST_ADMISION, true);
        // Recepción no puede quedar "En curso" en paralelo con admisibilidad:
        // si la evaluación ya arrancó o la admisión ya está hecha, el paso 1
        // está completado aunque aún no exista ACT_RECEPCION_BANDEJA.
        $recibido = $this->fueRecibido($expediente)
            || $admision
            || in_array($estado, self::ESTADOS_EVALUACION, true);
        $planificacionAprobada = in_array('ACT_VISTO_BUENO_PLANIFICACION', $actuados, true)
            || in_array($estado, self::ESTADOS_POST_PLANIFICACION, true);
        $comunicoHallazgos = in_array(DescargoFinancieroService::CODIGO_ACT_COMUNICACION, $actuados, true);
        $ejecucionCompletada = $esAc055 && $comunicoHallazgos;
        $descargosCompletados = $plazoDescargos !== null && (
            in_array($plazoDescargos->estado, ['CUMPLIDO', 'VENCIDO'], true)
            || $plazoDescargos->fecha_limite->lt(today())
        );
        $informeFinal = $this->tieneInformeFinal($actuados, $estado);
        $cerrado = $informeFinal && (in_array('ACT_REPARTO_INSTITUCIONAL', $actuados, true)
            || in_array($estado, self::ESTADOS_FINALES, true));

        $mensajeBloqueoEjecucion = $estado === 'PENDIENTE_VISTO_BUENO'
            ? 'Primero debe cargar el MPA y esperar el Visto Bueno de la Encargada.'
            : 'Primero debe cargar el cronograma de trabajo o el MPA.';

        $nombrePlanificacion = $this->nombrePlanificacion($expediente);

        $mensajeBloqueoPlanificacion = $admision && ! $planificacionAprobada
            ? "Debe registrarse el {$nombrePlanificacion} para habilitar la ejecución."
            : 'Primero debe registrar la evaluación de admisibilidad y obtener la admisión del expediente.';

        $pasos = [
            $this->paso(
                'recepcion',
                1,
                'Recepción',
                'Solo consulta',
                $recibido ? 'completado' : 'activo',
                null
            ),
            $this->paso(
                'admisibilidad',
                2,
                'Admisibilidad',
                'Requisitos y subsanación',
                $admision ? 'completado' : (in_array($estado, self::ESTADOS_EVALUACION, true) ? 'activo' : 'bloqueado'),
                'La Encargada debe sortear el expediente y asignarlo a su bandeja para habilitar la evaluación de admisibilidad.'
            ),
            $this->paso(
                'planificacion',
                3,
                $nombrePlanificacion,
                'Plan de trabajo',
                $planificacionAprobada ? 'completado'
                    : ($admision && in_array($estado, ['EN_PLANIFICACION', 'PENDIENTE_VISTO_BUENO'], true) ? 'activo' : 'bloqueado'),
                $mensajeBloqueoPlanificacion
            ),
            $this->paso(
                'ejecucion',
                4,
                'Ejecución',
                'Investigación y descargos',
                ($informeFinal || $ejecucionCompletada) ? 'completado'
                    : ($planificacionAprobada && in_array($estado, self::ESTADOS_EJECUCION, true) ? 'activo' : 'bloqueado'),
                $mensajeBloqueoEjecucion
            ),
            $this->paso(
                'cierre',
                5,
                'Cierre',
                'Informe y reparto',
                $cerrado ? 'completado'
                    : ($informeFinal && in_array($estado, self::ESTADOS_POST_INFORME, true) ? 'activo' : 'bloqueado'),
                'Primero debe registrar el informe final de la investigación para habilitar el cierre.'
            ),
        ];

        if ($esAc055) {
            $pasos[3]['descripcion'] = 'Investigación y evidencias';
            $pasos[3]['estado'] = $ejecucionCompletada ? 'completado'
                : ($planificacionAprobada && in_array($estado, self::ESTADOS_EJECUCION, true) ? 'activo' : 'bloqueado');
            $pasoDescargos = $this->paso(
                'descargos',
                5,
                'Descargos',
                'Comunicación y plazo de 5 días hábiles',
                $descargosCompletados ? 'completado'
                    : ($comunicoHallazgos ? 'activo' : 'bloqueado'),
                'Primero debe concluir la ejecución y comunicar los hallazgos.'
            );
            array_splice($pasos, 4, 0, [$pasoDescargos]);
            $pasos[5]['numero'] = 6;
            $pasos[5]['estado'] = $informeFinal ? ($cerrado ? 'completado' : 'activo')
                : ($descargosCompletados ? 'activo' : 'bloqueado');
            $pasos[5]['mensaje_bloqueo'] = $descargosCompletados ? null : 'La fase de descargos debe concluir antes del informe final.';
        }

        if ($estado === 'REMITIDO_UNIDAD_EXTERNA') {
            foreach ($pasos as $indice => $paso) {
                if ($indice === 0) {
                    continue;
                }

                $pasos[$indice]['estado'] = 'bloqueado';
                $pasos[$indice]['mensaje_bloqueo'] = 'El expediente está remitido a una unidad externa. Al registrar su recepción se restablecerá la etapa previa.';
            }
        } elseif ($this->solicitudIncompetenciaAbierta($expediente)) {
            foreach ($pasos as $indice => $paso) {
                if ($indice === 0 || $paso['estado'] !== 'bloqueado') {
                    continue;
                }

                $pasos[$indice]['mensaje_bloqueo'] = 'En espera del visto bueno de la Encargada por la solicitud de incompetencia procesal; el trámite está congelado hasta la resolución.';
            }
        }

        return $pasos;
    }

    /**
     * Nombre del paso 3 según el reglamento de la causa: AC_022 lo llama
     * Cronograma de Trabajo, AC_054 MPA y referentes, AC_055 MPA.
     */
    private function nombrePlanificacion(Expediente $expediente): string
    {
        return match ($expediente->reglamento?->codigo) {
            'AC_022_2018' => 'Cronograma de Trabajo',
            'AC_054_2018' => 'MPA y referentes',
            'AC_055_2018' => 'MPA',
            default => 'Cronograma / MPA',
        };
    }

    /**
     * ¿Hay una solicitud de incompetencia abierta (sin visto bueno
     * posterior)? Solo mira los actuados ya cargados: sin queries.
     */
    private function solicitudIncompetenciaAbierta(Expediente $expediente): bool
    {
        if (! $expediente->relationLoaded('actuados')) {
            return false;
        }

        $ultimaSolicitudId = null;

        foreach ($expediente->actuados as $actuado) {
            if ($actuado->tipoActuado?->codigo === TransparenciaService::CODIGO_ACT_SOLICITUD
                && ($ultimaSolicitudId === null || $actuado->id > $ultimaSolicitudId)) {
                $ultimaSolicitudId = (int) $actuado->id;
            }
        }

        if ($ultimaSolicitudId === null) {
            return false;
        }

        foreach ($expediente->actuados as $actuado) {
            if ($actuado->tipoActuado?->codigo === TransparenciaService::CODIGO_ACT_VB
                && (int) $actuado->id > $ultimaSolicitudId) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function codigosActuados(Expediente $expediente): array
    {
        if (! $expediente->relationLoaded('actuados')) {
            return [];
        }

        return $expediente->actuados
            ->pluck('tipoActuado.codigo')
            ->filter()
            ->map(fn ($codigo) => (string) $codigo)
            ->all();
    }

    /**
     * Fuente de verdad de la recepción: RecepcionBandejaService (actuado
     * ACT_RECEPCION_BANDEJA + asignación activa). Sin backfill histórico.
     */
    private function fueRecibido(Expediente $expediente): bool
    {
        return app(RecepcionBandejaService::class)->fueRecibido($expediente);
    }

    /**
     * @param  array<int, string>  $actuados
     */
    private function tieneInformeFinal(array $actuados, string $estado): bool
    {
        foreach (self::ACTUADOS_INFORME_FINAL as $codigo) {
            if (in_array($codigo, $actuados, true)) {
                return true;
            }
        }

        return in_array($estado, self::ESTADOS_POST_INFORME, true);
    }

    /**
     * @return array{codigo: string, numero: int, nombre: string, descripcion: string, estado: string, mensaje_bloqueo: ?string}
     */
    private function paso(string $codigo, int $numero, string $nombre, string $descripcion, string $estado, ?string $mensajeBloqueo): array
    {
        return [
            'codigo' => $codigo,
            'numero' => $numero,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'estado' => $estado,
            'mensaje_bloqueo' => $estado === 'bloqueado' ? $mensajeBloqueo : null,
        ];
    }
}
