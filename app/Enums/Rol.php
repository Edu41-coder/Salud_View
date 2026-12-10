<?php

namespace App\Enums;

/**
 * Roles del sistema (tabla roles de spatie/laravel-permission).
 */
enum Rol: string
{
    use ConEtiquetas;

    case AdminCentral = 'admin_central';
    case AdminCentro = 'admin_centro';
    case Admision = 'admision';
    case Medico = 'medico';
    case Pantalla = 'pantalla';
    case Farmacia = 'farmacia';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AdminCentral => 'Administrador central',
            self::AdminCentro => 'Administrador del centro',
            self::Admision => 'Admisión (ventanilla)',
            self::Medico => 'Médico/a',
            self::Pantalla => 'Pantalla de turnos',
            self::Farmacia => 'Farmacia',
        };
    }

    /**
     * Roles que un administrador de centro puede asignar a su personal.
     *
     * @return list<self>
     */
    public static function asignablesPorCentro(): array
    {
        return [self::AdminCentro, self::Admision, self::Medico, self::Pantalla, self::Farmacia];
    }
}
