<?php

namespace Modulos\Farmacia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjusteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(['ajuste', 'baja'])],
            'cantidad' => ['required', 'integer', $this->input('tipo') === 'baja' ? 'min:1' : 'min:0', 'max:1000000'],
            'motivo' => ['required', 'string', 'max:200'],
        ];
    }
}
