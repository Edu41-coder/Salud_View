<?php

namespace Database\Seeders;

use App\Enums\Departamento;
use App\Enums\Profesion;
use App\Enums\Rol;
use App\Enums\TipoCentro;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use App\Models\User;
use App\Support\Cifras\GeneradorCifras;
use App\Support\Salud;
use Illuminate\Database\Seeder;

/**
 * Centro de demostración con personal, horarios y pacientes ficticios.
 * Solo para desarrollo y presentaciones: nunca se ejecuta en producción.
 */
class DemoSeeder extends Seeder
{
    public const CLAVE_DEMO = 'salud2026';

    public function run(): void
    {
        $centro = Centro::firstOrCreate(
            ['codigo' => Salud::centro() ?? 'CS-001'],
            [
                'nombre' => 'Centro de Salud Villa Fátima',
                'tipo' => TipoCentro::CentroAmbulatorio,
                'departamento' => Departamento::LaPaz,
                'municipio' => 'La Paz',
                'direccion' => 'Av. Las Américas s/n',
                'activo' => true,
            ],
        );

        // Servicios del centro con su letra de turno.
        foreach (['A' => 'MGEN', 'B' => 'PED', 'C' => 'ODO'] as $letra => $codigo) {
            CentroServicio::firstOrCreate(
                ['centro_id' => $centro->id, 'servicio_id' => Servicio::where('codigo', $codigo)->firstOrFail()->id],
                ['prefijo_turno' => $letra, 'activo' => true],
            );
        }

        foreach (range(1, 4) as $n) {
            Consultorio::firstOrCreate(['centro_id' => $centro->id, 'nombre' => "Consultorio {$n}"], ['activo' => true]);
        }

        // Cuentas administrativas.
        $this->cuenta('admin', 'Administración Central', Rol::AdminCentral, null);
        $this->cuenta('municipio', 'Responsable Municipal de Salud', Rol::Municipio, null)
            ->update(['ambito_departamento' => $centro->departamento->value, 'ambito_municipio' => $centro->municipio]);
        $this->cuenta('admin.centro', 'Dirección del Centro', Rol::AdminCentro, $centro);
        $this->cuenta('ventanilla', 'Ventanilla de Admisión', Rol::Admision, $centro);
        $this->cuenta('pantalla', 'Pantalla de Turnos', Rol::Pantalla, $centro);

        // Profesionales con cuenta (sus horarios los crea el seeder de demo del módulo Citas).
        $medicos = [
            ['usuario' => 'dra.mamani', 'nombres' => 'Rosa', 'apellidos' => 'Mamani Quispe', 'ci' => '4567812', 'profesion' => Profesion::Medico],
            ['usuario' => 'dr.condori', 'nombres' => 'Luis', 'apellidos' => 'Condori Flores', 'ci' => '5678923', 'profesion' => Profesion::Medico],
            ['usuario' => 'dra.vargas', 'nombres' => 'Gabriela', 'apellidos' => 'Vargas Rojas', 'ci' => '6789034', 'profesion' => Profesion::Medico],
            ['usuario' => 'dr.choque', 'nombres' => 'Marco', 'apellidos' => 'Choque Apaza', 'ci' => '7890145', 'profesion' => Profesion::Odontologia],
        ];

        foreach ($medicos as $m) {
            $cuenta = $this->cuenta($m['usuario'], "{$m['nombres']} {$m['apellidos']}", Rol::Medico, $centro);

            Personal::firstOrCreate(
                ['centro_id' => $centro->id, 'ci' => $m['ci']],
                [
                    'user_id' => $cuenta->id,
                    'nombres' => $m['nombres'],
                    'apellidos' => $m['apellidos'],
                    'profesion' => $m['profesion'],
                    'matricula_profesional' => 'LP-'.substr($m['ci'], -4),
                    'activo' => true,
                ],
            );
        }

        // Enfermería (Etapa 12): preconsulta, control prenatal y crecimiento.
        $enfermera = $this->cuenta('enf.ticona', 'Carmen Ticona Huanca', Rol::Enfermeria, $centro);
        Personal::firstOrCreate(
            ['centro_id' => $centro->id, 'ci' => '8901256'],
            ['user_id' => $enfermera->id, 'nombres' => 'Carmen', 'apellidos' => 'Ticona Huanca', 'profesion' => Profesion::Enfermeria,
                'matricula_profesional' => 'LP-E-1256', 'activo' => true],
        );

        if (Paciente::count() === 0) {
            Paciente::factory()->count(45)->create(['centro_registro_id' => $centro->id]);
            Paciente::factory()->sinDocumento()->count(5)->create(['centro_registro_id' => $centro->id]);
        }

        // Datos de demostración de los módulos activos (registrados con la etiqueta salud.seeders-demo).
        $this->call(array_map(fn (object $s) => $s::class, iterator_to_array(app()->tagged('salud.seeders-demo'))));

        // Cifras del consolidado municipal (Etapa 11), como las calcula el centro cada noche.
        if (Salud::esLocal()) {
            app(GeneradorCifras::class)->generar();
        }

        $this->command?->info('Datos de demostración listos. Contraseña de todas las cuentas: '.self::CLAVE_DEMO);
        $this->command?->table(['Usuario', 'Rol'], [
            ['admin', 'Administrador central'],
            ['municipio', 'Responsable municipal de salud (central)'],
            ['admin.centro', 'Administrador del centro '.$centro->codigo],
            ['ventanilla', 'Admisión'],
            ['pantalla', 'Pantalla de turnos'],
            ['dra.mamani, dr.condori, dra.vargas, dr.choque', 'Médicos'],
            ['enf.ticona', 'Enfermería'],
        ]);
    }

    private function cuenta(string $usuario, string $nombre, Rol $rol, ?Centro $centro): User
    {
        $cuenta = User::firstOrCreate(
            ['usuario' => $usuario],
            ['name' => $nombre, 'centro_id' => $centro?->id, 'password' => self::CLAVE_DEMO, 'activo' => true],
        );
        $cuenta->syncRoles([$rol->value]);

        return $cuenta;
    }
}
