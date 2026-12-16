<?php

namespace App\Http\Requests;

use App\Models\Expediente;
use Illuminate\Foundation\Http\FormRequest;

class VistoBuenoPlanificacionRequest extends FormRequest
{
    /**
     * US-2.4: solo la Encargada activa registra el Visto Bueno de un MPA.
     */
    public function authorize(): bool
    {
        $expediente = $this->expedienteDeRuta();

        return $expediente !== null && $this->user()->can('aprobarPlanificacion', $expediente);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'adjunto' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.max' => 'La resolución del Visto Bueno no puede superar los :max caracteres.',
            'adjunto.mimes' => 'El documento adjunto debe ser un PDF.',
            'adjunto.max' => 'El documento adjunto no puede superar los 20 MB.',
        ];
    }

    private function expedienteDeRuta(): ?Expediente
    {
        $expediente = $this->route('expediente');

        if ($expediente instanceof Expediente) {
            return $expediente;
        }

        return is_numeric($expediente) ? Expediente::find((int) $expediente) : null;
    }
}
