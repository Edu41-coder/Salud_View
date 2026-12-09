<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Acceso validado a la configuración de Salud View (config/salud.php).
 */
class Salud
{
    public const MODO_CENTRAL = 'central';

    public const MODO_LOCAL = 'local';

    public static function modo(): string
    {
        $modo = config('salud.modo');

        if (! in_array($modo, [self::MODO_CENTRAL, self::MODO_LOCAL], true)) {
            throw new InvalidArgumentException(
                "SALUD_MODO inválido: '{$modo}'. Valores permitidos: central, local."
            );
        }

        return $modo;
    }

    public static function esCentral(): bool
    {
        return self::modo() === self::MODO_CENTRAL;
    }

    public static function esLocal(): bool
    {
        return self::modo() === self::MODO_LOCAL;
    }

    /**
     * Código del centro de salud de esta instalación (solo en modo local).
     */
    public static function centro(): ?string
    {
        if (! self::esLocal()) {
            return null;
        }

        $centro = config('salud.centro');

        if (blank($centro)) {
            throw new InvalidArgumentException('En modo local SALUD_CENTRO es obligatorio (ej.: CS-045).');
        }

        return $centro;
    }

    /**
     * Quién es esta instalación en la sincronización: el código del centro o "central".
     */
    public static function identidad(): string
    {
        return self::centro() ?? self::MODO_CENTRAL;
    }

    /**
     * @return list<string> Nombres de los módulos activos.
     */
    public static function modulos(): array
    {
        return config('salud.modulos', []);
    }

    public static function moduloActivo(string $modulo): bool
    {
        return in_array($modulo, self::modulos(), true);
    }

    /**
     * ServiceProviders de los módulos activos.
     *
     * @return list<class-string>
     */
    public static function proveedoresDeModulos(): array
    {
        $catalogo = config('salud.catalogo', []);

        return array_map(function (string $modulo) use ($catalogo) {
            if (! isset($catalogo[$modulo])) {
                $disponibles = implode(', ', array_keys($catalogo));
                throw new InvalidArgumentException(
                    "Módulo desconocido en SALUD_MODULOS: '{$modulo}'. Disponibles: {$disponibles}."
                );
            }

            return $catalogo[$modulo];
        }, self::modulos());
    }
}
