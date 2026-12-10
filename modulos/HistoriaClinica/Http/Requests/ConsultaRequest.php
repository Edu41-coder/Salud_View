<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Models\Cie10;

class ConsultaRequest extends FormRequest
{
    /**
     * Las filas vacías de diagnósticos y medicamentos (agregadas y no llenadas) no se envían.
     */
    protected function prepareForValidation(): void
    {
        $diagnosticos = collect($this->input('diagnosticos', []))
            ->filter(fn ($d) => is_array($d) && filled($d['codigo'] ?? null))
            ->map(fn (array $d) => ['codigo' => Cie10::normalizar((string) $d['codigo'])] + $d)
            ->values();

        $prescripciones = collect($this->input('prescripciones', []))
            ->filter(fn ($p) => is_array($p) && filled($p['medicamento'] ?? null))
            ->values();

        $this->merge(['diagnosticos' => $diagnosticos->all(), 'prescripciones' => $prescripciones->all()]);
    }

    public function rules(): array
    {
        return [
            'accion' => ['required', Rule::in(['guardar', 'cerrar'])],
            'motivo' => ['nullable', 'string', 'max:2000'],
            'enfermedad_actual' => ['nullable', 'string', 'max:10000'],
            'examen_fisico' => ['nullable', 'string', 'max:10000'],
            'plan' => ['nullable', 'string', 'max:10000'],

            'presion_sistolica' => ['nullable', 'integer', 'between:40,300'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:20,250'],
            'frecuencia_respiratoria' => ['nullable', 'integer', 'between:5,80'],
            'temperatura' => ['nullable', 'numeric', 'between:30,45'],
            'saturacion' => ['nullable', 'integer', 'between:50,100'],
            'peso' => ['nullable', 'numeric', 'between:0.5,350'],
            'talla' => ['nullable', 'numeric', 'between:20,250'],

            'diagnosticos' => ['array', 'max:10'],
            'diagnosticos.*.codigo' => ['required', 'distinct', Rule::exists('hcl_cie10', 'codigo')],
            'diagnosticos.*.tipo' => ['required', Rule::enum(TipoDiagnostico::class)],
            'principal' => ['nullable', 'integer', 'min:0'],

            'prescripciones' => ['array', 'max:15'],
            'prescripciones.*.medicamento' => ['required', 'string', 'max:150'],
            'prescripciones.*.cantidad' => ['nullable', 'integer', 'between:1,9999'],
            'prescripciones.*.indicaciones' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'motivo' => 'motivo de consulta',
            'enfermedad_actual' => 'enfermedad actual',
            'examen_fisico' => 'examen físico',
            'plan' => 'plan y tratamiento',
            'presion_sistolica' => 'presión sistólica',
            'presion_diastolica' => 'presión diastólica',
            'frecuencia_cardiaca' => 'frecuencia cardiaca',
            'frecuencia_respiratoria' => 'frecuencia respiratoria',
            'saturacion' => 'saturación',
            'diagnosticos.*.codigo' => 'código CIE-10',
            'diagnosticos.*.tipo' => 'tipo de diagnóstico',
            'prescripciones.*.medicamento' => 'medicamento',
            'prescripciones.*.cantidad' => 'cantidad',
            'prescripciones.*.indicaciones' => 'indicaciones',
        ];
    }
}
