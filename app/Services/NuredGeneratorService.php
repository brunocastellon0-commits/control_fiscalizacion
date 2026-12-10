<?php

namespace App\Services;

use App\Exceptions\CannotDeriveNuredException;
use App\Models\Expediente;
use App\Models\NuredSequence;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NuredGeneratorService
{
    /**
     * Genera el NURED principal del año en curso en forma atómica:
     * `CCCCC` + `YY` + correlativo mínimo de 4 dígitos (ej. `30101260001`).
     *
     * El bloqueo `FOR UPDATE` sobre la secuencia del año serializa la
     * creación concurrente de causas.
     */
    public function generarPadre(): string
    {
        return DB::transaction(function () {
            $anio = (int) now()->format('Y');

            $secuencia = $this->lockearSecuencia($anio);
            $secuencia->increment('correlativo');

            return $this->codigoGeografico()
                .$this->anioCorto($anio)
                .$this->formatearCorrelativo((int) $secuencia->correlativo, $this->longitudMinimaCorrelativo());
        });
    }

    /**
     * Genera el NURED hijo/derivado de un expediente padre:
     * `<NURED padre>-<correlativo mínimo de 2 dígitos>`
     * (ej. `30101260001-01`).
     *
     * Bloquea la fila del padre para serializar derivaciones simultáneas
     * sobre la misma causa. Por RN-10, solo una causa matriz (sin
     * `expediente_padre_id`) puede tener derivados.
     */
    public function generarHijo(int $expedientePadreId): string
    {
        return DB::transaction(function () use ($expedientePadreId) {
            $padre = Expediente::select('id', 'nured_code', 'expediente_padre_id')
                ->whereKey($expedientePadreId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($padre->expediente_padre_id !== null) {
                throw new CannotDeriveNuredException;
            }

            $numeroHijo = Expediente::where('expediente_padre_id', $expedientePadreId)->count() + 1;

            return $padre->nured_code.'-'.$this->formatearCorrelativo($numeroHijo, $this->longitudMinimaHijo());
        });
    }

    /**
     * Devuelve la fila de secuencia del año bloqueada para escritura.
     * Si aún no existe (primer código del ejercicio), la crea con
     * `insertOrIgnore` para tolerar la carrera de creación simultánea.
     */
    protected function lockearSecuencia(int $anio): NuredSequence
    {
        $secuencia = NuredSequence::where('anio', $anio)->lockForUpdate()->first();

        if ($secuencia === null) {
            DB::table('nured_sequences')->insertOrIgnore([
                'anio' => $anio,
                'correlativo' => 0,
            ]);

            $secuencia = NuredSequence::where('anio', $anio)->lockForUpdate()->firstOrFail();
        }

        return $secuencia;
    }

    /**
     * Código geográfico configurable. Hoy se usa `30101`, pero no está
     * fijado en el código para permitir su parametrización futura.
     */
    protected function codigoGeografico(): string
    {
        $codigo = (string) config('nured.codigo_geografico');

        if (! preg_match('/^\d{5}$/', $codigo)) {
            throw new InvalidArgumentException(
                'El código geográfico NURED debe estar configurado con exactamente 5 dígitos.'
            );
        }

        return $codigo;
    }

    protected function anioCorto(int $anio): string
    {
        return str_pad((string) ($anio % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * `str_pad` garantiza la longitud mínima sin truncar el número: al
     * superar 9999 (o 99 en hijos) el código simplemente crece.
     */
    protected function formatearCorrelativo(int $correlativo, int $longitudMinima): string
    {
        return str_pad((string) $correlativo, $longitudMinima, '0', STR_PAD_LEFT);
    }

    protected function longitudMinimaCorrelativo(): int
    {
        return max(1, (int) config('nured.longitud_minima_correlativo', 4));
    }

    protected function longitudMinimaHijo(): int
    {
        return max(1, (int) config('nured.longitud_minima_hijo', 2));
    }
}
