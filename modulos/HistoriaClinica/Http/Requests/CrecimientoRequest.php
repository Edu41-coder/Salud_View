<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\Medicion;

class CrecimientoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'peso' => ['required', 'numeric', 'between:0.5,60'],
            'talla' => ['required', 'numeric', 'between:30,130'],
            'medicion' => ['required', Rule::enum(Medicion::class)],
            'perimetro_cefalico' => ['nullable', 'numeric', 'between:20,60'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'proximo_control' => ['nullable', 'date', 'after:fecha', 'before:+1 year'],
        ];
    }

    public function attributes(): array
    {
        return [
            'talla' => 'longitud o estatura',
            'medicion' => 'forma de medir',
            'perimetro_cefalico' => 'perímetro cefálico',
            'proximo_control' => 'próximo control',
        ];
    }
}
