<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\Expediente;
use App\Models\Usuario;

/**
 * Carátula de recepción del expediente en la bandeja del funcionario asignado.
 *
 * Es el documento que respalda el actuado ACT_RECEPCION_BANDEJA (el primer
 * actuado posterior al sorteo). Se genera en la primera apertura y se adjunta
 * al propio actuado con la misma cadena de custodia que cualquier adjunto.
 *
 * Debe invocarse dentro de la transacción de la recepción: si el render o la
 * persistencia fallan, el caller revierte el actuado y la recepción para que
 * pueda reintentarse en una próxima apertura.
 */
class CaratulaRecepcionService
{
    public function __construct(
        protected DocumentoPdfService $documentoPdf,
        protected AdjuntoService $adjuntoService,
    ) {}

    public function generar(Expediente $expediente, Actuado $actuado, Usuario $funcionario): Adjunto
    {
        $expediente->loadMissing([
            'padre',
            'hijos',
            'partesVigentes',
            'reglamento',
            'estadoActual',
            'creador',
        ]);

        $sello = $this->documentoPdf->sello($expediente, [
            'RECEPCION_BANDEJA',
            (string) $actuado->id,
            (string) $funcionario->id,
        ]);

        $contenido = $this->documentoPdf->renderizar('expedientes.caratula-pdf', array_merge($this->documentoPdf->datosInstitucionales(), [
            'expediente' => $expediente,
            'sello' => $sello,
            'logo' => $this->documentoPdf->logoLoginBase64(),
            'generadoPor' => trim(($funcionario->nombres ?? '').' '.($funcionario->apellidos ?? '')),
            'generadoEn' => now(),
            'qr' => null,
            'urlVerificacion' => '',
            'etiquetaTipoDocumento' => 'Carátula oficial - Foja Cero',
            'fechaDocumento' => now(),
        ]));

        return $this->adjuntoService->guardarContenidoParaActuado(
            actuado: $actuado,
            contenido: $contenido,
            nombreOriginal: 'caratula-recepcion-'.$this->codigoSeguro($expediente).'.pdf',
            subidoPor: $funcionario,
        );
    }

    protected function codigoSeguro(Expediente $expediente): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]/', '-', $expediente->nured_code);
    }
}
