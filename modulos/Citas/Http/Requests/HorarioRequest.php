<?php

namespace Modulos\Citas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modulos\Citas\Services\ValidadorHorario;

class HorarioRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'personal_id' => ['required', 'uuid'],
            'servicio_id' => ['required', 'uuid'],
            'consultorio_id' => ['required', 'uuid'],
            'dia_semana' => ['required', 'integer', 'between:1,7'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'duracion_min' => ['required', 'integer', 'between:5,240'],
            'cupos_online' => ['required', 'integer', 'between:0,200'],
            'cupos_presencial' => ['required', 'integer', 'between:0,200'],
            'cupos_prioridad' => ['required', 'integer', 'between:0,200'],
            'vigente_desde' => ['required', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $errores = app(ValidadorHorario::class)->errores(
                $validator->validated(),
                $this->user()->centro,
                $this->route('horario'),
            );

            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'hora_fin.after' => 'La hora de fin debe ser posterior a la de inicio.',
            'hora_inicio.date_format' => 'Usa el formato de hora HH:MM (ej.: 08:00).',
            'hora_fin.date_format' => 'Usa el formato de hora HH:MM (ej.: 12:00).',
        ];
    }
}
