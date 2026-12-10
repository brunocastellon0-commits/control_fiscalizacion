<?php

namespace App\Http\Controllers;

use App\Http\Resources\ExpedienteUnidadResource;
use App\Models\Expediente;
use App\Services\TransferenciaUnidadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadExternaController extends Controller
{
    /**
     * Bandeja de entrada de la unidad del usuario: causas actualmente
     * remitidas a ella (estado REMITIDO_UNIDAD_EXTERNA con una remisión
     * abierta hacia su unidad). Solo lectura.
     */
    public function bandeja(Request $request): AnonymousResourceCollection
    {
        $this->authorize('bandejaUnidadExterna', Expediente::class);

        $filtros = $request->validate([
            'busqueda' => ['nullable', 'string', 'max:120'],
        ]);

        $unidadId = (int) $request->user()->unidad_id;

        // La última transferencia del expediente (id máximo) debe ser una
        // remisión hacia mi unidad: si la causa ya fue devuelta y remitida
        // a otra unidad, sale de mi bandeja aunque conserve remisiones
        // antiguas hacia mí.
        $expedientes = Expediente::query()
            ->whereHas('estadoActual', fn ($consulta) => $consulta
                ->where('codigo', TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA))
            ->whereExists(function ($consulta) use ($unidadId): void {
                $consulta->selectRaw('1')
                    ->from('transferencias_unidad as tu')
                    ->whereColumn('tu.expediente_id', 'expedientes.id')
                    ->where('tu.id', function ($subconsulta) {
                        $subconsulta->selectRaw('MAX(tumax.id)')
                            ->from('transferencias_unidad as tumax')
                            ->whereColumn('tumax.expediente_id', 'expedientes.id');
                    })
                    ->where('tu.tipo', TransferenciaUnidadService::TIPO_REMISION)
                    ->where('tu.unidad_id', $unidadId);
            })
            ->when($filtros['busqueda'] ?? null, function ($consulta, string $busqueda): void {
                $consulta->where(function ($consultaFiltro) use ($busqueda): void {
                    $consultaFiltro->where('nured_code', 'like', '%'.$busqueda.'%')
                        ->orWhere('resumen_hechos', 'like', '%'.$busqueda.'%');
                });
            })
            ->with([
                'reglamento',
                'estadoActual',
                'transferenciasUnidad' => fn ($consulta) => $consulta
                    ->where('unidad_id', $unidadId)
                    ->orderByDesc('fecha')
                    ->with(['actuado.adjuntos', 'actuado.tipoActuado', 'actuado.usuario.rol', 'actuado.usuario.unidad', 'unidad']),
            ])
            ->orderByDesc('fecha_ingreso')
            ->paginate(15);

        return ExpedienteUnidadResource::collection($expedientes);
    }

    /**
     * Detalle de solo lectura de un expediente recibido por la unidad del
     * usuario (política verDetalleUnidadExterna). No expone el listado
     * completo de actuados ni plazos: solo la cadena de la derivación
     * (solicitud → visto bueno → remisión → recepción) y el resumen CTR-10
     * para que la unidad comprenda la causa recibida. La escritura la
     * registra la Encargada.
     */
    public function show(Request $request, Expediente $expediente): JsonResource
    {
        $this->authorize('verDetalleUnidadExterna', $expediente);

        $unidadId = (int) $request->user()->unidad_id;

        return new ExpedienteUnidadResource($expediente->load([
            'reglamento',
            'estadoActual',
            'transferenciasUnidad' => fn ($consulta) => $consulta
                ->where('unidad_id', $unidadId)
                ->orderByDesc('fecha')
                ->with(['actuado.adjuntos', 'actuado.tipoActuado', 'actuado.usuario.rol', 'actuado.usuario.unidad', 'unidad']),
            'actuados' => fn ($consulta) => $consulta
                ->orderBy('fecha_hora')
                ->with(['tipoActuado', 'adjuntos', 'usuario.rol']),
        ]));
    }
}
