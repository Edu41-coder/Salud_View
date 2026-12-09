<?php

namespace Modulos\Citas\Http\Requests;

use App\Enums\Departamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modulos\Citas\Models\Feriado;

class FeriadoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['departamento' => $this->departamento ?: null]);
    }

    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'descripcion' => ['required', 'string', 'max:100'],
            'departamento' => ['nullable', Rule::enum(Departamento::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $repetido = Feriado::whereDate('fecha', $this->fecha)
                ->when($this->departamento, fn ($q) => $q->where('departamento', $this->departamento), fn ($q) => $q->whereNull('departamento'))
                ->exists();

            if ($repetido) {
                $validator->errors()->add('fecha', 'Ya hay un feriado registrado ese día para ese alcance.');
            }
        }];
    }
}
