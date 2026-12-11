<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\RiesgoEmbarazo;

/**
 * Captación del embarazo: FUM o FPP (al menos una) y la fórmula obstétrica.
 */
class EmbarazoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'fum' => ['nullable', 'required_without:fpp', 'date', 'before_or_equal:today', 'after:-11 months'],
            'fpp' => ['nullable', 'date', 'after:-2 months', 'before:+11 months'],
            'gestas' => ['required', 'integer', 'between:1,30'],
            'partos' => ['required', 'integer', 'between:0,30'],
            'cesareas' => ['required', 'integer', 'between:0,30'],
            'abortos' => ['required', 'integer', 'between:0,30'],
            'peso_previo' => ['nullable', 'numeric', 'between:25,250'],
            'talla_madre' => ['nullable', 'numeric', 'between:100,220'],
            'planeado' => ['nullable', 'boolean'],
            'riesgo' => ['required', Rule::enum(RiesgoEmbarazo::class)],
            'factores_riesgo' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fum' => 'fecha de la última menstruación',
            'fpp' => 'fecha probable de parto',
            'cesareas' => 'cesáreas',
            'factores_riesgo' => 'factores de riesgo',
            'peso_previo' => 'peso antes del embarazo',
            'talla_madre' => 'talla',
        ];
    }
}
