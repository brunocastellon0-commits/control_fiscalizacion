<?php

namespace App\Http\Requests;

use App\Models\Expediente;
use App\Models\Unidad;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RemitirUnidadRequest extends FormRequest
{
    /**
     * RF-05 / CTR-04 (B2.1): solo la Encargada activa remite una causa no
     * final y aún no remitida (política remitirUnidad).
     */
    public function authorize(): bool
    {
        $expediente = $this->expedienteDeRuta();

        return $expediente !== null && $this->user()?->can('remitirUnidad', $expediente) === true;
    }

    /**
     * La remisión exige una unidad externa activa y un motivo (mín. 20
     * caracteres, misma exigencia que la nota de remisión a Transparencia).
     * Control y Fiscalización no es destino válido: es la unidad de origen
     * (remitir a la propia unidad no tiene sentido y rompería la bandeja
     * de entrada de las unidades externas).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unidad_id' => [
                'required',
                'integer',
                Rule::exists('unidades', 'id')->where(fn ($query) => $query
                    ->where('activa', true)
                    ->where('codigo', '!=', Unidad::CODIGO_CONTROL)),
            ],
            'motivo' => ['required', 'string', 'min:20', 'max:5000'],
            'adjunto' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unidad_id.required' => 'La unidad de destino es obligatoria.',
            'unidad_id.exists' => 'La unidad de destino no existe, está inactiva o no es una unidad externa.',
            'motivo.required' => 'El motivo de la remisión es obligatorio.',
            'motivo.min' => 'El motivo debe tener al menos :min caracteres.',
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
