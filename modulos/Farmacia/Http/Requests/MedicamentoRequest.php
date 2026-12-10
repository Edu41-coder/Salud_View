<?php

namespace Modulos\Farmacia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modulos\Farmacia\Models\Medicamento;

class MedicamentoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo_liname' => filled($this->codigo_liname) ? strtoupper(trim($this->codigo_liname)) : null,
            'concentracion' => trim((string) $this->concentracion),
            'forma_farmaceutica' => trim((string) $this->forma_farmaceutica),
        ]);
    }

    public function rules(): array
    {
        $medicamento = $this->route('medicamento');

        return [
            'codigo_liname' => ['nullable', 'string', 'max:20', Rule::unique('far_medicamentos', 'codigo_liname')->ignore($medicamento)],
            'nombre_generico' => ['required', 'string', 'max:120'],
            'concentracion' => ['string', 'max:60'],
            'forma_farmaceutica' => ['string', 'max:60'],
            'unidad' => ['required', 'string', 'max:30'],
            'stock_minimo' => ['required', 'integer', 'between:0,1000000'],
            'activo' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $repetido = Medicamento::where($this->only('nombre_generico', 'concentracion', 'forma_farmaceutica'))
                ->when($this->route('medicamento'), fn ($q, $m) => $q->whereKeyNot($m->getKey()))
                ->exists();

            if ($repetido) {
                $validator->errors()->add('nombre_generico', 'Ya existe un medicamento con ese nombre, concentración y forma.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['codigo_liname' => 'código LINAME', 'nombre_generico' => 'nombre genérico', 'forma_farmaceutica' => 'forma farmacéutica', 'stock_minimo' => 'stock mínimo'];
    }
}
