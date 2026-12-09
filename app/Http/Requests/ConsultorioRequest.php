<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultorioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:60',
                Rule::unique('consultorios')->where('centro_id', $this->user()->centro_id)->ignore($this->route('consultorio')),
            ],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['nombre.unique' => 'Ya existe un consultorio con ese nombre en el centro.'];
    }
}
