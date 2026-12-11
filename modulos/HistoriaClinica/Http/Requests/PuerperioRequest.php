<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\MetodoAnticonceptivo;

class PuerperioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'presion_sistolica' => ['nullable', 'integer', 'between:40,300', 'required_with:presion_diastolica'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200', 'required_with:presion_sistolica'],
            'temperatura' => ['nullable', 'numeric', 'between:30,45'],
            'involucion_normal' => ['nullable', 'boolean'],
            'loquios_normales' => ['nullable', 'boolean'],
            'lactancia_exclusiva' => ['nullable', 'boolean'],
            'anticoncepcion' => ['nullable', Rule::enum(MetodoAnticonceptivo::class)],
            'hierro' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'proximo_control' => ['nullable', 'date', 'after:fecha', 'before:+3 months'],
        ];
    }

    public function attributes(): array
    {
        return [
            'presion_sistolica' => 'presión sistólica',
            'presion_diastolica' => 'presión diastólica',
            'anticoncepcion' => 'método anticonceptivo',
            'proximo_control' => 'próximo control',
        ];
    }
}
