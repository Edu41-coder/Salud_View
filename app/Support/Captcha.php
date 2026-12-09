<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;

/**
 * Captcha propio, sin servicios externos: una suma o resta escrita en palabras
 * («¿Cuánto es siete más cuatro?»). Frena a los robots genéricos. Es una barrera
 * más, no la única: va junto con el límite de intentos y el campo trampa del formulario.
 *
 * La respuesta queda en la sesión (en el servidor), sirve una sola vez y caduca.
 */
class Captcha
{
    /** Un humano tarda más que esto en leer y responder. */
    public const SEGUNDOS_MINIMOS = 2;

    public const MINUTOS_VALIDEZ = 15;

    private const NUMEROS = [1 => 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];

    public function __construct(private readonly Session $sesion) {}

    /**
     * Crea una pregunta nueva para el formulario $clave y la devuelve.
     */
    public function nueva(string $clave): string
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);
        $suma = random_int(0, 1) === 1 || $b >= $a;

        $this->sesion->put($this->llave($clave), [
            'respuesta' => $suma ? $a + $b : $a - $b,
            'creada' => now()->getTimestamp(),
        ]);

        return '¿Cuánto es '.self::NUMEROS[$a].($suma ? ' más ' : ' menos ').self::NUMEROS[$b].'?';
    }

    /**
     * Comprueba la respuesta. Se consume siempre: con una respuesta equivocada
     * hay que pedir otra pregunta.
     */
    public function verificar(string $clave, mixed $respuesta): bool
    {
        $guardada = $this->sesion->pull($this->llave($clave));

        if (! is_array($guardada) || ! is_scalar($respuesta)) {
            return false;
        }

        $edad = now()->getTimestamp() - $guardada['creada'];

        return $edad >= self::SEGUNDOS_MINIMOS
            && $edad <= self::MINUTOS_VALIDEZ * 60
            && trim((string) $respuesta) === (string) $guardada['respuesta'];
    }

    private function llave(string $clave): string
    {
        return 'captcha.'.$clave;
    }
}
