<?php

namespace Database\Factories;

/**
 * Nombres y apellidos frecuentes en Bolivia, para datos de prueba realistas.
 */
final class NombresBolivianos
{
    public const NOMBRES_F = [
        'María', 'Juana', 'Rosa', 'Ana', 'Lucía', 'Carmen', 'Elena', 'Gabriela', 'Silvia', 'Patricia',
        'Wara', 'Sisa', 'Inés', 'Teresa', 'Ximena', 'Daniela', 'Valeria', 'Sofía', 'Paola', 'Lourdes',
    ];

    public const NOMBRES_M = [
        'Juan', 'José', 'Carlos', 'Luis', 'Mario', 'Pedro', 'Jorge', 'Fernando', 'Marco', 'Rubén',
        'Willka', 'Mateo', 'Diego', 'Álvaro', 'Hugo', 'Germán', 'Ramiro', 'Freddy', 'Sergio', 'Iván',
    ];

    public const APELLIDOS = [
        'Mamani', 'Quispe', 'Condori', 'Choque', 'Flores', 'Huanca', 'Apaza', 'Limachi', 'Ticona', 'Copa',
        'Gutiérrez', 'Rojas', 'Vargas', 'Fernández', 'López', 'Pérez', 'Gonzales', 'Rodríguez', 'Vaca', 'Justiniano',
        'Choquehuanca', 'Calle', 'Poma', 'Chambi', 'Nina', 'Cruz', 'Arce', 'Torrez', 'Suárez', 'Aguilar',
    ];

    public static function nombre(string $sexo): string
    {
        return fake()->randomElement($sexo === 'F' ? self::NOMBRES_F : self::NOMBRES_M);
    }

    public static function apellido(): string
    {
        return fake()->randomElement(self::APELLIDOS);
    }

    /**
     * CI de 7 u 8 dígitos.
     */
    public static function ci(): string
    {
        return (string) fake()->unique()->numberBetween(1000000, 14999999);
    }
}
