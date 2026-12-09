<?php

namespace App\Enums;

/**
 * Para enums con etiqueta en español: opciones de <select> y reglas de validación.
 */
trait ConEtiquetas
{
    abstract public function etiqueta(): string;

    /**
     * @return array<string, string> valor => etiqueta
     */
    public static function opciones(): array
    {
        $opciones = [];
        foreach (self::cases() as $caso) {
            $opciones[$caso->value] = $caso->etiqueta();
        }

        return $opciones;
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
