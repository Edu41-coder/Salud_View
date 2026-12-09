<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CentroServicioRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['prefijo_turno' => strtoupper(trim((string) $this->prefijo_turno))]);
    }

    public function rules(): array
    {
        $centroId = $this->user()->centro_id;
        $actual = $this->route('centroServicio');

        return [
            'servicio_id' => [
                'required', 'uuid',
                Rule::exists('servicios', 'id')->where('activo', true)->whereNull('deleted_at'),
                Rule::unique('centro_servicio')->where('centro_id', $centroId)->ignore($actual),
            ],
            'prefijo_turno' => [
                'required', 'regex:/^[A-Z]{1,2}$/',
                Rule::unique('centro_servicio')->where('centro_id', $centroId)->ignore($actual),
            ],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'servicio_id.unique' => 'Este servicio ya está habilitado en el centro.',
            'prefijo_turno.regex' => 'La letra de turno debe ser una o dos letras (ej.: A).',
            'prefijo_turno.unique' => 'Otro servicio del centro ya usa esa letra de turno.',
        ];
    }
}
