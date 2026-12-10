<?php

namespace Modulos\Vacunas\Services;

use App\Models\Paciente;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Models\EsquemaDosis;

/**
 * El carnet de vacunas de un paciente: cada dosis del esquema con su estado.
 *
 *   aplicada · toca (ya tiene la edad) · atrasada (pasaron los días de gracia)
 *   pendiente (todavía no tiene la edad) · fuera_de_edad · a_demanda
 */
class Carnet
{
    public const APLICADA = 'aplicada';

    public const TOCA = 'toca';

    public const ATRASADA = 'atrasada';

    public const PENDIENTE = 'pendiente';

    public const FUERA_DE_EDAD = 'fuera_de_edad';

    public const A_DEMANDA = 'a_demanda';

    /** @var Collection<int, EsquemaDosis>|null */
    private ?Collection $esquema = null;

    /**
     * @param  Collection<int, Dosis>|null  $dosis  Si ya se cargaron (para muchos pacientes).
     * @return list<array{vacuna: string, nombre: string, protege: ?string, dosis: list<array{esquema: EsquemaDosis, estado: string, programada: ?CarbonImmutable, aplicadas: list<Dosis>}>}>
     */
    public function de(Paciente $paciente, ?Collection $dosis = null, ?CarbonImmutable $hoy = null): array
    {
        $hoy ??= CarbonImmutable::today();
        $dosis ??= Dosis::with('centro')->where('paciente_id', $paciente->id)->orderBy('fecha')->get();
        $nacimiento = $paciente->fecha_nacimiento ? CarbonImmutable::parse($paciente->fecha_nacimiento) : null;
        $edad = $nacimiento ? (int) $nacimiento->diffInDays($hoy) : null;
        $gracia = (int) config('vacunas.dias_gracia', 30);

        $carnet = [];
        foreach ($this->esquema() as $fila) {
            if ($fila->sexo !== null && $fila->sexo !== $paciente->sexo?->value) {
                continue;
            }

            $aplicadas = $dosis->filter(fn (Dosis $d) => $d->vacuna === $fila->vacuna && $d->dosis === $fila->dosis)->values()->all();
            $programada = $nacimiento && ! $fila->aDemanda() ? $nacimiento->addDays($fila->edad_dias) : null;

            $estado = match (true) {
                $aplicadas !== [] => self::APLICADA,
                $fila->aDemanda() => self::A_DEMANDA,
                $edad === null => self::PENDIENTE,
                $fila->edad_maxima_dias !== null && $edad > $fila->edad_maxima_dias => self::FUERA_DE_EDAD,
                $edad >= $fila->edad_dias + $gracia => self::ATRASADA,
                $edad >= $fila->edad_dias => self::TOCA,
                default => self::PENDIENTE,
            };

            $carnet[$fila->vacuna] ??= ['vacuna' => $fila->vacuna, 'nombre' => $fila->vacuna_nombre, 'protege' => $fila->protege, 'dosis' => []];
            $carnet[$fila->vacuna]['dosis'][] = ['esquema' => $fila, 'estado' => $estado, 'programada' => $programada, 'aplicadas' => $aplicadas];
        }

        return array_values($carnet);
    }

    /**
     * Dosis atrasadas o que ya tocan, en orden de fecha prevista.
     *
     * @param  array<int, array<string, mixed>>  $carnet
     * @return list<array{vacuna: string, etiqueta: string, estado: string, programada: ?CarbonImmutable}>
     */
    public static function porAplicar(array $carnet): array
    {
        $lista = [];
        foreach ($carnet as $vacuna) {
            foreach ($vacuna['dosis'] as $d) {
                if (in_array($d['estado'], [self::ATRASADA, self::TOCA], true)) {
                    $lista[] = ['vacuna' => $vacuna['nombre'], 'etiqueta' => $d['esquema']->etiqueta, 'estado' => $d['estado'], 'programada' => $d['programada']];
                }
            }
        }

        usort($lista, fn ($a, $b) => $a['programada'] <=> $b['programada']);

        return $lista;
    }

    /** @return Collection<int, EsquemaDosis> */
    public function esquema(): Collection
    {
        return $this->esquema ??= EsquemaDosis::orderBy('orden')->orderBy('id')->get();
    }
}
