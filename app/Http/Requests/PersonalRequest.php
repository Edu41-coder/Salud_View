<?php

namespace App\Http\Requests;

use App\Enums\Profesion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonalRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ci' => [
                'required', 'regex:/^\d{4,10}(-[0-9A-Z]{1,2})?$/',
                Rule::unique('personal')->where('centro_id', $this->user()->centro_id)->ignore($this->route('personal')),
            ],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'profesion' => ['required', Rule::enum(Profesion::class)],
            'matricula_profesional' => ['nullable', 'string', 'max:30'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ci.regex' => 'El CI debe tener solo números, con complemento opcional (ej.: 7845123 o 7845123-1B).',
            'ci.unique' => 'Ya hay un profesional con ese CI en el centro.',
        ];
    }
}
