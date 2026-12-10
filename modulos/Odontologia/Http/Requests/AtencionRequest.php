<?php

namespace Modulos\Odontologia\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\Odontologia\Enums\Procedimiento;

/**
 * El odontograma llega como JSON (lo arma la pantalla); las marcas se validan en
 * Odontograma::normalizar. Las filas de procedimientos vacías no se envían.
 */
class AtencionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $hallazgos = json_decode((string) $this->input('hallazgos', '[]'), true);

        $this->merge([
            'hallazgos' => is_array($hallazgos) ? array_values(array_filter($hallazgos, 'is_array')) : [],
            'procedimientos' => collect($this->input('procedimientos', []))
                ->filter(fn ($p) => is_array($p) && filled($p['tipo'] ?? null))->values()->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'hallazgos' => ['array', 'max:300'],
            'procedimientos' => ['array', 'max:30'],
            'procedimientos.*.tipo' => ['required', Rule::enum(Procedimiento::class)],
            'procedimientos.*.pieza' => ['nullable', 'integer', 'between:11,85'],
        ];
    }

    public function attributes(): array
    {
        return ['procedimientos.*.tipo' => 'procedimiento', 'procedimientos.*.pieza' => 'pieza'];
    }
}
