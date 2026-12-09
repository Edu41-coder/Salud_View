<?php

namespace Modulos\Citas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Primer paso del portal: documento, fecha de nacimiento y captcha.
 */
class IdentificarPacienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ci' => preg_replace('/\D/', '', (string) $this->input('ci')),
            'ci_complemento' => strtoupper(trim((string) $this->input('ci_complemento'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ci' => ['required', 'digits_between:4,10'],
            'ci_complemento' => ['nullable', 'regex:/^[0-9A-Z]{1,2}$/'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'captcha' => ['required', 'string', 'max:5'],
            // Campo trampa: invisible para las personas, los robots lo llenan.
            'sitio_web' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['captcha' => 'respuesta'];
    }
}
