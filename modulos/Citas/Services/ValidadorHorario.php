<?php

namespace Modulos\Citas\Services;

use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Modulos\Citas\Models\Horario;

/**
 * Reglas de negocio de un horario que no caben en una regla de validación simple.
 */
class ValidadorHorario
{
    /**
     * @param  array<string, mixed>  $datos  Datos ya validados en formato.
     * @return array<string, string> campo => mensaje (vacío si es válido)
     */
    public function errores(array $datos, Centro $centro, ?Horario $actual = null): array
    {
        $errores = [];

        if (! Personal::where('id', $datos['personal_id'])->where('centro_id', $centro->id)->where('activo', true)->exists()) {
            $errores['personal_id'] = 'El profesional no pertenece a este centro o está inactivo.';
        }

        if (! Consultorio::where('id', $datos['consultorio_id'])->where('centro_id', $centro->id)->where('activo', true)->exists()) {
            $errores['consultorio_id'] = 'El consultorio no pertenece a este centro o está inactivo.';
        }

        if (! CentroServicio::where('centro_id', $centro->id)->where('servicio_id', $datos['servicio_id'])->where('activo', true)->exists()) {
            $errores['servicio_id'] = 'El servicio no está habilitado en este centro.';
        }

        $capacidad = $this->capacidad($datos['hora_inicio'], $datos['hora_fin'], (int) $datos['duracion_min']);
        $cupos = (int) $datos['cupos_online'] + (int) $datos['cupos_presencial'] + (int) $datos['cupos_prioridad'];

        if ($cupos < 1) {
            $errores['cupos_presencial'] = 'El horario debe tener al menos un cupo.';
        } elseif ($cupos > $capacidad) {
            $errores['cupos_presencial'] = "Hay {$cupos} cupos, pero en ese horario caben {$capacidad} atenciones de {$datos['duracion_min']} minutos.";
        }

        if ($errores !== []) {
            return $errores;
        }

        $superpuestos = fn (string $campo) => $this->superpuestos($datos, $actual)
            ->where($campo, $datos[$campo])
            ->exists();

        if ($superpuestos('personal_id')) {
            $errores['hora_inicio'] = 'El profesional ya tiene un horario que se superpone ese día.';
        } elseif ($superpuestos('consultorio_id')) {
            $errores['consultorio_id'] = 'El consultorio ya está ocupado en ese horario.';
        }

        return $errores;
    }

    /**
     * Cuántas atenciones caben entre inicio y fin.
     */
    public function capacidad(string $inicio, string $fin, int $duracionMin): int
    {
        if ($duracionMin < 1) {
            return 0;
        }

        $minutos = CarbonImmutable::parse($inicio)->diffInMinutes(CarbonImmutable::parse($fin), false);

        return max(0, intdiv((int) $minutos, $duracionMin));
    }

    /**
     * Horarios del mismo día cuyas horas y vigencias se cruzan con los datos.
     */
    private function superpuestos(array $datos, ?Horario $actual): Builder
    {
        return Horario::query()
            ->where('dia_semana', $datos['dia_semana'])
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio'])
            ->vigentesEntre($datos['vigente_desde'], $datos['vigente_hasta'] ?? null)
            ->when($actual, fn (Builder $q) => $q->whereKeyNot($actual->getKey()));
    }
}
