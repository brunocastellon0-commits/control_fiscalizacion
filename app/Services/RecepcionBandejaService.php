<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\Expediente;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recepción del expediente en la bandeja del funcionario asignado.
 *
 * Fuente de verdad: un actuado ACT_RECEPCION_BANDEJA emitido por el servicio
 * (nunca por el endpoint genérico) posterior al actuado que originó la
 * asignación activa. No-op de estado, plazos y transiciones.
 */
class RecepcionBandejaService
{
    public const CODIGO_ACT_RECEPCION = 'ACT_RECEPCION_BANDEJA';

    public function __construct(
        protected ActuadoService $actuadoService,
        protected CaratulaRecepcionService $caratulaRecepcionService,
    ) {}

    /**
     * Registra la primera apertura del expediente por el funcionario
     * actualmente asignado. Idempotente: la segunda apertura no duplica.
     * Solo emite si el usuario es el titular de la asignación activa.
     */
    public function registrarSiCorresponde(Expediente $expediente, Usuario $usuario): ?Actuado
    {
        $asignacion = $this->asignacionActiva($expediente);

        if ($asignacion === null || (int) $asignacion->usuario_id !== (int) $usuario->id) {
            return null;
        }

        $usuario->loadMissing('rol');
        $rolesRecepcion = [Rol::CODIGO_TECNICO, Rol::CODIGO_AUD_JURIDICO, Rol::CODIGO_AUD_FINANCIERO];
        if (! in_array($usuario->rol?->codigo, $rolesRecepcion, true)) {
            return null;
        }

        if ($this->fueRecibidoConAsignacion($expediente, $asignacion)) {
            return null;
        }

        $catalogo = CatalogoActuado::where('codigo', self::CODIGO_ACT_RECEPCION)->first();

        if ($catalogo === null) {
            Log::warning('No existe el catálogo ACT_RECEPCION_BANDEJA; se omite la recepción.', [
                'expediente_id' => $expediente->id,
            ]);

            return null;
        }

        try {
            return DB::transaction(function () use ($expediente, $usuario, $catalogo): ?Actuado {
                $expediente = Expediente::query()->lockForUpdate()->findOrFail($expediente->id);
                $asignacion = $this->asignacionActiva($expediente);

                if ($asignacion === null || (int) $asignacion->usuario_id !== (int) $usuario->id) {
                    return null;
                }

                if ($this->fueRecibidoConAsignacion($expediente, $asignacion)) {
                    return null;
                }

                $actuado = $this->actuadoService->registerActuado(
                    expediente: $expediente,
                    catalogoActuado: $catalogo,
                    emisor: $usuario,
                    descripcion: 'Recepción del expediente en la bandeja al abrirlo por primera vez.',
                    metadatos: [
                        'tipo' => 'RECEPCION_BANDEJA',
                        'asignacion_id' => $asignacion->id,
                    ],
                    estadoNuevoIdExplicito: $expediente->estado_actual_id,
                );

                // La carátula es el documento del actuado de recepción: si no se
                // puede generar, la transacción revierte y la próxima apertura
                // vuelve a intentarlo (no se marca recepcionado sin constancia).
                $this->caratulaRecepcionService->generar($expediente, $actuado, $usuario);

                return $actuado;
            });
        } catch (Throwable $e) {
            Log::error('No se pudo registrar la recepción con carátula; se reintentará en la próxima apertura.', [
                'expediente_id' => $expediente->id,
                'usuario_id' => $usuario->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * ¿El expediente fue recibido bajo la asignación vigente (o, sin
     * asignación activa, existe al menos una recepción histórica)?
     */
    public function fueRecibido(Expediente $expediente): bool
    {
        $asignacion = $this->asignacionActiva($expediente);

        if ($asignacion !== null) {
            return $this->fueRecibidoConAsignacion($expediente, $asignacion);
        }

        return $this->tieneRecepcionHistorica($expediente);
    }

    private function asignacionActiva(Expediente $expediente): ?Asignacion
    {
        if ($expediente->relationLoaded('asignacionActiva')) {
            return $expediente->asignacionActiva;
        }

        return $expediente->asignacionActiva()->first();
    }

    private function fueRecibidoConAsignacion(Expediente $expediente, Asignacion $asignacion): bool
    {
        if ($expediente->relationLoaded('actuados')) {
            return $this->fueRecibidoEnMemoria($expediente, $asignacion);
        }

        $query = Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($q) => $q->where('codigo', self::CODIGO_ACT_RECEPCION));

        if ($asignacion->actuado_origen_id !== null) {
            return $query->where('id', '>', $asignacion->actuado_origen_id)->exists();
        }

        if ($asignacion->fecha_asignacion !== null) {
            return $query->where('fecha_hora', '>=', $asignacion->fecha_asignacion)->exists();
        }

        return false;
    }

    private function fueRecibidoEnMemoria(Expediente $expediente, Asignacion $asignacion): bool
    {
        foreach ($expediente->actuados as $actuado) {
            if ($actuado->tipoActuado?->codigo !== self::CODIGO_ACT_RECEPCION) {
                continue;
            }

            if ($asignacion->actuado_origen_id !== null) {
                if ($actuado->id > $asignacion->actuado_origen_id) {
                    return true;
                }

                continue;
            }

            if ($asignacion->fecha_asignacion !== null
                && $actuado->fecha_hora !== null
                && $actuado->fecha_hora->gte($asignacion->fecha_asignacion)) {
                return true;
            }
        }

        return false;
    }

    private function tieneRecepcionHistorica(Expediente $expediente): bool
    {
        if ($expediente->relationLoaded('actuados')) {
            foreach ($expediente->actuados as $actuado) {
                if ($actuado->tipoActuado?->codigo === self::CODIGO_ACT_RECEPCION) {
                    return true;
                }
            }

            return false;
        }

        return Actuado::query()
            ->where('expediente_id', $expediente->id)
            ->whereHas('tipoActuado', fn ($q) => $q->where('codigo', self::CODIGO_ACT_RECEPCION))
            ->exists();
    }
}
