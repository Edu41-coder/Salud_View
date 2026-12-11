<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\ExamenPrenatal;

class ExamenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(ExamenPrenatal::class)],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'resultado' => ['required', 'string', 'max:200'],
            'alterado' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['tipo' => 'examen'];
    }
}
