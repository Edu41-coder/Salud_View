<?php

namespace Modulos\HistoriaClinica\Http\Requests;

use App\Enums\Sexo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\AtendidoPor;
use Modulos\HistoriaClinica\Enums\LugarParto;
use Modulos\HistoriaClinica\Enums\TipoParto;

/**
 * Parto con sus recién nacidos (uno o más). Las filas de recién nacido sin sexo no se envían.
 */
class PartoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'recien_nacidos' => collect($this->input('recien_nacidos', []))
                ->filter(fn ($rn) => is_array($rn) && filled($rn['sexo'] ?? null))->values()->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'fecha_hora' => ['required', 'date', 'before_or_equal:now'],
            'tipo' => ['required', Rule::enum(TipoParto::class)],
            'lugar' => ['required', Rule::enum(LugarParto::class)],
            'atendido_por' => ['required', Rule::enum(AtendidoPor::class)],
            'complicado' => ['boolean'],
            'complicaciones' => ['nullable', 'string', 'max:2000'],
            'recien_nacidos' => ['required', 'array', 'min:1', 'max:4'],
            'recien_nacidos.*.sexo' => ['required', Rule::enum(Sexo::class)],
            'recien_nacidos.*.vivo' => ['boolean'],
            'recien_nacidos.*.peso_gramos' => ['nullable', 'integer', 'between:300,7000'],
            'recien_nacidos.*.talla' => ['nullable', 'numeric', 'between:25,65'],
            'recien_nacidos.*.perimetro_cefalico' => ['nullable', 'numeric', 'between:20,45'],
            'recien_nacidos.*.apgar_1' => ['nullable', 'integer', 'between:0,10'],
            'recien_nacidos.*.apgar_5' => ['nullable', 'integer', 'between:0,10'],
            'recien_nacidos.*.observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['recien_nacidos.required' => 'Registra al menos un recién nacido (con su sexo).'];
    }

    public function attributes(): array
    {
        return [
            'fecha_hora' => 'fecha y hora del parto',
            'atendido_por' => 'quién atendió el parto',
            'recien_nacidos.*.sexo' => 'sexo del recién nacido',
            'recien_nacidos.*.peso_gramos' => 'peso del recién nacido',
            'recien_nacidos.*.talla' => 'talla del recién nacido',
            'recien_nacidos.*.perimetro_cefalico' => 'perímetro cefálico',
            'recien_nacidos.*.apgar_1' => 'Apgar al minuto',
            'recien_nacidos.*.apgar_5' => 'Apgar a los 5 minutos',
        ];
    }
}
