<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServicioRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['codigo' => strtoupper(trim((string) $this->codigo))]);
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('servicios')->ignore($this->route('servicio'))],
            'nombre' => ['required', 'string', 'max:100'],
            'activo' => ['boolean'],
        ];
    }
}
