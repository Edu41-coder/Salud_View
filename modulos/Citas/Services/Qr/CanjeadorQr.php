<?php

namespace Modulos\Citas\Services\Qr;

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Exceptions\OperacionNoPermitida;
use Modulos\Citas\Exceptions\QrRechazado;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\QrUsado;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\EmisorTurnos;

/**
 * Convierte un QR ya validado en un turno de la cola de hoy y lo marca como usado.
 */
class CanjeadorQr
{
    public function __construct(private readonly EmisorTurnos $emisor) {}

    /**
     * Cita que ya está en la base local: usa su propio cupo.
     */
    public function canjear(QrValidado $qr, User $usuario): Turno
    {
        $cita = $qr->cita ?? throw new \LogicException('La cita no está sincronizada: usa canjearSinSincronizar().');
        $prefijo = $this->emisor->prefijo($cita->centro_id, $cita->cupo->servicio_id);

        return $this->emisor->conReintentos(fn () => DB::transaction(function () use ($qr, $cita, $prefijo, $usuario) {
            $cupo = Cupo::whereKey($cita->cupo_id)->lockForUpdate()->firstOrFail();
            $this->emisor->exigirSinTurnoActivo($cita->paciente_id, $cita->centro_id, $cupo->servicio_id);
            $this->registrarUso($qr, $cita->id, $cita->centro_id, $usuario);

            $cita->update(['estado' => EstadoCita::Presente]);

            return $this->emisor->crearTurno($cita, $cupo, $prefijo);
        }));
    }

    /**
     * Cita que todavía no llegó por la sincronización (su firma ya se verificó con el CI
     * del carnet). Se crea aquí con el mismo id, para que la sincronización la reconozca,
     * en el cupo de su hora si sigue libre o, si no, en el primer cupo presencial disponible.
     */
    public function canjearSinSincronizar(QrValidado $qr, Centro $centro, Paciente $paciente, string $servicioId, User $usuario): Turno
    {
        if ($qr->sincronizada()) {
            return $this->canjear($qr, $usuario);
        }

        if (FirmaQr::documentoDe($paciente) !== $qr->documento) {
            throw new QrRechazado('El paciente elegido no tiene el CI con el que se verificó la cita.');
        }

        $prefijo = $this->emisor->prefijo($centro->id, $servicioId);

        return $this->emisor->conReintentos(fn () => DB::transaction(function () use ($qr, $centro, $paciente, $servicioId, $prefijo, $usuario) {
            $this->emisor->exigirSinTurnoActivo($paciente->id, $centro->id, $servicioId);

            $cupo = Cupo::where('centro_id', $centro->id)
                ->where('servicio_id', $servicioId)
                ->whereDate('fecha', $qr->datos->fecha)
                ->where('hora', $qr->datos->hora.':00')
                ->where('estado', EstadoCupo::Libre->value)
                ->lockForUpdate()
                ->first()
                ?? $this->emisor->cupoDisponible($centro->id, $servicioId)->lockForUpdate()->first()
                ?? throw new OperacionNoPermitida('No quedan fichas para este servicio hoy.');

            try {
                $cita = new Cita([
                    'cupo_id' => $cupo->id,
                    'paciente_id' => $paciente->id,
                    'centro_id' => $centro->id,
                    'canal_origen' => CanalOrigen::Web,
                    'estado' => EstadoCita::Presente,
                    'creada_por' => $usuario->id,
                ]);
                $cita->id = $qr->datos->citaId;
                $cita->save();
            } catch (UniqueConstraintViolationException) {
                throw new QrRechazado('Este QR ya fue usado.');
            }

            $cupo->update(['estado' => EstadoCupo::Reservado]);
            $this->registrarUso($qr, $cita->id, $centro->id, $usuario);

            return $this->emisor->crearTurno($cita, $cupo, $prefijo);
        }));
    }

    private function registrarUso(QrValidado $qr, string $citaId, string $centroId, User $usuario): void
    {
        try {
            QrUsado::create([
                'cita_id' => $citaId,
                'centro_id' => $centroId,
                'validado_por' => $usuario->id,
                'metodo' => $qr->metodo,
                'ci_escrito' => ! $qr->sincronizada(),
                'usado_en' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new QrRechazado('Este QR ya fue usado.');
        }
    }
}
