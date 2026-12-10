<?php

namespace Modulos\Referencias\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContrarreferenciaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'diagnostico_codigo' => ['nullable', 'string', 'max:7', 'regex:/^[A-Za-z][0-9]{2}(\.?[0-9A-Za-z]{1,2})?$/'],
            'diagnostico' => ['nullable', 'string', 'max:500'],
            'resumen' => ['nullable', 'string', 'max:5000'],
            'indicaciones' => ['required', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['diagnostico_codigo' => 'código CIE-10', 'diagnostico' => 'diagnóstico', 'resumen' => 'atención recibida', 'indicaciones' => 'indicaciones para el centro de origen'];
    }
}
