<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * RN-08: la resolución de impugnaciones deja de ser del operador y pasa a
     * la Encargada de la unidad. Migración de datos idempotente y reversible:
     * actualiza rol/descripción del catálogo y reemplaza los perfiles
     * autorizados en el pivote.
     */
    private const CODIGO_RATIFICA = 'ACT_RESOLUCION_RATIFICA_RECHAZO';

    private const CODIGO_REVOCA = 'ACT_RESOLUCION_REVOCA_RECHAZO';

    private const CODIGO_REMITIR = 'ACT_REMITIR_IMPUGNACION';

    private const DESCRIPCION_REMITIR = 'El operador remite el expediente rechazado con el PDF de la impugnación presentada por el ciudadano; la bandeja pasa a la Encargada de la unidad para su resolución (RN-08)';

    private const DESCRIPCION_REMITIR_ANTERIOR = 'El operador remite el expediente rechazado con el PDF de la impugnación presentada por el ciudadano, conservando la bandeja para resolver (RN-08)';

    public function up(): void
    {
        $catalogos = DB::table('catalogo_actuados')
            ->whereIn('codigo', [self::CODIGO_RATIFICA, self::CODIGO_REVOCA])
            ->get(['id', 'codigo'])
            ->keyBy('codigo');

        if ($catalogos->isEmpty()) {
            return;
        }

        $encargadaId = DB::table('roles')->where('codigo', 'ENCARGADA')->value('id');

        if ($encargadaId === null) {
            throw new RuntimeException('No existe el rol ENCARGADA para reasignar las resoluciones de impugnación.');
        }

        $descripciones = [
            self::CODIGO_RATIFICA => 'La Encargada ratifica el rechazo; el expediente queda en ARCHIVO_DEFINITIVO (RN-08)',
            self::CODIGO_REVOCA => 'La Encargada revoca el rechazo; el expediente retorna a ADMITIDO y luego a EN_PLANIFICACION (RN-08)',
        ];

        foreach ($descripciones as $codigo => $descripcion) {
            $catalogo = $catalogos->get($codigo);

            if ($catalogo === null) {
                continue;
            }

            $this->reasignarPivote((int) $catalogo->id, [
                ['rol_id' => (int) $encargadaId, 'reglamento_id' => null],
            ]);

            DB::table('catalogo_actuados')
                ->where('id', $catalogo->id)
                ->update([
                    'rol_id' => (int) $encargadaId,
                    'descripcion' => $descripcion,
                ]);
        }

        DB::table('catalogo_actuados')
            ->where('codigo', self::CODIGO_REMITIR)
            ->update(['descripcion' => self::DESCRIPCION_REMITIR]);
    }

    public function down(): void
    {
        $catalogos = DB::table('catalogo_actuados')
            ->whereIn('codigo', [self::CODIGO_RATIFICA, self::CODIGO_REVOCA])
            ->get(['id', 'codigo'])
            ->keyBy('codigo');

        if ($catalogos->isEmpty()) {
            return;
        }

        $roles = DB::table('roles')
            ->whereIn('codigo', ['TECNICO', 'AUD_JURIDICO', 'AUD_FINANCIERO'])
            ->pluck('id', 'codigo');

        $tecnicoId = $roles->get('TECNICO');
        $audJuridicoId = $roles->get('AUD_JURIDICO');
        $audFinancieroId = $roles->get('AUD_FINANCIERO');

        if ($tecnicoId === null || $audJuridicoId === null || $audFinancieroId === null) {
            throw new RuntimeException('No existen los roles operativos para restaurar las resoluciones de impugnación.');
        }

        $reglamentos = DB::table('reglamentos')
            ->whereIn('codigo', ['AC_022_2018', 'AC_054_2018', 'AC_055_2018'])
            ->pluck('id', 'codigo');

        $perfiles = [
            ['rol_id' => (int) $tecnicoId, 'reglamento_id' => $reglamentos->get('AC_022_2018')],
            ['rol_id' => (int) $audJuridicoId, 'reglamento_id' => $reglamentos->get('AC_054_2018')],
            ['rol_id' => (int) $audFinancieroId, 'reglamento_id' => $reglamentos->get('AC_055_2018')],
        ];

        $descripciones = [
            self::CODIGO_RATIFICA => 'El operador asignado ratifica el rechazo; el expediente queda en ARCHIVO_DEFINITIVO (RN-08)',
            self::CODIGO_REVOCA => 'El operador asignado revoca el rechazo; el expediente retorna a ADMITIDO y luego a EN_PLANIFICACION (RN-08)',
        ];

        foreach ($descripciones as $codigo => $descripcion) {
            $catalogo = $catalogos->get($codigo);

            if ($catalogo === null) {
                continue;
            }

            $this->reasignarPivote((int) $catalogo->id, $perfiles);

            DB::table('catalogo_actuados')
                ->where('id', $catalogo->id)
                ->update([
                    'rol_id' => (int) $tecnicoId,
                    'descripcion' => $descripcion,
                ]);
        }

        DB::table('catalogo_actuados')
            ->where('codigo', self::CODIGO_REMITIR)
            ->update(['descripcion' => self::DESCRIPCION_REMITIR_ANTERIOR]);
    }

    /**
     * Reemplaza los perfiles autorizados de un actuado (idempotente).
     *
     * @param  array<int, array{rol_id: int, reglamento_id: int|null}>  $perfiles
     */
    private function reasignarPivote(int $catalogoId, array $perfiles): void
    {
        DB::table('catalogo_actuado_roles')
            ->where('catalogo_actuado_id', $catalogoId)
            ->delete();

        foreach ($perfiles as $perfil) {
            DB::table('catalogo_actuado_roles')->insert([
                'catalogo_actuado_id' => $catalogoId,
                'rol_id' => $perfil['rol_id'],
                'reglamento_id' => $perfil['reglamento_id'],
            ]);
        }
    }
};
