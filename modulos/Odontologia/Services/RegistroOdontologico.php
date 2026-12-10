<?php

namespace Modulos\Odontologia\Services;

use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\Odontologia\Enums\Procedimiento;
use Modulos\Odontologia\Models\Atencion;
use Modulos\Odontologia\Models\HallazgoDental;

/**
 * Registrar y corregir (el mismo día) una atención odontológica con su odontograma.
 */
class RegistroOdontologico
{
    /**
     * @param  array{motivo?: ?string, observaciones?: ?string, hallazgos?: iterable<array<string, mixed>>, procedimientos?: iterable<array<string, mixed>>}  $datos
     */
    public function registrar(Paciente $paciente, Personal $personal, array $datos): Atencion
    {
        return DB::transaction(function () use ($paciente, $personal, $datos) {
            $atencion = Atencion::create([
                'centro_id' => $personal->centro_id,
                'paciente_id' => $paciente->id,
                'personal_id' => $personal->id,
                'fecha' => now(),
                'primera_vez' => ! Atencion::where('paciente_id', $paciente->id)->where('centro_id', $personal->centro_id)
                    ->whereYear('fecha', now()->year)->exists(),
            ]);

            $this->guardar($atencion, $datos);

            return $atencion;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Atencion $atencion, Personal $personal, array $datos): void
    {
        if (! $atencion->editablePor($personal)) {
            throw ValidationException::withMessages(['motivo' => 'Solo su autor corrige una atención, y el mismo día.']);
        }

        DB::transaction(fn () => $this->guardar($atencion, $datos));
    }

    /**
     * Marcas del último odontograma del paciente en el centro, para empezar el nuevo desde ahí.
     *
     * @return list<array{pieza: int, cara: ?string, hallazgo: string}>
     */
    public function ultimoOdontograma(string $pacienteId, string $centroId): array
    {
        $ultima = Atencion::where('paciente_id', $pacienteId)->where('centro_id', $centroId)->latest('fecha')->first();

        return $ultima ? self::marcas($ultima) : [];
    }

    /** @return list<array{pieza: int, cara: ?string, hallazgo: string}> */
    public static function marcas(Atencion $atencion): array
    {
        return $atencion->hallazgos()->orderBy('pieza')->get()
            ->map(fn (HallazgoDental $h) => ['pieza' => $h->pieza, 'cara' => $h->cara, 'hallazgo' => $h->hallazgo->value])->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(Atencion $atencion, array $datos): void
    {
        $marcas = Odontograma::normalizar($datos['hallazgos'] ?? []);

        $procedimientos = [];
        foreach ($datos['procedimientos'] ?? [] as $p) {
            $tipo = Procedimiento::tryFrom((string) ($p['tipo'] ?? ''));
            $pieza = filled($p['pieza'] ?? null) ? (int) $p['pieza'] : null;
            if (! $tipo || ($pieza !== null && ! Odontograma::esPieza($pieza))) {
                throw ValidationException::withMessages(['procedimientos' => 'Revisa los procedimientos: tipo o pieza no válidos.']);
            }
            $procedimientos[] = ['tipo' => $tipo, 'pieza' => $pieza];
        }

        $atencion->update([
            'motivo' => $datos['motivo'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
            ...Odontograma::indices($marcas),
        ]);

        $atencion->hallazgos()->delete();
        $atencion->hallazgos()->createMany(array_map(fn ($m) => [...$m, 'hallazgo' => $m['hallazgo']->value], $marcas));
        $atencion->procedimientos()->delete();
        $atencion->procedimientos()->createMany(array_map(fn ($p) => [...$p, 'tipo' => $p['tipo']->value], $procedimientos));
    }
}
