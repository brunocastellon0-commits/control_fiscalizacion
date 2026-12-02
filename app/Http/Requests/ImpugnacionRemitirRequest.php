<?php

namespace App\Http\Requests;

use App\Models\Expediente;
use Illuminate\Foundation\Http\FormRequest;

class ImpugnacionRemitirRequest extends FormRequest
{
    /**
     * RN-08: solo el operador con asignación activa de un expediente en
     * RECHAZADO puede remitir la impugnación para su resolución.
     */
    public function authorize(): bool
    {
        $expediente = $this->expedienteDeRuta();

        return $expediente !== null && $this->user()->can('remitirImpugnacion', $expediente);
    }

    /**
     * Reglas de validación del acto de remisión: el PDF de la impugnación
     * presentada por el ciudadano es obligatorio (RN-08).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'descripcion' => 'required|string|min:10|max:5000',
            'archivo' => 'required|file|mimes:pdf|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'descripcion.required' => 'La descripción de la remisión es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos :min caracteres.',
            'archivo.required' => 'Debe adjuntar el PDF de la impugnación presentada por el ciudadano.',
            'archivo.mimes' => 'El documento de la impugnación debe ser un PDF.',
            'archivo.max' => 'El PDF de la impugnación no puede superar los 10 MB.',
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
