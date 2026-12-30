<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Reemplaza los requisitos de admisibilidad del Acuerdo 22 (AC_022_2018)
     * por los 6 requisitos vigentes. Los requisitos anteriores se desactivan
     * (activo=false) para conservar el historial y las evaluaciones asociadas;
     * no se elimina ninguna fila.
     */
    public function up(): void
    {
        $reglamentoId = DB::table('reglamentos')
            ->where('codigo', 'AC_022_2018')
            ->value('id');

        if ($reglamentoId === null) {
            return;
        }

        $nuevos = $this->requisitosVigentes();

        DB::transaction(function () use ($reglamentoId, $nuevos): void {
            $descripcionesVigentes = array_column($nuevos, 'descripcion');

            DB::table('catalogo_requisitos')
                ->where('reglamento_id', $reglamentoId)
                ->where('activo', true)
                ->whereNotIn('descripcion', $descripcionesVigentes)
                ->update(['activo' => false]);

            foreach ($nuevos as $requisito) {
                $existente = DB::table('catalogo_requisitos')
                    ->where('reglamento_id', $reglamentoId)
                    ->where('descripcion', $requisito['descripcion'])
                    ->exists();

                $datos = [
                    'orden' => $requisito['orden'],
                    'activo' => true,
                    'es_critico' => $requisito['es_critico'],
                ];

                if ($existente) {
                    DB::table('catalogo_requisitos')
                        ->where('reglamento_id', $reglamentoId)
                        ->where('descripcion', $requisito['descripcion'])
                        ->update($datos);
                } else {
                    DB::table('catalogo_requisitos')->insert([
                        'reglamento_id' => $reglamentoId,
                        'descripcion' => $requisito['descripcion'],
                        ...$datos,
                    ]);
                }
            }
        });
    }

    /**
     * Revierte al set anterior de 3 requisitos del Acuerdo 22, desactivando
     * los 6 vigentes sin borrar filas.
     */
    public function down(): void
    {
        $reglamentoId = DB::table('reglamentos')
            ->where('codigo', 'AC_022_2018')
            ->value('id');

        if ($reglamentoId === null) {
            return;
        }

        $anteriores = $this->requisitosAnteriores();
        $vigentes = $this->requisitosVigentes();

        DB::transaction(function () use ($reglamentoId, $anteriores, $vigentes): void {
            $descripcionesVigentes = array_column($vigentes, 'descripcion');

            DB::table('catalogo_requisitos')
                ->where('reglamento_id', $reglamentoId)
                ->whereIn('descripcion', $descripcionesVigentes)
                ->update(['activo' => false]);

            foreach ($anteriores as $requisito) {
                DB::table('catalogo_requisitos')
                    ->where('reglamento_id', $reglamentoId)
                    ->where('descripcion', $requisito['descripcion'])
                    ->update([
                        'orden' => $requisito['orden'],
                        'activo' => true,
                        'es_critico' => $requisito['es_critico'],
                    ]);
            }
        });
    }

    /**
     * @return array<int, array{descripcion: string, orden: int, es_critico: bool}>
     */
    private function requisitosVigentes(): array
    {
        return [
            [
                'descripcion' => 'Identificación de la o el denunciante adjuntando fotocopia simple de la cédula de identidad. En caso que la denuncia sea presentada por la o el apoderado deberá acompañar en original su Poder Notariado.',
                'orden' => 1,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'Identificación de la o el denunciado, señalando el cargo que ocupa.',
                'orden' => 2,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'La denuncia deberá ser fundamentada, precisando de manera clara los hechos y su petición.',
                'orden' => 3,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'Deberá acompañar la prueba o señalar específicamente dónde puede ser obtenida.',
                'orden' => 4,
                'es_critico' => false,
            ],
            [
                'descripcion' => 'La denuncia deberá guardar relación con la materia de control y fiscalización.',
                'orden' => 5,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'Firma de la o el solicitante e información de contacto.',
                'orden' => 6,
                'es_critico' => true,
            ],
        ];
    }

    /**
     * @return array<int, array{descripcion: string, orden: int, es_critico: bool}>
     */
    private function requisitosAnteriores(): array
    {
        return [
            [
                'descripcion' => 'Formulario de denuncia debidamente llenado',
                'orden' => 1,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'Documento de identidad del denunciante',
                'orden' => 2,
                'es_critico' => true,
            ],
            [
                'descripcion' => 'Pruebas documentales de respaldo',
                'orden' => 3,
                'es_critico' => false,
            ],
        ];
    }
};
