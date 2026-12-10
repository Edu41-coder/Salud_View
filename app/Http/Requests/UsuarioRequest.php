<?php

namespace App\Http\Requests;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'usuario' => strtolower(trim((string) $this->usuario)),
            'email' => trim((string) $this->email) ?: null,
            'ambito_municipio' => trim((string) $this->ambito_municipio) ?: null,
            'roles' => array_values(array_filter((array) $this->roles)),
        ]);

        // El administrador de un centro solo crea cuentas de su propio centro.
        if (! $this->user()->esAdminCentral()) {
            $this->merge(['centro_id' => $this->user()->centro_id]);
        }
    }

    public function rules(): array
    {
        /** @var User|null $cuenta */
        $cuenta = $this->route('usuario');

        $rolesPermitidos = $this->user()->esAdminCentral()
            ? Rol::valores()
            : array_map(fn (Rol $r) => $r->value, Rol::asignablesPorCentro());

        return [
            'name' => ['required', 'string', 'max:255'],
            'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($cuenta)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($cuenta)],
            'password' => [$cuenta ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in($rolesPermitidos)],
            'centro_id' => ['nullable', 'uuid', Rule::exists('centros', 'id')->whereNull('deleted_at')],
            'personal_id' => [
                'nullable', 'uuid',
                Rule::exists('personal', 'id')->where('centro_id', $this->centro_id)->whereNull('deleted_at'),
                Rule::unique('personal', 'id')->where(fn ($q) => $q->whereNotNull('user_id')->where('user_id', '!=', $cuenta?->id ?? 0)),
            ],
            'ambito_departamento' => ['nullable', Rule::enum(Departamento::class)],
            'ambito_municipio' => ['nullable', 'string', 'max:80'],
            'activo' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $roles = (array) $this->input('roles');
            $sinCentro = array_map(fn (Rol $r) => $r->value, Rol::sinCentro());
            $esSinCentro = count($roles) === 1 && in_array($roles[0], $sinCentro, true);

            if (! $esSinCentro && blank($this->centro_id)) {
                $validator->errors()->add('centro_id', 'Indica el centro al que pertenece la cuenta.');
            }

            if (array_intersect($roles, $sinCentro) && ! $esSinCentro) {
                $validator->errors()->add('roles', 'El administrador central y el responsable municipal no se combinan con otros roles.');
            }

            if ($roles === [Rol::Municipio->value]) {
                if (blank($this->ambito_departamento)) {
                    $validator->errors()->add('ambito_departamento', 'Indica el departamento del responsable municipal.');
                }
                if (blank($this->ambito_municipio)) {
                    $validator->errors()->add('ambito_municipio', 'Indica el municipio del responsable municipal.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'usuario.regex' => 'El usuario solo puede tener minúsculas, números, puntos, guiones y guiones bajos.',
            'roles.*.in' => 'No puedes asignar ese rol.',
            'personal_id.unique' => 'Ese profesional ya tiene otra cuenta.',
            'personal_id.exists' => 'El profesional no pertenece al centro elegido.',
        ];
    }
}
