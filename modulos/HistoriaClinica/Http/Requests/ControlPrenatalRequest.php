<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\Presentacion;

class ControlPrenatalRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'peso' => ['nullable', 'numeric', 'between:25,250'],
            'presion_sistolica' => ['nullable', 'integer', 'between:40,300', 'required_with:presion_diastolica'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200', 'required_with:presion_sistolica'],
            'altura_uterina' => ['nullable', 'integer', 'between:5,50'],
            'fcf' => ['nullable', 'integer', 'between:60,220'],
            'presentacion' => ['nullable', Rule::enum(Presentacion::class)],
            'movimientos_fetales' => ['nullable', 'boolean'],
            'edema' => ['boolean'],
            'hierro' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'proximo_control' => ['nullable', 'date', 'after:fecha', 'before:+1 year'],
        ];
    }

    public function attributes(): array
    {
        return [
            'presion_sistolica' => 'presión sistólica',
            'presion_diastolica' => 'presión diastólica',
            'altura_uterina' => 'altura uterina',
            'fcf' => 'frecuencia cardiaca fetal',
            'presentacion' => 'presentación',
            'proximo_control' => 'próximo control',
        ];
    }
}
