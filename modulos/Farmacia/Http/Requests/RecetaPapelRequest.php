<?php

namespace Modulos\Farmacia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecetaPapelRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['items' => collect($this->input('items', []))
            ->filter(fn ($i) => is_array($i) && filled($i['medicamento_id'] ?? null))
            ->values()->all()]);
    }

    public function rules(): array
    {
        return [
            'paciente_id' => ['required', Rule::exists('pacientes', 'id')->whereNull('deleted_at')],
            'prescriptor' => ['required', 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1', 'max:15'],
            'items.*.medicamento_id' => ['required', 'distinct', Rule::exists('far_medicamentos', 'id')->where('activo', true)],
            'items.*.cantidad' => ['nullable', 'integer', 'between:1,9999'],
            'items.*.indicaciones' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'prescriptor' => 'quién recetó',
            'items' => 'medicamentos',
            'items.*.medicamento_id' => 'medicamento',
            'items.*.cantidad' => 'cantidad',
            'items.*.indicaciones' => 'indicaciones',
        ];
    }
}
