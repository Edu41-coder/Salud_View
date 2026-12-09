<?php

namespace App\Http\Requests;

use App\Enums\Departamento;
use App\Enums\TipoCentro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CentroRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['codigo' => strtoupper(trim((string) $this->codigo))]);
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('centros')->ignore($this->route('centro'))],
            'nombre' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::enum(TipoCentro::class)],
            'departamento' => ['required', Rule::enum(Departamento::class)],
            'municipio' => ['required', 'string', 'max:80'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['codigo.regex' => 'El código solo puede tener letras, números y guiones (ej.: CS-045).'];
    }
}
