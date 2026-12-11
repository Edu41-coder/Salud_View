<?php

namespace Modulos\HistoriaClinica\Services;

use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Modulos\HistoriaClinica\Enums\IndicadorOms;
use Modulos\HistoriaClinica\Enums\Medicion;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;

/**
 * Control de crecimiento del menor de 5 años (Etapa 12) con sus puntajes Z.
 *
 * Los patrones de la OMS usan longitud (acostado) hasta los 2 años y estatura (de pie)
 * después. Si se midió de la otra forma se corrige 0,7 cm, como indica la OMS.
 */
class ControlesCrecimiento
{
    /** Los patrones de la OMS llegan hasta los 5 años (60 meses). */
    public const EDAD_MAXIMA_DIAS = 1856;

    private const DOS_ANIOS_DIAS = 731;

    private const CORRECCION_CM = 0.7;

    public function __construct(private readonly PuntajeZ $puntaje) {}

    /**
     * @param  array<string, mixed>  $datos  fecha, peso, talla, medicion, perimetro_cefalico, observaciones
     */
    public function registrar(Paciente $paciente, Personal $personal, array $datos): ControlCrecimiento
    {
        $fecha = CarbonImmutable::parse($datos['fecha'] ?? today());
        $edad = (int) $paciente->fecha_nacimiento->diffInDays($fecha, false);
        if ($edad < 0 || $edad > self::EDAD_MAXIMA_DIAS) {
            throw ValidationException::withMessages(['fecha' => 'El control de crecimiento es para menores de 5 años a la fecha del control.']);
        }

        $medicion = Medicion::from($datos['medicion']);
        $peso = (float) $datos['peso'];
        $talla = (float) $datos['talla'];

        return ControlCrecimiento::create([
            'centro_id' => $personal->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $personal->id,
            'fecha' => $fecha,
            'edad_dias' => $edad,
            'peso' => $peso,
            'talla' => $talla,
            'medicion' => $medicion,
            'perimetro_cefalico' => $datos['perimetro_cefalico'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
            'proximo_control' => filled($datos['proximo_control'] ?? null)
                ? $datos['proximo_control']
                : ($edad < self::EDAD_MAXIMA_DIAS ? ProximoControl::sugerir(ProximoControl::CRECIMIENTO, $edad, $fecha) : null),
            ...$this->puntajes($paciente, $edad, $peso, $talla, $medicion),
        ]);
    }

    /**
     * @return array{z_peso_edad: ?float, z_talla_edad: ?float, z_peso_talla: ?float}
     */
    public function puntajes(Paciente $paciente, int $edad, float $peso, float $talla, Medicion $medicion): array
    {
        $menorDeDos = $edad < self::DOS_ANIOS_DIAS;
        $talla = match (true) {
            $menorDeDos && $medicion === Medicion::DePie => $talla + self::CORRECCION_CM,
            ! $menorDeDos && $medicion === Medicion::Acostado => $talla - self::CORRECCION_CM,
            default => $talla,
        };

        return [
            'z_peso_edad' => $this->puntaje->calcular(IndicadorOms::PesoEdad, $paciente->sexo, $edad, $peso),
            'z_talla_edad' => $this->puntaje->calcular(IndicadorOms::TallaEdad, $paciente->sexo, $edad, $talla),
            'z_peso_talla' => $this->puntaje->calcular($menorDeDos ? IndicadorOms::PesoLongitud : IndicadorOms::PesoEstatura, $paciente->sexo, $talla, $peso),
        ];
    }
}
