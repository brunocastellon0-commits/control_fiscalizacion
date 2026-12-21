<?php

namespace App\Http\Requests;

use App\Models\CatalogoActuado;
use App\Models\CatalogoTipoPlazo;
use App\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCatalogoActuadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario !== null
            && $usuario->activo
            && ($usuario->rol?->codigo ?? null) === Rol::CODIGO_ADMIN;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9_]+$/', 'unique:catalogo_actuados,codigo'],
            'nombre' => ['required', 'string', 'max:150'],
            'fase' => ['required', 'string', Rule::in(CatalogoActuado::FASES)],
            'rol_id' => ['nullable', 'integer', 'exists:roles,id'],
            'reglamento_id' => ['nullable', 'integer', 'exists:reglamentos,id'],
            'estado_origen_id' => ['nullable', 'integer', 'exists:catalogo_estados,id'],
            'estado_destino_id' => ['nullable', 'integer', 'exists:catalogo_estados,id'],
            'es_automatico' => ['sometimes', 'boolean'],
            'requiere_adjunto' => ['sometimes', 'boolean'],
            'descripcion' => ['nullable', 'string', 'max:65535'],
            'activo' => ['sometimes', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'abre_tipo_plazo' => ['nullable', 'string', CatalogoTipoPlazo::ruleActivo()],
            'cierra_tipos_plazo' => ['nullable', 'array'],
            'cierra_tipos_plazo.*' => ['string', 'distinct', CatalogoTipoPlazo::ruleActivo()],
            'roles_asignados' => ['nullable', 'array'],
            'roles_asignados.*.rol_id' => ['required', 'integer', 'exists:roles,id'],
            'roles_asignados.*.reglamento_id' => ['nullable', 'integer', 'exists:reglamentos,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $asignaciones = $this->input('roles_asignados', []);
            if (! is_array($asignaciones)) {
                return;
            }
            $seen = [];
            foreach ($asignaciones as $index => $asignacion) {
                if (! is_array($asignacion)) {
                    continue;
                }
                $rolId = $asignacion['rol_id'] ?? null;
                $reglamentoId = $asignacion['reglamento_id'] ?? null;
                $key = $rolId.'|'.($reglamentoId ?? 'null');
                if (isset($seen[$key])) {
                    $validator->errors()->add("roles_asignados.$index.rol_id", 'La combinaci?n rol/reglamento est? duplicada.');
                }
                $seen[$key] = true;
            }
        });
    }
}
