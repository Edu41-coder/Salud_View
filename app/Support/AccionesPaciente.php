<?php

namespace App\Support;

use App\Models\Paciente;
use App\Models\User;
use Closure;

/**
 * Enlaces que los módulos ofrecen sobre un paciente (p. ej. «Historia clínica» en el
 * consultorio de Citas o en la ficha del paciente). Así una pantalla muestra lo que aportan
 * los otros módulos activos sin conocerlos.
 *
 * Cada módulo registra, desde su ServiceProvider, una función que recibe el paciente, el
 * usuario y el contexto de la pantalla (p. ej. ['cita_id' => …, 'servicio_id' => …]) y
 * devuelve ['etiqueta' => …, 'url' => …], o null si no corresponde para ese usuario.
 */
class AccionesPaciente
{
    /** @var list<Closure(Paciente, User, array<string, string|null>): (array{etiqueta: string, url: string}|null)> */
    private array $acciones = [];

    /**
     * @param  Closure(Paciente, User, array<string, string|null>): (array{etiqueta: string, url: string}|null)  $accion
     */
    public function registrar(Closure $accion): void
    {
        $this->acciones[] = $accion;
    }

    /**
     * @param  array<string, string|null>  $contexto
     * @return list<array{etiqueta: string, url: string}>
     */
    public function para(Paciente $paciente, ?User $usuario, array $contexto = []): array
    {
        if (! $usuario) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (Closure $accion) => $accion($paciente, $usuario, $contexto),
            $this->acciones,
        )));
    }
}
