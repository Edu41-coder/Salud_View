<?php

namespace App\Http\Requests;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Enums\Sexo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PacienteRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ci' => preg_replace('/\D/', '', (string) $this->ci) ?: null,
            'ci_complemento' => strtoupper(trim((string) $this->ci_complemento)),
            'celular' => preg_replace('/\D/', '', (string) $this->celular) ?: null,
            'sin_documento' => $this->boolean('sin_documento'),
            'acepta_avisos' => $this->boolean('acepta_avisos'),
        ]);
    }

    public function rules(): array
    {
        $conDocumento = ! $this->boolean('sin_documento');

        return [
            'sin_documento' => ['boolean'],
            'ci' => array_filter([
                $conDocumento ? 'required' : 'nullable',
                'digits_between:4,10',
                $conDocumento ? Rule::unique('pacientes')
                    ->where('ci_complemento', $this->ci_complemento)
                    ->ignore($this->route('paciente')) : null,
            ]),
            'ci_complemento' => ['nullable', 'regex:/^[0-9A-Z]{1,2}$/'],
            'ci_expedido' => [$conDocumento ? 'required' : 'nullable', Rule::enum(Departamento::class)],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['nullable', 'required_without:apellido_materno', 'string', 'max:60'],
            'apellido_materno' => ['nullable', 'string', 'max:60'],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'sexo' => ['required', Rule::enum(Sexo::class)],
            'celular' => ['nullable', 'regex:/^[67]\d{7}$/'],
            'acepta_avisos' => ['boolean'],
            'idioma' => ['required', Rule::enum(Idioma::class)],
            'direccion' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'ci.unique' => 'Ya existe un paciente con ese CI y complemento. Búscalo en la lista de pacientes.',
            'ci_complemento.regex' => 'El complemento son 1 o 2 caracteres (ej.: 1B).',
            'celular.regex' => 'El celular debe tener 8 dígitos y empezar con 6 o 7.',
            'apellido_paterno.required_without' => 'Indica al menos un apellido.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ];
    }
}
