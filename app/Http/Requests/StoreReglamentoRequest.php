<?php

namespace App\Http\Requests;

use App\Models\Reglamento;
use App\Models\Rol;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReglamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gestionar', Reglamento::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'nombre' => ['required', 'string', 'max:150'],
            'version' => ['required', 'string', 'max:20'],
            'vigente_desde' => ['required', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'rol_sorteo_id' => ['nullable', 'integer', Rule::exists('roles', 'id')->whereIn('codigo', [Rol::CODIGO_TECNICO, Rol::CODIGO_AUD_JURIDICO, Rol::CODIGO_AUD_FINANCIERO])],
            'documento' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $existe = Reglamento::query()
                ->where('codigo', $this->input('codigo'))
                ->where('version', $this->input('version'))
                ->exists();
            if ($existe) {
                $validator->errors()->add('version', 'Ya existe un reglamento con ese código y versión.');
            }
        });
    }
}
