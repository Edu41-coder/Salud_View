<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AntecedentesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'alergias' => ['nullable', 'string', 'max:2000'],
            'personales' => ['nullable', 'string', 'max:5000'],
            'familiares' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['personales' => 'antecedentes personales', 'familiares' => 'antecedentes familiares'];
    }
}
