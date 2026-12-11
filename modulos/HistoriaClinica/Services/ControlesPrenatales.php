<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\Sexo;
use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Enums\ExamenPrenatal;
use Modulos\HistoriaClinica\Models\ControlPrenatal;
use Modulos\HistoriaClinica\Models\ExamenEmbarazo;
use Modulos\HistoriaClinica\Models\Embarazo;

/**
 * Control prenatal (Etapa 12): captar el embarazo, registrar sus controles y exámenes
 * (Etapa 15) y cerrarlo. El parto y el puerperio están en Partos.
 */
class ControlesPrenatales
{
    /** Más allá de 45 semanas la fecha del control o la FUM están mal. */
    private const MAXIMO_DIAS = 315;

    /**
     * @param  array<string, mixed>  $datos  fum o fpp (al menos una), gestas, partos, cesareas, abortos, riesgo, factores_riesgo
     */
    public function captar(Paciente $paciente, Personal $personal, array $datos): Embarazo
    {
        if ($paciente->sexo !== Sexo::Femenino) {
            throw ValidationException::withMessages(['fum' => 'El control prenatal es solo para pacientes de sexo femenino.']);
        }

        if (Embarazo::where('paciente_id', $paciente->id)->where('estado', Embarazo::EN_CURSO)->exists()) {
            throw ValidationException::withMessages(['fum' => 'La paciente ya tiene un embarazo en control.']);
        }

        $fum = filled($datos['fum'] ?? null) ? CarbonImmutable::parse($datos['fum']) : null;
        $fpp = filled($datos['fpp'] ?? null) ? CarbonImmutable::parse($datos['fpp']) : $fum?->addDays(Embarazo::DIAS_GESTACION);
        if (! $fpp) {
            throw ValidationException::withMessages(['fum' => 'Indica la fecha de la última menstruación o la fecha probable de parto.']);
        }

        return Embarazo::create([
            'centro_id' => $personal->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $personal->id,
            'fum' => $fum,
            'fpp' => $fpp,
            'estado' => Embarazo::EN_CURSO,
            ...array_intersect_key($datos, array_flip(['gestas', 'partos', 'cesareas', 'abortos', 'peso_previo', 'talla_madre', 'planeado', 'riesgo', 'factores_riesgo'])),
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrarControl(Embarazo $embarazo, Personal $personal, array $datos): ControlPrenatal
    {
        return DB::transaction(function () use ($embarazo, $personal, $datos) {
            $embarazo = Embarazo::lockForUpdate()->findOrFail($embarazo->id);
            if (! $embarazo->enCurso()) {
                throw ValidationException::withMessages(['fecha' => 'Este embarazo ya se cerró.']);
            }

            $fecha = CarbonImmutable::parse($datos['fecha'] ?? today());
            $dias = $embarazo->edadGestacional($fecha);
            if ($dias < 0 || $dias > self::MAXIMO_DIAS) {
                throw ValidationException::withMessages(['fecha' => 'Con esa fecha la edad gestacional sería de '.Embarazo::semanas(max(0, $dias)).': revisa la fecha o la FUM.']);
            }

            return ControlPrenatal::create([
                'embarazo_id' => $embarazo->id,
                'centro_id' => $personal->centro_id,
                'personal_id' => $personal->id,
                'fecha' => $fecha,
                'numero' => (int) ControlPrenatal::where('embarazo_id', $embarazo->id)->max('numero') + 1,
                'edad_gestacional' => $dias,
                // Sin fecha, la sugerida para esa edad gestacional (si todavía no pasó la FPP).
                'proximo_control' => filled($datos['proximo_control'] ?? null)
                    ? $datos['proximo_control']
                    : ($fecha->lt($embarazo->fpp) ? ProximoControl::sugerir(ProximoControl::PRENATAL, $dias, $fecha)?->min($embarazo->fpp) : null),
                ...array_intersect_key($datos, array_flip([
                    'peso', 'presion_sistolica', 'presion_diastolica', 'altura_uterina', 'fcf', 'presentacion',
                    'movimientos_fetales', 'edema', 'hierro', 'observaciones',
                ])),
            ]);
        });
    }

    /**
     * Examen de la embarazada (grupo y factor, hemoglobina, VIH, sífilis…). El resultado se
     * guarda cifrado; «alterado» (reactivo, anemia…) lo marca quien lo registra.
     *
     * @param  array{tipo: string, fecha: string, resultado: string, alterado?: bool}  $datos
     */
    public function registrarExamen(Embarazo $embarazo, Personal $personal, array $datos): ExamenEmbarazo
    {
        return ExamenEmbarazo::create([
            'embarazo_id' => $embarazo->id,
            'centro_id' => $personal->centro_id,
            'personal_id' => $personal->id,
            'fecha' => $datos['fecha'],
            'tipo' => ExamenPrenatal::from($datos['tipo']),
            'resultado' => $datos['resultado'],
            'alterado' => (bool) ($datos['alterado'] ?? false),
        ]);
    }

    public function cerrar(Embarazo $embarazo, DesenlaceEmbarazo $desenlace, CarbonImmutable $fecha): void
    {
        if (! $embarazo->enCurso()) {
            throw ValidationException::withMessages(['desenlace' => 'Este embarazo ya se cerró.']);
        }

        $embarazo->update(['estado' => Embarazo::TERMINADO, 'desenlace' => $desenlace, 'terminado_en' => $fecha]);
    }
}
