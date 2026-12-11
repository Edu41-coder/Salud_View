<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\Sexo;
use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Enums\Medicion;
use Modulos\HistoriaClinica\Enums\TipoParto;
use Modulos\HistoriaClinica\Models\ControlPuerperio;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Models\Parto;
use Modulos\HistoriaClinica\Models\RecienNacido;

/**
 * Parto y puerperio (Etapa 15).
 *
 * Registrar el parto cierra el embarazo (parto o cesárea) y registra a cada recién nacido
 * vivo como paciente nuevo, con código temporal hasta que tenga CI, los apellidos, el
 * domicilio, el celular y el consentimiento de avisos de la madre (la ventanilla los
 * corrige después). Si se anotaron su peso y su talla, queda también su primer control de
 * crecimiento.
 */
class Partos
{
    public function __construct(private readonly ControlesCrecimiento $crecimiento) {}

    /**
     * @param  array{fecha_hora: string, tipo: string, lugar: string, atendido_por: string, complicado?: bool, complicaciones?: ?string, recien_nacidos: list<array<string, mixed>>}  $datos
     */
    public function registrar(Embarazo $embarazo, Personal $personal, array $datos): Parto
    {
        return DB::transaction(function () use ($embarazo, $personal, $datos) {
            $embarazo = Embarazo::with('paciente')->lockForUpdate()->findOrFail($embarazo->id);
            if (Parto::where('embarazo_id', $embarazo->id)->exists()) {
                throw ValidationException::withMessages(['fecha_hora' => 'El parto de este embarazo ya está registrado.']);
            }
            if (! $embarazo->enCurso() && ! $embarazo->terminoEnParto()) {
                throw ValidationException::withMessages(['fecha_hora' => 'Este embarazo se cerró sin parto.']);
            }

            $fecha = CarbonImmutable::parse($datos['fecha_hora']);
            $dias = $embarazo->edadGestacional($fecha);
            if ($dias < 140 || $dias > 315 || $fecha->isFuture()) {
                throw ValidationException::withMessages(['fecha_hora' => 'Con esa fecha la edad gestacional sería de '.Embarazo::semanas(max(0, $dias)).': revisa la fecha.']);
            }
            if (($datos['recien_nacidos'] ?? []) === []) {
                throw ValidationException::withMessages(['recien_nacidos' => 'Registra al menos un recién nacido.']);
            }

            $tipo = TipoParto::from($datos['tipo']);
            $parto = Parto::create([
                'embarazo_id' => $embarazo->id,
                'centro_id' => $personal->centro_id,
                'personal_id' => $personal->id,
                'fecha_hora' => $fecha,
                'edad_gestacional' => $dias,
                'tipo' => $tipo,
                'lugar' => $datos['lugar'],
                'atendido_por' => $datos['atendido_por'],
                'complicado' => (bool) ($datos['complicado'] ?? false),
                'complicaciones' => $datos['complicaciones'] ?? null,
            ]);

            $gemelos = count($datos['recien_nacidos']) > 1;
            foreach (array_values($datos['recien_nacidos']) as $i => $rn) {
                $this->recienNacido($parto, $embarazo->paciente, $personal, $i + 1, $gemelos, $fecha, $rn);
            }

            if ($embarazo->enCurso()) {
                $embarazo->update([
                    'estado' => Embarazo::TERMINADO,
                    'desenlace' => $tipo === TipoParto::Cesarea ? DesenlaceEmbarazo::Cesarea : DesenlaceEmbarazo::Parto,
                    'terminado_en' => $fecha->toDateString(),
                ]);
            }

            return $parto;
        });
    }

    /**
     * Control de puerperio: solo después de un parto y dentro de los días del puerperio.
     *
     * @param  array<string, mixed>  $datos
     */
    public function registrarPuerperio(Embarazo $embarazo, Personal $personal, array $datos): ControlPuerperio
    {
        return DB::transaction(function () use ($embarazo, $personal, $datos) {
            $embarazo = Embarazo::lockForUpdate()->findOrFail($embarazo->id);
            if (! $embarazo->terminoEnParto() || ! $embarazo->terminado_en) {
                throw ValidationException::withMessages(['fecha' => 'El control de puerperio es después del parto: registra primero el parto.']);
            }

            $fecha = CarbonImmutable::parse($datos['fecha'] ?? today());
            $dias = (int) $embarazo->terminado_en->diffInDays($fecha, false);
            if ($dias < 0 || $dias > (int) config('historia.puerperio_dias', 42)) {
                throw ValidationException::withMessages(['fecha' => 'El puerperio son los '.config('historia.puerperio_dias', 42).' días después del parto: revisa la fecha.']);
            }

            return ControlPuerperio::create([
                'embarazo_id' => $embarazo->id,
                'centro_id' => $personal->centro_id,
                'personal_id' => $personal->id,
                'fecha' => $fecha,
                'numero' => (int) ControlPuerperio::where('embarazo_id', $embarazo->id)->max('numero') + 1,
                'dias_posparto' => $dias,
                ...array_intersect_key($datos, array_flip([
                    'presion_sistolica', 'presion_diastolica', 'temperatura', 'involucion_normal', 'loquios_normales',
                    'lactancia_exclusiva', 'anticoncepcion', 'hierro', 'observaciones', 'proximo_control',
                ])),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $datos  sexo, vivo, peso_gramos, talla, perimetro_cefalico, apgar_1, apgar_5, observaciones
     */
    private function recienNacido(Parto $parto, Paciente $madre, Personal $personal, int $orden, bool $gemelos, CarbonImmutable $fecha, array $datos): RecienNacido
    {
        $vivo = (bool) ($datos['vivo'] ?? true);
        $sexo = Sexo::from($datos['sexo']);

        $paciente = $vivo ? Paciente::create([
            'sin_documento' => true,
            'nombres' => 'Recién nacido'.($gemelos ? " {$orden}" : ''),
            'apellido_paterno' => $madre->apellido_paterno,
            'apellido_materno' => $madre->apellido_materno,
            'fecha_nacimiento' => $fecha->toDateString(),
            'sexo' => $sexo,
            'celular' => $madre->celular,
            'acepta_avisos' => $madre->acepta_avisos,
            'idioma' => $madre->idioma,
            'direccion' => $madre->direccion,
            'centro_registro_id' => $personal->centro_id,
        ]) : null;

        $rn = $parto->recienNacidos()->create([
            'paciente_id' => $paciente?->id,
            'orden' => $orden,
            'sexo' => $sexo,
            'vivo' => $vivo,
            ...array_intersect_key($datos, array_flip(['peso_gramos', 'talla', 'perimetro_cefalico', 'apgar_1', 'apgar_5', 'observaciones'])),
        ]);

        // Su primer control de crecimiento: el peso y la talla al nacer (acostado).
        if ($paciente && filled($datos['peso_gramos'] ?? null) && filled($datos['talla'] ?? null)) {
            $this->crecimiento->registrar($paciente, $personal, [
                'fecha' => $fecha->toDateString(),
                'peso' => round($datos['peso_gramos'] / 1000, 2),
                'talla' => $datos['talla'],
                'medicion' => Medicion::Acostado->value,
                'perimetro_cefalico' => $datos['perimetro_cefalico'] ?? null,
            ]);
        }

        return $rn;
    }
}
