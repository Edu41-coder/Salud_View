<?php

namespace Modulos\Citas\Services\Portal;

use App\Models\Paciente;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Crypt;

/**
 * Sesión del paciente en el portal de fichas. Guarda solo el id del paciente, o, si es
 * nuevo, sus datos cifrados hasta que reserve (el registro se crea junto con la primera
 * cita, en el centro elegido). Caduca tras unos minutos sin actividad.
 */
class SesionPortal
{
    public const MINUTOS = 30;

    private const LLAVE = 'portal';

    public function __construct(private readonly Session $sesion) {}

    public function identificar(Paciente $paciente): void
    {
        $this->sesion->migrate(true);
        $this->sesion->put(self::LLAVE, ['paciente_id' => $paciente->id, 'activa' => now()->getTimestamp()]);
    }

    /**
     * Datos de quien todavía no está registrado: primero solo el documento y la fecha
     * de nacimiento, después también el resto del formulario.
     *
     * @param  array<string, mixed>  $datos
     */
    public function guardarRegistro(array $datos): void
    {
        $this->sesion->migrate(true);
        $this->sesion->put(self::LLAVE, ['registro' => Crypt::encryptString(json_encode($datos)), 'activa' => now()->getTimestamp()]);
    }

    public function pacienteId(): ?string
    {
        return $this->vigente()['paciente_id'] ?? null;
    }

    public function paciente(): ?Paciente
    {
        $id = $this->pacienteId();

        return $id ? Paciente::find($id) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function registro(): ?array
    {
        $cifrado = $this->vigente()['registro'] ?? null;

        return $cifrado ? json_decode(Crypt::decryptString($cifrado), true) : null;
    }

    /** Ya completó el formulario de registro (no solo el documento). */
    public function registroCompleto(): bool
    {
        return isset($this->registro()['nombres']);
    }

    public function activa(): bool
    {
        return $this->pacienteId() !== null || $this->registroCompleto();
    }

    public function cerrar(): void
    {
        $this->sesion->forget(self::LLAVE);
        $this->sesion->migrate(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function vigente(): array
    {
        $datos = $this->sesion->get(self::LLAVE);

        if (! is_array($datos)) {
            return [];
        }

        if (now()->getTimestamp() - $datos['activa'] > self::MINUTOS * 60) {
            $this->sesion->forget(self::LLAVE);

            return [];
        }

        $this->sesion->put(self::LLAVE.'.activa', now()->getTimestamp());

        return $datos;
    }
}
