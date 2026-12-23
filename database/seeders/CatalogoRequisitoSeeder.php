<?php

namespace Database\Seeders;

use App\Models\CatalogoRequisito;
use App\Models\Reglamento;
use Illuminate\Database\Seeder;

class CatalogoRequisitoSeeder extends Seeder
{
    /**
     * Requisitos de admisibilidad vinculados a cada reglamento.
     *
     * Los habilitantes de ingreso (formulario, documento de identidad,
     * declaración jurada) son CRÍTICOS: si faltan → ACT_RECHAZO. Los anexos
     * de respaldo son NO críticos: si faltan → ACT_OBSERVACION.
     *
     * Los descargos del Acuerdo 55 pertenecen a la Fase de Ejecución, no al
     * ingreso; se conservan en el catálogo pero desactivados para admisibilidad.
     */
    public function run(): void
    {
        $ac022 = Reglamento::where('codigo', 'AC_022_2018')->firstOrFail();
        $ac054 = Reglamento::where('codigo', 'AC_054_2018')->firstOrFail();
        $ac055 = Reglamento::where('codigo', 'AC_055_2018')->firstOrFail();

        $requisitos = [
            ['reglamento_id' => $ac022->id, 'descripcion' => 'Identificación de la o el denunciante adjuntando fotocopia simple de la cédula de identidad. En caso que la denuncia sea presentada por la o el apoderado deberá acompañar en original su Poder Notariado.', 'orden' => 1, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac022->id, 'descripcion' => 'Identificación de la o el denunciado, señalando el cargo que ocupa.', 'orden' => 2, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac022->id, 'descripcion' => 'La denuncia deberá ser fundamentada, precisando de manera clara los hechos y su petición.', 'orden' => 3, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac022->id, 'descripcion' => 'Deberá acompañar la prueba o señalar específicamente dónde puede ser obtenida.', 'orden' => 4, 'activo' => true, 'es_critico' => false],
            ['reglamento_id' => $ac022->id, 'descripcion' => 'La denuncia deberá guardar relación con la materia de control y fiscalización.', 'orden' => 5, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac022->id, 'descripcion' => 'Firma de la o el solicitante e información de contacto.', 'orden' => 6, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac054->id, 'descripcion' => 'Declaración jurada de ingresos', 'orden' => 1, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac054->id, 'descripcion' => 'Comprobantes de respaldo', 'orden' => 2, 'activo' => true, 'es_critico' => false],
            ['reglamento_id' => $ac055->id, 'descripcion' => 'Formulario de Solicitud de Auditoría o Denuncia Financiera', 'orden' => 1, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac055->id, 'descripcion' => 'Documento de Identidad del Solicitante o Denunciante', 'orden' => 2, 'activo' => true, 'es_critico' => true],
            ['reglamento_id' => $ac055->id, 'descripcion' => 'Escrito de descargos', 'orden' => 3, 'activo' => false, 'es_critico' => false],
            ['reglamento_id' => $ac055->id, 'descripcion' => 'Pruebas de descargo', 'orden' => 4, 'activo' => false, 'es_critico' => false],
        ];

        foreach ($requisitos as $req) {
            CatalogoRequisito::updateOrCreate(
                ['reglamento_id' => $req['reglamento_id'], 'descripcion' => $req['descripcion']],
                $req
            );
        }

        $this->desactivarRequisitosAc022Obsoletos($ac022->id);
    }

    /**
     * Desactiva los requisitos de AC_022 que ya no forman parte del checklist
     * vigente, preservando las filas (y sus evaluaciones históricas) en BD.
     */
    private function desactivarRequisitosAc022Obsoletos(int $reglamentoId): void
    {
        $descripcionesVigentes = [
            'Identificación de la o el denunciante adjuntando fotocopia simple de la cédula de identidad. En caso que la denuncia sea presentada por la o el apoderado deberá acompañar en original su Poder Notariado.',
            'Identificación de la o el denunciado, señalando el cargo que ocupa.',
            'La denuncia deberá ser fundamentada, precisando de manera clara los hechos y su petición.',
            'Deberá acompañar la prueba o señalar específicamente dónde puede ser obtenida.',
            'La denuncia deberá guardar relación con la materia de control y fiscalización.',
            'Firma de la o el solicitante e información de contacto.',
        ];

        CatalogoRequisito::query()
            ->where('reglamento_id', $reglamentoId)
            ->where('activo', true)
            ->whereNotIn('descripcion', $descripcionesVigentes)
            ->update(['activo' => false]);
    }
}
