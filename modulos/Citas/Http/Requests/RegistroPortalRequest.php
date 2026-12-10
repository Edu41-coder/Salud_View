<?php

namespace Modulos\Citas\Http\Requests;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Enums\Sexo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de un paciente nuevo desde el portal (el documento y la fecha de nacimiento
 * ya se pidieron en el paso anterior).
 */
class RegistroPortalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['nullable', 'required_without:apellido_materno', 'string', 'max:60'],
            'apellido_materno' => ['nullable', 'string', 'max:60'],
            'ci_expedido' => ['required', Rule::enum(Departamento::class)],
            'sexo' => ['required', Rule::enum(Sexo::class)],
            'celular' => ['nullable', 'regex:/^[67]\d{7}$/'],
            'acepta_avisos' => ['boolean'],
            'idioma' => ['required', Rule::enum(Idioma::class)],
            'acepto' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['acepto.accepted' => 'Para registrarte tienes que aceptar el uso de tus datos.'];
    }
}
