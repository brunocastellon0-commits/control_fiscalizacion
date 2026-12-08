<?php

namespace App\Services;

use App\Models\Expediente;
use App\Models\Usuario;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Boleta de recepción entregada por Ventanilla al ciudadano al aperturar la
 * causa. Es una constancia informativa, no un actuado procesal.
 */
class BoletaAperturaService
{
    public function __construct(
        protected DocumentoPdfService $documentoPdf,
    ) {}

    /**
     * Genera, guarda y vincula la boleta al expediente.
     *
     * Debe invocarse dentro de la transacción de apertura: si falla la
     * persistencia de la ruta, el archivo físico se elimina y el caller
     * revierte la creación completa.
     */
    public function generar(Expediente $expediente, Usuario $ventanilla, ?string $rutaDestino = null): string
    {
        $expediente->loadMissing([
            'reglamento',
            'estadoActual',
            'creador',
            'partesVigentes',
        ]);

        $sello = $this->documentoPdf->sello($expediente, [
            'BOLETA_APERTURA',
            $ventanilla->id,
        ]);

        $contenido = $this->documentoPdf->renderizar('expedientes.boleta-apertura-pdf', array_merge(
            $this->documentoPdf->datosDocumento(
                $expediente,
                DocumentoPdfService::TIPO_BOLETA_APERTURA,
                $expediente->fecha_ingreso ?? now(),
            ),
            [
                'expediente' => $expediente,
                'sello' => $sello,
                'generadoPor' => trim(($ventanilla->nombres ?? '').' '.($ventanilla->apellidos ?? '')),
                'generadoEn' => now(),
            ],
        ));

        $ruta = $rutaDestino ?? $this->documentoPdf->rutaBoletaApertura($expediente);

        Storage::disk(DocumentoPdfService::DISCO)->put($ruta, $contenido);

        try {
            $expediente->forceFill(['boleta_apertura_path' => $ruta])->save();
        } catch (Throwable $e) {
            $this->documentoPdf->eliminar($ruta);

            throw $e;
        }

        return $ruta;
    }

    /**
     * Reconstruye una boleta ya emitida usando el funcionario que registró
     * la causa cuando no se especifica uno.
     */
    public function regenerar(Expediente $expediente, ?Usuario $ventanilla = null): string
    {
        $expediente->loadMissing('creador');
        $ventanilla ??= $expediente->creador;

        if ($ventanilla === null) {
            throw ValidationException::withMessages([
                'boleta_apertura' => 'No se encontró el funcionario que registró el expediente.',
            ]);
        }

        return $this->generar(
            $expediente,
            $ventanilla,
            filled($expediente->boleta_apertura_path) ? $expediente->boleta_apertura_path : null,
        );
    }

    public function descargar(Expediente $expediente): StreamedResponse
    {
        return $this->documentoPdf->descargar(
            $expediente->boleta_apertura_path,
            $this->documentoPdf->nombreBoletaApertura($expediente),
        );
    }

    public function mostrar(Expediente $expediente): StreamedResponse
    {
        return $this->documentoPdf->mostrar(
            $expediente->boleta_apertura_path,
            $this->documentoPdf->nombreBoletaApertura($expediente),
        );
    }

    /**
     * Vista HTML de la boleta para imprimir desde el navegador.
     *
     * Reutiliza la misma plantilla Blade con la que se generó el PDF, de modo
     * que el diálogo de impresión muestra exactamente el diseño institucional.
     */
    public function vistaImpresion(Expediente $expediente): View
    {
        $expediente->loadMissing([
            'reglamento',
            'estadoActual',
            'creador',
            'partesVigentes',
        ]);

        $generadoPor = trim(($expediente->creador?->nombres ?? '').' '.($expediente->creador?->apellidos ?? ''));

        return view('expedientes.boleta-apertura-pdf', array_merge(
            $this->documentoPdf->datosDocumento(
                $expediente,
                DocumentoPdfService::TIPO_BOLETA_APERTURA,
                $expediente->fecha_ingreso ?? now(),
            ),
            [
                'expediente' => $expediente,
                'sello' => '',
                'generadoPor' => $generadoPor ?: 'Funcionario del sistema',
                'generadoEn' => now(),
            ],
        ));
    }
}
