<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modulos\HistoriaClinica\Models\Consulta;

/**
 * Signos vitales de la preconsulta: los mismos límites que en la consulta.
 */
class PreconsultaRequest extends FormRequest
{
    public function rules(): array
    {
        return [...self::reglasSignos(), 'nota' => ['nullable', 'string', 'max:2000']];
    }

    /** Límites de los signos vitales (también los usa la atención de enfermería). */
    public static function reglasSignos(): array
    {
        return [
            'presion_sistolica' => ['nullable', 'integer', 'between:40,300', 'required_with:presion_diastolica'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200', 'required_with:presion_sistolica'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:20,250'],
            'frecuencia_respiratoria' => ['nullable', 'integer', 'between:5,80'],
            'temperatura' => ['nullable', 'numeric', 'between:30,45'],
            'saturacion' => ['nullable', 'integer', 'between:50,100'],
            'peso' => ['nullable', 'numeric', 'between:0.5,350'],
            'talla' => ['nullable', 'numeric', 'between:20,250'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (collect(Consulta::SIGNOS)->every(fn (string $campo) => blank($this->input($campo)))) {
                $validator->errors()->add('presion_sistolica', 'Registra al menos un signo vital.');
            }
        }];
    }

    public function attributes(): array
    {
        return self::nombresSignos();
    }

    /** @return array<string, string> */
    public static function nombresSignos(): array
    {
        return [
            'presion_sistolica' => 'presión sistólica',
            'presion_diastolica' => 'presión diastólica',
            'frecuencia_cardiaca' => 'frecuencia cardiaca',
            'frecuencia_respiratoria' => 'frecuencia respiratoria',
            'saturacion' => 'saturación',
        ];
    }
}
