<?php

namespace Modulos\HistoriaClinica\Services;

use App\Events\RecetaEmitida;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Models\Aclaracion;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\Receta;

/**
 * Ciclo de una consulta:
 *
 *   abrir → guardar (las veces que haga falta) → cerrar → aclarar
 *      └──→ descartar (solo un borrador)
 *
 * Al cerrar con medicamentos se emite RecetaEmitida (la recibe Farmacia, si está activa).
 */
class RegistroConsultas
{
    public function __construct(private readonly Preconsultas $preconsultas) {}

    /**
     * Borrador del profesional para el paciente hoy, o uno nuevo.
     */
    public function abrir(Paciente $paciente, Personal $profesional, ?string $servicioId = null): Consulta
    {
        $hoy = Consulta::where('paciente_id', $paciente->id)
            ->where('personal_id', $profesional->id)
            ->where('estado', EstadoConsulta::Borrador)
            ->whereDate('atendida_en', today())
            ->latest('atendida_en')
            ->first();

        $consulta = $hoy ?? Consulta::create([
            'centro_id' => $profesional->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $profesional->id,
            'servicio_id' => $servicioId,
            'atendida_en' => now(),
            'primera_vez' => $this->esPrimeraVez($paciente->id, $profesional->centro_id),
            'estado' => EstadoConsulta::Borrador,
        ]);

        // Los signos que tomó enfermería hoy pasan a la consulta.
        $this->preconsultas->aplicar($consulta);

        return $consulta;
    }

    /**
     * Una cita terminó en el consultorio (evento CitaAtendida): se vincula con la consulta que
     * el profesional escribió hoy a ese paciente o, si no escribió nada, queda un borrador
     * pendiente para que la complete.
     */
    public function registrarAtencion(string $citaId, string $pacienteId, string $personalId, string $centroId, ?string $servicioId): ?Consulta
    {
        if ($existente = Consulta::withTrashed()->where('cita_id', $citaId)->first()) {
            return $existente;
        }

        $deHoy = Consulta::where('paciente_id', $pacienteId)
            ->where('personal_id', $personalId)
            ->whereNull('cita_id')
            ->whereDate('atendida_en', today())
            ->latest('atendida_en')
            ->first();

        try {
            if ($deHoy) {
                $deHoy->update(['cita_id' => $citaId, 'servicio_id' => $deHoy->servicio_id ?? $servicioId]);
                $this->preconsultas->aplicar($deHoy);

                return $deHoy;
            }

            $consulta = Consulta::create([
                'centro_id' => $centroId,
                'paciente_id' => $pacienteId,
                'personal_id' => $personalId,
                'servicio_id' => $servicioId,
                'cita_id' => $citaId,
                'atendida_en' => now(),
                'primera_vez' => $this->esPrimeraVez($pacienteId, $centroId),
                'estado' => EstadoConsulta::Borrador,
            ]);
            $this->preconsultas->aplicar($consulta);

            return $consulta;
        } catch (UniqueConstraintViolationException) {
            // Dos avisos de la misma cita a la vez: el otro ya la registró.
            return Consulta::withTrashed()->where('cita_id', $citaId)->first();
        }
    }

    /**
     * Guarda el borrador: textos, signos vitales, diagnósticos y receta.
     *
     * @param  array{diagnosticos?: list<array{codigo: string, tipo: string}>, principal?: int|null, prescripciones?: list<array{medicamento: string, cantidad?: int|null, indicaciones?: string|null}>}  $datos
     */
    public function guardar(Consulta $consulta, array $datos): void
    {
        $this->exigirBorrador($consulta);

        DB::transaction(function () use ($consulta, $datos) {
            $consulta->update(array_intersect_key($datos, array_flip([...Consulta::TEXTOS, ...Consulta::SIGNOS])));

            $diagnosticos = array_values($datos['diagnosticos'] ?? []);
            $principal = isset($datos['principal'], $diagnosticos[(int) $datos['principal']]) ? (int) $datos['principal'] : 0;

            $consulta->diagnosticos()->delete();
            foreach ($diagnosticos as $i => $diagnostico) {
                $consulta->diagnosticos()->create([
                    'cie10_codigo' => $diagnostico['codigo'],
                    'tipo' => $diagnostico['tipo'] ?? TipoDiagnostico::Presuntivo->value,
                    'principal' => $i === $principal,
                    'orden' => $i + 1,
                ]);
            }

            $prescripciones = array_values($datos['prescripciones'] ?? []);
            $receta = $consulta->receta()->first();

            if ($prescripciones === []) {
                $receta?->delete();

                return;
            }

            $receta ??= $consulta->receta()->create();
            $receta->items()->delete();
            foreach ($prescripciones as $i => $item) {
                $receta->items()->create([
                    'orden' => $i + 1,
                    'medicamento' => $item['medicamento'],
                    'cantidad' => $item['cantidad'] ?? null,
                    'indicaciones' => $item['indicaciones'] ?? null,
                ]);
            }
        });
    }

    /**
     * Cierra (firma) la consulta. Exige el motivo y al menos un diagnóstico.
     *
     * @throws ValidationException
     */
    public function cerrar(Consulta $consulta): void
    {
        $this->exigirBorrador($consulta);

        $errores = [];
        if (blank($consulta->motivo)) {
            $errores['motivo'] = 'Para cerrar la consulta escribe el motivo.';
        }
        if (! $consulta->diagnosticos()->exists()) {
            $errores['diagnosticos'] = 'Para cerrar la consulta agrega al menos un diagnóstico CIE-10.';
        }
        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        $receta = DB::transaction(function () use ($consulta) {
            $consulta->update(['estado' => EstadoConsulta::Cerrada, 'cerrada_en' => now()]);

            $receta = $consulta->receta()->first();
            $receta?->update(['emitida_en' => now()]);

            return $receta;
        });

        if ($receta instanceof Receta) {
            $items = $receta->items()->get()->map(fn ($item) => [
                'id' => $item->id,
                'medicamento' => $item->medicamento,
                'codigo_liname' => $item->codigo_liname,
                'cantidad' => $item->cantidad,
                'indicaciones' => $item->indicaciones,
            ])->all();

            RecetaEmitida::dispatch($receta->id, $consulta->id, $consulta->paciente_id, $consulta->personal_id, $consulta->centro_id, $items);
        }
    }

    public function aclarar(Consulta $consulta, Personal $profesional, string $texto): Aclaracion
    {
        if (! $consulta->estaCerrada()) {
            throw new LogicException('Solo se aclaran consultas cerradas: un borrador se corrige directamente.');
        }

        return $consulta->aclaraciones()->create(['personal_id' => $profesional->id, 'texto' => $texto]);
    }

    /**
     * Descarta un borrador (queda en la base, marcado como eliminado).
     */
    public function descartar(Consulta $consulta): void
    {
        $this->exigirBorrador($consulta);

        $consulta->delete();
    }

    /**
     * Primera consulta del paciente en el centro en el año (SNIS: consulta nueva o repetida).
     */
    private function esPrimeraVez(string $pacienteId, string $centroId): bool
    {
        return ! Consulta::where('paciente_id', $pacienteId)
            ->where('centro_id', $centroId)
            ->whereYear('atendida_en', now()->year)
            ->exists();
    }

    private function exigirBorrador(Consulta $consulta): void
    {
        if ($consulta->estaCerrada()) {
            throw new LogicException('La consulta ya está cerrada: agrega una aclaración.');
        }
    }
}
