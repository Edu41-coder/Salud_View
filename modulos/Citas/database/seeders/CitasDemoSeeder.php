<?php

namespace Modulos\Citas\database\seeders;

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use Illuminate\Database\Seeder;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Services\ReservadorCitas;

/**
 * Algunas citas reservadas con QR en el centro de este servidor (hoy, si quedan
 * horarios, y los próximos días), para probar la validación en ventanilla.
 * Necesita la clave QR del centro (php artisan salud:qr-clave).
 */
class CitasDemoSeeder extends Seeder
{
    public function run(ReservadorCitas $reservador): void
    {
        $centro = Salud::esLocal() ? Centro::where('codigo', Salud::centro())->first() : null;

        if (! $centro || blank(config('citas.qr.clave'))) {
            $this->command?->warn('Sin clave QR o sin centro local: no se crearon citas de demostración con QR (php artisan salud:qr-clave).');

            return;
        }

        $ventanilla = User::where('usuario', 'ventanilla')->first();
        $pacientes = Paciente::whereNotNull('ci')->orderBy('ci')->limit(8)->get();

        $cupos = Cupo::where('centro_id', $centro->id)
            ->where('canal', CanalCupo::Presencial->value)
            ->where('estado', EstadoCupo::Libre->value)
            ->whereDate('fecha', '>=', today())
            ->where(fn ($q) => $q->whereDate('fecha', '>', today())->orWhere('hora', '>', now()->format('H:i:s')))
            ->orderBy('fecha')->orderBy('hora')
            ->get()
            ->unique(fn (Cupo $c) => $c->fecha->toDateString().$c->servicio_id) // un cupo por día y servicio
            ->take($pacientes->count())
            ->values();

        foreach ($cupos as $i => $cupo) {
            $reservador->reservar($pacientes[$i], $centro, $cupo->id, CanalOrigen::Telefono, null, $ventanilla);
        }

        $this->command?->info("Citas de demostración con QR: {$cupos->count()}.");
    }
}
