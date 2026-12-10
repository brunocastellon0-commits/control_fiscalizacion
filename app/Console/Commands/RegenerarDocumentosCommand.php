<?php

namespace App\Console\Commands;

use App\Models\Expediente;
use App\Services\BoletaAperturaService;
use App\Services\DocumentoPdfService;
use App\Services\FichaSorteoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('documentos:regenerar {--expediente= : ID del expediente} {--tipo=todos : boleta, ficha o todos}')]
#[Description('Regenera las boletas de apertura y fichas de sorteo con el diseño institucional actual.')]
class RegenerarDocumentosCommand extends Command
{
    public function handle(
        BoletaAperturaService $boletaAperturaService,
        FichaSorteoService $fichaSorteoService,
    ): int {
        $tipo = (string) $this->option('tipo');

        if (! in_array($tipo, [
            DocumentoPdfService::TIPO_BOLETA_APERTURA,
            DocumentoPdfService::TIPO_FICHA_SORTEO,
            'todos',
        ], true)) {
            $this->error('El tipo debe ser boleta, ficha o todos.');

            return self::FAILURE;
        }

        $expedienteId = $this->option('expediente');
        $documentos = $tipo === 'todos'
            ? [DocumentoPdfService::TIPO_BOLETA_APERTURA, DocumentoPdfService::TIPO_FICHA_SORTEO]
            : [$tipo];

        if (filled($expedienteId)) {
            if (! ctype_digit((string) $expedienteId)) {
                $this->error('El expediente debe ser un ID numérico.');

                return self::FAILURE;
            }

            $expediente = Expediente::find((int) $expedienteId);

            if ($expediente === null) {
                $this->error("No existe el expediente {$expedienteId}.");

                return self::FAILURE;
            }

            $resultado = $this->regenerarExpediente(
                $expediente,
                $documentos,
                soloExistentes: false,
                boletaAperturaService: $boletaAperturaService,
                fichaSorteoService: $fichaSorteoService,
            );

            return $resultado['errores'] > 0 ? self::FAILURE : self::SUCCESS;
        }

        $consulta = Expediente::query();

        if ($tipo === DocumentoPdfService::TIPO_BOLETA_APERTURA) {
            $consulta->whereNotNull('boleta_apertura_path');
        } elseif ($tipo === DocumentoPdfService::TIPO_FICHA_SORTEO) {
            $consulta->whereNotNull('ficha_sorteo_path');
        } else {
            $consulta->where(function ($query): void {
                $query->whereNotNull('boleta_apertura_path')
                    ->orWhereNotNull('ficha_sorteo_path');
            });
        }

        $regenerados = 0;
        $errores = 0;

        $consulta->chunkById(100, function ($expedientes) use (
            $documentos,
            $boletaAperturaService,
            $fichaSorteoService,
            &$regenerados,
            &$errores,
        ): void {
            foreach ($expedientes as $expediente) {
                $resultado = $this->regenerarExpediente(
                    $expediente,
                    $documentos,
                    soloExistentes: true,
                    boletaAperturaService: $boletaAperturaService,
                    fichaSorteoService: $fichaSorteoService,
                );

                $regenerados += $resultado['regenerados'];
                $errores += $resultado['errores'];
            }
        });

        $this->info("Documentos regenerados: {$regenerados}.");

        if ($errores > 0) {
            $this->warn("No se pudieron regenerar {$errores} documento(s).");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $documentos
     * @return array{regenerados: int, errores: int}
     */
    private function regenerarExpediente(
        Expediente $expediente,
        array $documentos,
        bool $soloExistentes,
        BoletaAperturaService $boletaAperturaService,
        FichaSorteoService $fichaSorteoService,
    ): array {
        $regenerados = 0;
        $errores = 0;

        foreach ($documentos as $documento) {
            $campo = $documento === DocumentoPdfService::TIPO_BOLETA_APERTURA
                ? 'boleta_apertura_path'
                : 'ficha_sorteo_path';

            if ($soloExistentes && blank($expediente->{$campo})) {
                continue;
            }

            try {
                if ($documento === DocumentoPdfService::TIPO_BOLETA_APERTURA) {
                    $boletaAperturaService->regenerar($expediente);
                } else {
                    $fichaSorteoService->regenerar($expediente);
                }

                $this->line("Expediente {$expediente->nured_code}: {$documento} regenerado.");
                $regenerados++;
            } catch (Throwable $e) {
                report($e);
                $this->error("Expediente {$expediente->nured_code}: no se pudo regenerar {$documento} ({$e->getMessage()}).");
                $errores++;
            }
        }

        return compact('regenerados', 'errores');
    }
}
