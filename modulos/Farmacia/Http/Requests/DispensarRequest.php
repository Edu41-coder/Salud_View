<?php

namespace Modulos\Farmacia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DispensarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'entregas' => ['required', 'array'],
            'entregas.*.medicamento_id' => ['nullable', Rule::exists('far_medicamentos', 'id')],
            'entregas.*.cantidad' => ['nullable', 'integer', 'between:0,10000'],
        ];
    }

    public function attributes(): array
    {
        return ['entregas.*.cantidad' => 'cantidad', 'entregas.*.medicamento_id' => 'medicamento'];
    }
}
