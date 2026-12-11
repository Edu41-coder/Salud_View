<?php

namespace Modulos\HistoriaClinica\Services;

use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modulos\HistoriaClinica\Models\EntregaSuplemento;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;

/**
 * Suplementos del menor de 5 años (Etapa 15): estado de cada dosis del esquema para un niño
 * y registro de las entregas.
 *
 * Estados: entregada · toca (ya tiene la edad y no pasó la edad máxima) · proxima · vencida
 * (pasó la edad máxima sin entrega).
 */
class Suplementos
{
    public const ENTREGADA = 'entregada';

    public const TOCA = 'toca';

    public const PROXIMA = 'proxima';

    public const VENCIDA = 'vencida';

    /**
     * @param  Collection<int, EntregaSuplemento>|null  $entregas  Las del niño (si ya se cargaron)
     * @return list<array{esquema: EsquemaSuplemento, estado: string, entrega: ?EntregaSuplemento, desde: CarbonImmutable}>
     */
    public function estado(Paciente $nino, ?Collection $entregas = null, ?CarbonImmutable $hoy = null): array
    {
        $hoy ??= CarbonImmutable::today();
        if (! $nino->fecha_nacimiento) {
            return [];
        }

        $nacimiento = CarbonImmutable::parse($nino->fecha_nacimiento);
        $edad = (int) $nacimiento->diffInDays($hoy);
        $entregas ??= EntregaSuplemento::where('paciente_id', $nino->id)->get();
        $porDosis = $entregas->keyBy(fn (EntregaSuplemento $e) => $e->suplemento.'|'.$e->dosis);

        return EsquemaSuplemento::orderBy('orden')->get()->map(function (EsquemaSuplemento $e) use ($porDosis, $edad, $nacimiento) {
            $entrega = $porDosis->get($e->suplemento.'|'.$e->dosis);

            return [
                'esquema' => $e,
                'estado' => match (true) {
                    $entrega !== null => self::ENTREGADA,
                    $edad < $e->edad_dias => self::PROXIMA,
                    $e->edad_maxima_dias !== null && $edad > $e->edad_maxima_dias => self::VENCIDA,
                    default => self::TOCA,
                },
                'entrega' => $entrega,
                'desde' => $nacimiento->addDays($e->edad_dias),
            ];
        })->all();
    }

    /** @param  list<array{estado: string}>  $estado */
    public static function porEntregar(array $estado): array
    {
        return array_values(array_filter($estado, fn (array $d) => $d['estado'] === self::TOCA));
    }

    public function entregar(Paciente $nino, Personal $personal, string $suplemento, int $dosis, string $fecha): EntregaSuplemento
    {
        $esquema = EsquemaSuplemento::where('suplemento', $suplemento)->where('dosis', $dosis)->first();
        if (! $esquema) {
            throw ValidationException::withMessages(['dosis' => 'Esa dosis no está en el esquema de suplementos.']);
        }

        $fecha = CarbonImmutable::parse($fecha);
        $edad = (int) CarbonImmutable::parse($nino->fecha_nacimiento)->diffInDays($fecha, false);
        if ($edad < 0 || $edad > ControlesCrecimiento::EDAD_MAXIMA_DIAS) {
            throw ValidationException::withMessages(['fecha' => 'Los suplementos del esquema son para menores de 5 años a la fecha de la entrega.']);
        }

        try {
            return EntregaSuplemento::create([
                'centro_id' => $personal->centro_id,
                'paciente_id' => $nino->id,
                'personal_id' => $personal->id,
                'fecha' => $fecha,
                'suplemento' => $esquema->suplemento,
                'dosis' => $esquema->dosis,
                'edad_dias' => $edad,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['dosis' => 'Esa dosis ya se entregó a este niño.']);
        }
    }
}
