<?php

namespace App\Services;

use App\Models\Actuado;
use App\Models\CatalogoRequisito;
use App\Models\EvaluacionAdmisibilidad;
use App\Models\Expediente;
use App\Models\Plazo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Formato de rechazo de admisibilidad: documento que se entrega al
 * interesado con el motivo del rechazo (requisitos críticos ausentes), los
 * requisitos faltantes, el plazo de 1 día hábil para remitir la impugnación
 * (RN-08) y el sello de verificación.
 *
 * On-demand: no se persiste en disco bajo petición; el PDF se renderiza y se
 * persiste en `formatos/{expediente_id}/` al momento de emitir el actuado.
 */
class FormatoRechazoService
{
    public const CODIGO_ACT_RECHAZO = 'ACT_RECHAZO';

    public const CODIGO_ACT_SUBSANACION_RECHAZADA = 'ACT_SUBSANACION_RECHAZADA';

    public function __construct(
        protected DocumentoPdfService $documentoPdf,
    ) {}

    public function descargar(Expediente $expediente, Actuado $actuado): Response
    {
        return Pdf::loadView('expedientes.formato-rechazo-pdf', $this->datos($expediente, $actuado))
            ->setPaper('a4', 'portrait')
            ->download($this->nombreFormato($expediente));
    }

    public function mostrar(Expediente $expediente, Actuado $actuado): Response
    {
        return Pdf::loadView('expedientes.formato-rechazo-pdf', $this->datos($expediente, $actuado))
            ->setPaper('a4', 'portrait')
            ->stream($this->nombreFormato($expediente));
    }

    public function vistaImpresion(Expediente $expediente, Actuado $actuado): View
    {
        return view('expedientes.formato-rechazo-pdf', $this->datos($expediente, $actuado));
    }

    /**
     * @return array<string, mixed>
     */
    public function datos(Expediente $expediente, Actuado $actuado): array
    {
        $expediente->loadMissing([
            'reglamento',
            'estadoActual',
            'creador',
            'partesVigentes',
        ]);
        $actuado->loadMissing(['tipoActuado', 'usuario.rol', 'adjuntos']);

        $esSubsanacion = $actuado->tipoActuado?->codigo === self::CODIGO_ACT_SUBSANACION_RECHAZADA;

        $faltantes = $esSubsanacion
            ? collect()
            : EvaluacionAdmisibilidad::where('actuado_id', $actuado->id)
                ->where('cumple', false)
                ->with('requisito')
                ->orderBy('id')
                ->get();

        $motivo = $esSubsanacion ? ($actuado->contenido['motivo'] ?? null) : null;

        $requisitosSubsanacion = $esSubsanacion
            ? CatalogoRequisito::whereIn('id', (array) ($actuado->contenido['requisitos'] ?? []))
                ->orderBy('orden')
                ->get()
            : collect();

        $plazo = Plazo::where('expediente_id', $expediente->id)
            ->where('actuado_disparador_id', $actuado->id)
            ->where('tipo_plazo', 'IMPUGNACION_REMITIR')
            ->latest('id')
            ->first();

        return array_merge($this->documentoPdf->datosInstitucionales(), [
            'expediente' => $expediente,
            'actuado' => $actuado,
            'documentoAdjunto' => $actuado->adjuntos->first(),
            'esSubsanacion' => $esSubsanacion,
            'motivo' => $motivo,
            'requisitosSubsanacion' => $requisitosSubsanacion,
            'faltantes' => $faltantes,
            'plazo' => $plazo,
            'sello' => $this->documentoPdf->sello($expediente, [
                'FORMATO_RECHAZO',
                $actuado->id,
                $actuado->hash_actuado,
            ]),
            'logo' => $this->documentoPdf->logoLoginBase64(),
            'qr' => null,
            'urlVerificacion' => '',
            'etiquetaTipoDocumento' => 'Formato de rechazo',
            'fechaDocumento' => $actuado->fecha_hora ?? now(),
            'generadoEn' => now(),
        ]);
    }

    /**
     * Persiste el PDF del formato en `formatos/{expediente_id}/` al emitirse
     * el actuado: instantánea del documento entregado al interesado.
     */
    public function persistir(Expediente $expediente, Actuado $actuado): string
    {
        $contenido = $this->documentoPdf->renderizar(
            'expedientes.formato-rechazo-pdf',
            $this->datos($expediente, $actuado),
        );

        return $this->documentoPdf->guardar($expediente, 'formatos', 'formato-rechazo.pdf', $contenido);
    }

    private function nombreFormato(Expediente $expediente): string
    {
        return 'formato-rechazo-'.(string) preg_replace('/[^A-Za-z0-9_-]/', '-', $expediente->nured_code).'.pdf';
    }
}
