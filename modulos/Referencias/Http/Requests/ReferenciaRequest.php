<?php

namespace Modulos\Referencias\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\Referencias\Enums\Prioridad;

class ReferenciaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'centro_destino_id' => ['nullable', 'uuid', Rule::exists('centros', 'id')],
            'destino_externo' => ['nullable', 'required_without:centro_destino_id', 'string', 'max:150'],
            'servicio_destino' => ['nullable', 'string', 'max:100'],
            'prioridad' => ['required', Rule::enum(Prioridad::class)],
            'motivo' => ['required', 'string', 'max:2000'],
            'resumen' => ['nullable', 'string', 'max:5000'],
            'diagnostico_codigo' => ['nullable', 'string', 'max:7', 'regex:/^[A-Za-z][0-9]{2}(\.?[0-9A-Za-z]{1,2})?$/'],
            'diagnostico' => ['nullable', 'string', 'max:500'],
            'tratamiento' => ['nullable', 'string', 'max:2000'],
            'presion_sistolica' => ['nullable', 'integer', 'between:40,300'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:20,250'],
            'frecuencia_respiratoria' => ['nullable', 'integer', 'between:5,80'],
            'temperatura' => ['nullable', 'numeric', 'between:30,45'],
            'saturacion' => ['nullable', 'integer', 'between:50,100'],
            'peso' => ['nullable', 'numeric', 'between:0.5,350'],
            'consentimiento' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'centro_destino_id' => 'establecimiento de destino',
            'destino_externo' => 'establecimiento de destino',
            'servicio_destino' => 'servicio',
            'diagnostico_codigo' => 'código CIE-10',
            'diagnostico' => 'diagnóstico',
            'presion_sistolica' => 'presión sistólica',
            'presion_diastolica' => 'presión diastólica',
            'frecuencia_cardiaca' => 'frecuencia cardiaca',
            'frecuencia_respiratoria' => 'frecuencia respiratoria',
            'saturacion' => 'saturación',
        ];
    }

    public function messages(): array
    {
        return ['consentimiento.accepted' => 'Hace falta el consentimiento del paciente para enviar la hoja de referencia.'];
    }
}
