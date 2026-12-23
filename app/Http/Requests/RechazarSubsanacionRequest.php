<?php

namespace App\Http\Requests;

use App\Models\Expediente;
use Illuminate\Foundation\Http\FormRequest;

class RechazarSubsanacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $expediente = $this->expedienteDeRuta();

        return $expediente !== null && $this->user()->can('rechazarSubsanacion', $expediente);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:5000'],
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*.requisito_id' => ['required', 'integer', 'distinct', 'exists:catalogo_requisitos,id,activo,1'],
            'documentos.*.archivo' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'documentos.required' => 'Debe adjuntar el PDF del documento de rechazo o de lo presentado.',
            'documentos.*.archivo.required' => 'Debe adjuntar el archivo PDF.',
            'documentos.*.archivo.file' => 'El archivo no se pudo cargar. Verifique que sea un PDF válido.',
            'documentos.*.archivo.uploaded' => 'No se pudo subir el archivo. Verifique que sea un PDF válido y que no supere el tamaño permitido por el servidor.',
            'documentos.*.archivo.mimes' => 'Cada documento debe estar en formato PDF.',
            'documentos.*.archivo.max' => 'Cada PDF no puede superar los 10 MB.',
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
