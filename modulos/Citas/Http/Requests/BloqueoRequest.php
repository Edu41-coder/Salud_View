<?php

namespace Modulos\Citas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BloqueoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'personal_id' => [
                'required', 'uuid',
                Rule::exists('personal', 'id')->where('centro_id', $this->user()->centro_id)->whereNull('deleted_at'),
            ],
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after:desde'],
            'motivo' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'personal_id.exists' => 'El profesional no pertenece a este centro.',
            'hasta.after' => 'El fin de la ausencia debe ser posterior al inicio.',
        ];
    }
}
