<?php

namespace App\Http\Controllers;

use App\Models\Adjunto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdjuntoController extends Controller
{
    /**
     * Descarga de un adjunto (RF-03 + bandeja de unidad externa). Quien
     * puede ver el expediente baja cualquier adjunto; una unidad externa
     * solo los del actuado de su remisión/recepción y los de la solicitud
     * de incompetencia vinculada (ExpedientePolicy::descargarAdjunto).
     * Con `?inline=1` se sirve inline (Content-Disposition: inline) para
     * el visor en nueva pestaña; sin el parámetro se comporta como
     * descarga (attachment).
     */
    public function descargar(Request $request, Adjunto $adjunto): StreamedResponse
    {
        $expediente = $adjunto->actuado?->expediente;

        abort_if($expediente === null, 404, 'Adjunto sin expediente asociado.');

        $this->authorize('descargarAdjunto', [$expediente, $adjunto]);

        if (! Storage::disk('local')->exists($adjunto->ruta_almacenamiento)) {
            abort(404, 'El archivo adjunto no esta disponible.');
        }

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response(
                $adjunto->ruta_almacenamiento,
                $adjunto->nombre_original,
                ['Content-Type' => $adjunto->mime_type ?: 'application/pdf'],
            );
        }

        return Storage::disk('local')->download(
            $adjunto->ruta_almacenamiento,
            $adjunto->nombre_original,
        );
    }
}
