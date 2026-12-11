<?php

namespace Modulos\HistoriaClinica\Services;

use App\Models\Paciente;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Models\ControlPrenatal;
use Modulos\HistoriaClinica\Models\ControlPuerperio;
use Modulos\HistoriaClinica\Models\EntregaSuplemento;
use Modulos\HistoriaClinica\Models\Embarazo;

/**
 * Seguimiento materno-infantil del centro (Etapa 15): quién faltó a su próximo control y a
 * qué niños les toca un suplemento. También da los controles de mañana para el aviso por
 * SMS o WhatsApp.
 */
class Seguimiento
{
    public const PRENATAL = 'prenatal';

    public const PUERPERIO = 'puerperio';

    public const CRECIMIENTO = 'crecimiento';

    public const SUPLEMENTO = 'suplemento';

    public const ETIQUETAS = [
        self::PRENATAL => 'Control prenatal',
        self::PUERPERIO => 'Control de puerperio',
        self::CRECIMIENTO => 'Control de crecimiento',
        self::SUPLEMENTO => 'Suplemento',
    ];

    public function __construct(private readonly Suplementos $suplementos) {}

    /**
     * Pendientes a hoy: controles cuya fecha pasó sin un control nuevo, puérperas sin
     * control y suplementos que tocan.
     *
     * @return Collection<int, array{tipo: string, paciente: Paciente, desde: CarbonImmutable, detalle: string}>
     */
    public function faltantes(string $centroId, ?CarbonImmutable $hoy = null): Collection
    {
        $hoy ??= CarbonImmutable::today();
        $filas = collect();

        foreach ($this->ultimosPrenatales($centroId) as $control) {
            if ($control->proximo_control?->lt($hoy)) {
                $filas->push(['tipo' => self::PRENATAL, 'paciente' => $control->embarazo->paciente, 'desde' => CarbonImmutable::parse($control->proximo_control),
                    'detalle' => "{$control->numero}.º control el ".$control->fecha->format('d/m/Y'), 'url' => route('historia.embarazos.show', $control->embarazo_id)]);
            }
        }

        foreach ($this->puerperas($centroId, $hoy) as $embarazo) {
            $ultimo = $embarazo->controlesPuerperio->last();
            $desde = $ultimo ? $ultimo->proximo_control : $embarazo->terminado_en;
            if ($desde && CarbonImmutable::parse($desde)->lt($hoy) && (! $ultimo || $ultimo->proximo_control)) {
                $filas->push(['tipo' => self::PUERPERIO, 'paciente' => $embarazo->paciente, 'desde' => CarbonImmutable::parse($desde),
                    'detalle' => $ultimo ? "{$ultimo->numero}.º control el ".$ultimo->fecha->format('d/m/Y') : 'Sin control desde el parto del '.$embarazo->terminado_en->format('d/m/Y'),
                    'url' => route('historia.embarazos.show', $embarazo)]);
            }
        }

        foreach ($this->ultimosCrecimiento($centroId, $hoy) as $control) {
            if ($control->proximo_control?->lt($hoy)) {
                $filas->push(['tipo' => self::CRECIMIENTO, 'paciente' => $control->paciente, 'desde' => CarbonImmutable::parse($control->proximo_control),
                    'detalle' => 'Último control el '.$control->fecha->format('d/m/Y'), 'url' => route('historia.crecimiento', $control->paciente_id)]);
            }
        }

        $ninos = $this->ninosDelCentro($centroId, $hoy);
        $entregas = EntregaSuplemento::whereIn('paciente_id', $ninos->pluck('id'))->get()->groupBy('paciente_id');
        foreach ($ninos as $nino) {
            foreach (Suplementos::porEntregar($this->suplementos->estado($nino, $entregas->get($nino->id, collect()), $hoy)) as $dosis) {
                $filas->push(['tipo' => self::SUPLEMENTO, 'paciente' => $nino, 'desde' => $dosis['desde'],
                    'detalle' => $dosis['esquema']->nombre.' · '.$dosis['esquema']->etiqueta, 'url' => route('historia.suplementos', $nino)]);
            }
        }

        return $filas->sortBy(fn (array $f) => $f['desde']->toDateString())->values();
    }

    /**
     * Controles con fecha para un día (para el aviso del día anterior): [clave, paciente].
     *
     * @return Collection<int, array{clave: string, paciente: Paciente}>
     */
    public function programados(string $centroId, CarbonImmutable $dia): Collection
    {
        $filas = collect();

        foreach ($this->ultimosPrenatales($centroId) as $c) {
            if ($c->proximo_control?->isSameDay($dia)) {
                $filas->push(['clave' => "control:prenatal:{$c->id}", 'paciente' => $c->embarazo->paciente]);
            }
        }
        foreach ($this->puerperas($centroId, $dia) as $e) {
            $ultimo = $e->controlesPuerperio->last();
            if ($ultimo?->proximo_control?->isSameDay($dia)) {
                $filas->push(['clave' => "control:puerperio:{$ultimo->id}", 'paciente' => $e->paciente]);
            }
        }
        foreach ($this->ultimosCrecimiento($centroId, $dia) as $c) {
            if ($c->proximo_control?->isSameDay($dia)) {
                $filas->push(['clave' => "control:crecimiento:{$c->id}", 'paciente' => $c->paciente]);
            }
        }

        return $filas;
    }

    /** @return Collection<int, ControlPrenatal> El último control de cada embarazo en curso del centro. */
    private function ultimosPrenatales(string $centroId): Collection
    {
        return ControlPrenatal::with('embarazo.paciente')
            ->whereHas('embarazo', fn ($q) => $q->where('centro_id', $centroId)->where('estado', Embarazo::EN_CURSO))
            ->orderBy('numero')->get()
            ->groupBy('embarazo_id')->map->last()->values();
    }

    /** @return Collection<int, Embarazo> Partos del centro todavía dentro del puerperio. */
    private function puerperas(string $centroId, CarbonImmutable $hoy): Collection
    {
        return Embarazo::with(['paciente', 'controlesPuerperio'])
            ->where('centro_id', $centroId)
            ->whereIn('desenlace', ['parto', 'cesarea'])
            ->where('terminado_en', '>=', $hoy->subDays((int) config('historia.puerperio_dias', 42))->toDateString())
            ->get();
    }

    /** @return Collection<int, ControlCrecimiento> El último control de cada menor de 5 años del centro. */
    private function ultimosCrecimiento(string $centroId, CarbonImmutable $hoy): Collection
    {
        return ControlCrecimiento::with('paciente')
            ->where('centro_id', $centroId)
            ->whereHas('paciente', fn ($q) => $q->where('fecha_nacimiento', '>', $hoy->subDays(ControlesCrecimiento::EDAD_MAXIMA_DIAS)->toDateString()))
            ->orderBy('fecha')->orderBy('created_at')->get()
            ->groupBy('paciente_id')->map->last()->values();
    }

    /** @return Collection<int, Paciente> Menores de 5 años registrados en el centro o con controles en él. */
    private function ninosDelCentro(string $centroId, CarbonImmutable $hoy): Collection
    {
        $limite = $hoy->subDays(ControlesCrecimiento::EDAD_MAXIMA_DIAS)->toDateString();

        return Paciente::query()
            ->where('fecha_nacimiento', '>', $limite)
            ->where(fn ($q) => $q->where('centro_registro_id', $centroId)
                ->orWhereIn('id', ControlCrecimiento::where('centro_id', $centroId)->select('paciente_id')))
            ->get();
    }
}
