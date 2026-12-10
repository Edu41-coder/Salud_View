<?php

namespace Modulos\Vacunas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DosisRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dosis_id' => ['required', 'integer', 'exists:vac_esquema,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'lote' => ['nullable', 'string', 'max:30'],
            'externa' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['dosis_id' => 'vacuna y dosis'];
    }
}
