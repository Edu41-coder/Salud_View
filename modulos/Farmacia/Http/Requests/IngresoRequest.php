<?php

namespace Modulos\Farmacia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IngresoRequest extends FormRequest
{
    /** Las filas que se agregaron y no se llenaron no se envían. */
    protected function prepareForValidation(): void
    {
        $this->merge(['filas' => collect($this->input('filas', []))
            ->filter(fn ($f) => is_array($f) && collect($f)->filter(fn ($v) => filled($v))->isNotEmpty())
            ->values()->all()]);
    }

    public function rules(): array
    {
        return [
            'documento' => ['required', 'string', 'max:200'],
            'filas' => ['required', 'array', 'min:1', 'max:60'],
            'filas.*.medicamento_id' => ['required', Rule::exists('far_medicamentos', 'id')->where('activo', true)],
            'filas.*.numero' => ['required', 'string', 'max:40'],
            'filas.*.vencimiento' => ['required', 'date', 'after_or_equal:today'],
            'filas.*.cantidad' => ['required', 'integer', 'between:1,1000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'documento' => 'documento de respaldo',
            'filas' => 'medicamentos',
            'filas.*.medicamento_id' => 'medicamento',
            'filas.*.numero' => 'número de lote',
            'filas.*.vencimiento' => 'vencimiento',
            'filas.*.cantidad' => 'cantidad',
        ];
    }

    public function messages(): array
    {
        return ['filas.*.vencimiento.after_or_equal' => 'No se ingresan lotes vencidos (fila :position).'];
    }
}
