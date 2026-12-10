<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AclaracionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['texto' => ['required', 'string', 'max:5000']];
    }

    public function attributes(): array
    {
        return ['texto' => 'aclaración'];
    }
}
