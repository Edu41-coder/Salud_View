<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;

/**
 * Atención de enfermería: al menos un procedimiento; signos con los mismos límites que la
 * preconsulta. Las filas de medicamentos vacías no se envían.
 */
class AtencionEnfermeriaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'medicamentos' => collect($this->input('medicamentos', []))
                ->filter(fn ($m) => is_array($m) && filled($m['medicamento'] ?? null))->values()->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            ...PreconsultaRequest::reglasSignos(),
            'motivo' => ['nullable', 'string', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'procedimientos' => ['required', 'array', 'min:1'],
            'procedimientos.*' => [Rule::enum(ProcedimientoEnfermeria::class)],
            'medicamentos' => ['array', 'max:10'],
            'medicamentos.*.medicamento' => ['required', 'string', 'max:150'],
            'medicamentos.*.cantidad' => ['nullable', 'integer', 'between:1,999'],
            'medicamentos.*.indicaciones' => ['nullable', 'string', 'max:500'],
            'pedir_farmacia' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['procedimientos.required' => 'Marca al menos un procedimiento.'];
    }

    public function attributes(): array
    {
        return [
            ...PreconsultaRequest::nombresSignos(),
            'procedimientos.*' => 'procedimiento',
            'medicamentos.*.medicamento' => 'medicamento',
            'medicamentos.*.cantidad' => 'cantidad',
            'medicamentos.*.indicaciones' => 'dosis y vía',
        ];
    }
}
