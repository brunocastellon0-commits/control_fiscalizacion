<?php

namespace App\Services;

use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\SorteoPeso;
use App\Models\Usuario;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sorteo probabilístico no predictivo basado en pesos por especialidad.
 *
 * Modelo SIREJ (órgano Judicial de Bolivia) adaptado: la Encargada ya no
 * elige destinatario; el sistema balancea la carga por reglamento usando la
 * tabla `sorteo_pesos` (desacoplada del COUNT de expedientes).
 *
 * SimpleRandom: TICKETS = (peso_maximo - peso_candidato) + 1, de modo que
 * el menos cargado tiene más tickets pero el más cargado conserva una
 * posibilidad remota (el "+1"), evitando previsibilidad absoluta.
 */
class SorteoAlgorithmService
{
    /**
     * Mapeo reglamento -> rol (fallback legacy cuando el reglamento no tiene rol_sorteo_id configurado).
     */
    protected const MAPA_REGLAMENTO_ROL = [
        Reglamento::CODIGO_AC_022 => Rol::CODIGO_TECNICO,
        Reglamento::CODIGO_AC_054 => Rol::CODIGO_AUD_JURIDICO,
        Reglamento::CODIGO_AC_055 => Rol::CODIGO_AUD_FINANCIERO,
    ];

    /**
     * @param  Closure(int): int|null  $randomInt  RNG inyectable para tests deterministas.
     */
    public function __construct(
        protected ?Closure $randomInt = null,
    ) {}

    /**
     * Ejecuta el sorteo ciego: selecciona el ganador entre los candidatos
     * válidos de la vía e incrementa su peso (+1) para ese reglamento.
     *
     * Debe ejecutarse dentro de la transacción del llamador (ejecutarSorteo)
     * para que el incremento de peso se revierta si el sorteo falla.
     */
    public function sortear(Expediente $expediente): Usuario
    {
        $candidatos = $this->candidatos($expediente);

        if ($candidatos->isEmpty()) {
            throw ValidationException::withMessages([
                'expediente' => 'No hay funcionarios activos disponibles para el reglamento '.($expediente->reglamento?->codigo ?? 'sin reglamento'),
            ]);
        }

        $entradas = $this->calcularTickets($candidatos, $expediente->reglamento_id);
        $ganador = $this->seleccionarGanador($entradas);

        $this->incrementarPeso($ganador, $expediente->reglamento_id);

        return $ganador;
    }

    /**
     * Resuelve el rol participante según el reglamento del expediente.
     */
    public function rolParaReglamento(Reglamento $reglamento): string
    {
        $rolSorteo = $reglamento->relationLoaded('rolSorteo') ? $reglamento->rolSorteo : $reglamento->rolSorteo()->first();
        $codigo = $rolSorteo?->codigo ?? (static::MAPA_REGLAMENTO_ROL[$reglamento->codigo] ?? null);

        if (! in_array($codigo, [Rol::CODIGO_TECNICO, Rol::CODIGO_AUD_JURIDICO, Rol::CODIGO_AUD_FINANCIERO], true)) {
            throw ValidationException::withMessages([
                'reglamento' => 'El reglamento no tiene un rol de sorteo válido configurado (Técnico, Auditor Jurídico o Auditor Financiero).',
            ]);
        }

        return $codigo;
    }

    /**
     * Candidatos activos del rol correspondiente al reglamento del expediente.
     *
     * @return Collection<int, Usuario>
     */
    public function candidatos(Expediente $expediente): Collection
    {
        $reglamento = $expediente->reglamento;

        if ($reglamento === null) {
            throw ValidationException::withMessages([
                'reglamento' => 'El expediente no tiene reglamento asignado para el sorteo.',
            ]);
        }

        $codigoRol = $expediente->expediente_padre_id !== null
            ? Rol::CODIGO_AUD_JURIDICO
            : $this->rolParaReglamento($reglamento);

        return Usuario::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($query) => $query->where('codigo', $codigoRol))
            ->orderBy('id')
            ->get();
    }

    /**
     * Calcula los tickets de probabilidad de cada candidato usando la
     * fórmula TICKETS = (peso_maximo - peso_candidato) + 1.
     *
     * @param  Collection<int, Usuario>  $candidatos
     * @return array<int, array{usuario: Usuario, peso: int, tickets: int}>
     */
    public function calcularTickets(Collection $candidatos, int $reglamentoId): array
    {
        $pesos = SorteoPeso::query()
            ->whereIn('usuario_id', $candidatos->pluck('id'))
            ->where('reglamento_id', $reglamentoId)
            ->pluck('peso', 'usuario_id');

        $pesoMaximo = $candidatos->max(
            fn (Usuario $usuario) => (int) $pesos->get($usuario->id, 0),
        );

        return $candidatos
            ->map(fn (Usuario $usuario) => [
                'usuario' => $usuario,
                'peso' => (int) $pesos->get($usuario->id, 0),
                'tickets' => ($pesoMaximo - (int) $pesos->get($usuario->id, 0)) + 1,
            ])
            ->values()
            ->all();
    }

    /**
     * Selecciona un ganador al azar ponderado por tickets.
     *
     * @param  array<int, array{usuario: Usuario, peso: int, tickets: int}>  $entradas
     */
    protected function seleccionarGanador(array $entradas): Usuario
    {
        $totalTickets = array_sum(array_column($entradas, 'tickets'));
        $random = $this->randomInt
            ? ($this->randomInt)($totalTickets)
            : random_int(1, $totalTickets);

        $acumulado = 0;

        foreach ($entradas as $entrada) {
            $acumulado += $entrada['tickets'];

            if ($random <= $acumulado) {
                return $entrada['usuario'];
            }
        }

        return $entradas[array_key_last($entradas)]['usuario'];
    }

    /**
     * Incrementa el peso del ganador (+1) para ese reglamento. El upsert
     * atómico con ON DUPLICATE KEY UPDATE es compatible con MySQL/InnoDB y
     * evita colisiones bajo sorteo en lote.
     */
    protected function incrementarPeso(Usuario $ganador, int $reglamentoId): void
    {
        DB::statement(
            'INSERT INTO `sorteo_pesos` (`usuario_id`, `reglamento_id`, `peso`, `created_at`, `updated_at`) '
                .'VALUES (?, ?, 1, NOW(), NOW()) '
                .'ON DUPLICATE KEY UPDATE `peso` = `peso` + 1, `updated_at` = NOW()',
            [$ganador->id, $reglamentoId],
        );
    }
}
