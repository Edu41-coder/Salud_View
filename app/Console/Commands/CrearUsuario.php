<?php

namespace App\Console\Commands;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use App\Support\Salud;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea la primera cuenta de una instalación nueva (las demás se crean desde «Usuarios»).
 * La contraseña se pide oculta: nunca va en la línea de comandos ni en el historial.
 */
class CrearUsuario extends Command
{
    protected $signature = 'salud:usuario
        {usuario : Nombre de usuario para ingresar (p. ej. director.cs045)}
        {--nombre= : Nombre completo de la persona}
        {--rol=admin_centro : admin_centro, admin_central, admision, medico, pantalla, farmacia o municipio}
        {--centro= : Código del centro (por defecto, el de esta instalación)}
        {--departamento= : Solo para el rol municipio: LP, CB, SC…}
        {--municipio= : Solo para el rol municipio: como figura en la ficha de los centros}';

    protected $description = 'Crea una cuenta (para la primera cuenta de una instalación nueva)';

    public function handle(): int
    {
        $rol = Rol::tryFrom((string) $this->option('rol'));
        if (! $rol) {
            $this->error('Rol desconocido. Usa: '.implode(', ', Rol::valores()).'.');

            return self::FAILURE;
        }

        $ambito = ['ambito_departamento' => null, 'ambito_municipio' => null];
        if ($rol === Rol::Municipio) {
            $departamento = Departamento::tryFrom(strtoupper((string) $this->option('departamento')));
            $municipio = trim((string) $this->option('municipio'));
            if (! $departamento || $municipio === '') {
                $this->error('El rol municipio necesita --departamento (p. ej. LP) y --municipio.');

                return self::FAILURE;
            }
            $ambito = ['ambito_departamento' => $departamento->value, 'ambito_municipio' => $municipio];
        }

        $centro = null;
        if (! in_array($rol, Rol::sinCentro(), true)) {
            $codigo = $this->option('centro') ?: Salud::centro();
            $centro = $codigo ? Centro::where('codigo', strtoupper($codigo))->first() : null;
            if (! $centro) {
                $this->error("No existe el centro «{$codigo}». Sincroniza con el central o créalo primero.");

                return self::FAILURE;
            }
        }

        $nombre = $this->option('nombre') ?: $this->ask('Nombre completo');
        $password = $this->secret('Contraseña (mínimo 8 caracteres, con letras y números)');
        $repetida = $this->secret('Repite la contraseña');

        $validador = Validator::make(
            ['usuario' => $usuario = strtolower(trim((string) $this->argument('usuario'))), 'name' => $nombre, 'password' => $password, 'password_confirmation' => $repetida],
            [
                // La misma regla que la pantalla «Usuarios».
                'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,usuario'],
                'name' => ['required', 'string', 'max:100'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $cuenta = User::create([
            'usuario' => $usuario,
            'name' => $nombre,
            'password' => $password,
            'centro_id' => $centro?->id,
            ...$ambito,
            'activo' => true,
        ]);
        $cuenta->assignRole($rol->value);

        $this->info("Cuenta «{$cuenta->usuario}» creada como {$rol->etiqueta()}".($centro ? " del centro {$centro->codigo}" : '').'.');

        return self::SUCCESS;
    }
}
