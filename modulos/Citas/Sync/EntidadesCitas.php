<?php

namespace Modulos\Citas\Sync;

use App\Models\Centro;
use App\Support\Salud;
use App\Sync\EntidadSync;
use App\Sync\RegistroSync;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Encuesta;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\AplicadorBloqueos;
use Modulos\Citas\Services\GeneradorCupos;

/**
 * Tablas del módulo Citas que se sincronizan con el central.
 *
 *   baja: feriados (los administra el central) y las citas del centro (las en línea, Etapa 6)
 *   sube: horarios, ausencias, citas, turnos y encuestas de satisfacción del centro
 *
 * Los cupos no viajan como tabla: cada lado los genera con los mismos ids (UUID v5) a partir
 * de los horarios, y su estado se deduce de las citas que llegan.
 */
class EntidadesCitas
{
    public static function registrar(RegistroSync $registro): void
    {
        $registro->registrar(EntidadSync::para(Feriado::class)->orden(15)->baja(fn ($q) => $q));

        $registro->registrar(EntidadSync::para(Horario::class)->orden(40)->sube()
            ->alAplicar(fn (array $fila) => self::regenerarCupos($fila)));

        $registro->registrar(EntidadSync::para(Bloqueo::class)->orden(40)->sube()
            ->alAplicar(fn (array $fila, ?array $anterior) => self::aplicarBloqueo($fila, $anterior)));

        $registro->registrar(EntidadSync::para(Cita::class)->orden(60)->sube()
            ->baja(function ($q, Centro $centro, bool $completo) {
                $q->where('centro_id', $centro->id);
                if ($completo) {
                    $q->whereIn('cupo_id', fn ($c) => $c->select('id')->from('cit_cupos')->where('fecha', '>=', today()->toDateString()));
                }
            })
            ->excluir(['creada_por'])
            ->incluir(['paciente_id' => 'pacientes'])
            ->adjuntos(
                fn (array $fila) => ['cupo' => (array) DB::table('cit_cupos')->where('id', $fila['cupo_id'])->first()],
                fn (array $fila, array $adjuntos) => self::asegurarCupo($adjuntos['cupo'] ?? null),
            )
            ->alAplicar(fn (array $fila, ?array $anterior) => self::actualizarCupo($fila, $anterior)));

        $registro->registrar(EntidadSync::para(Turno::class)->orden(70)->sube());
        $registro->registrar(EntidadSync::para(Encuesta::class)->orden(70)->sube());
    }

    /**
     * Si el otro lado todavía no generó el cupo de la cita (p. ej. una cita de días pasados
     * que llega tarde), se crea con los mismos datos: su id es el mismo en todos lados.
     *
     * @param  array<string, mixed>|null  $cupo
     */
    private static function asegurarCupo(?array $cupo): void
    {
        if (! $cupo || ! isset($cupo['id'])) {
            return;
        }

        $columnas = ['id', 'horario_id', 'centro_id', 'personal_id', 'servicio_id', 'consultorio_id', 'fecha', 'hora', 'canal', 'estado', 'liberado_en', 'origen', 'created_at', 'updated_at'];
        DB::table('cit_cupos')->insertOrIgnore(array_intersect_key($cupo, array_flip($columnas)));
    }

    /**
     * El cupo de una cita vigente queda reservado; el de una cancelada vuelve a estar libre.
     *
     * @param  array<string, mixed>  $fila
     * @param  array<string, mixed>|null  $anterior
     */
    private static function actualizarCupo(array $fila, ?array $anterior): void
    {
        if ($anterior && $anterior['cupo_id'] !== $fila['cupo_id']) {
            self::liberarSiNadieLoUsa($anterior['cupo_id']);
        }

        if ($fila['estado'] === EstadoCita::Cancelada->value) {
            self::liberarSiNadieLoUsa($fila['cupo_id']);
        } else {
            DB::table('cit_cupos')->where('id', $fila['cupo_id'])->update(['estado' => EstadoCupo::Reservado->value, 'updated_at' => now()]);
        }
    }

    private static function liberarSiNadieLoUsa(string $cupoId): void
    {
        $ocupado = DB::table('cit_citas')->where('cupo_id', $cupoId)->where('estado', '!=', EstadoCita::Cancelada->value)->exists();

        if (! $ocupado) {
            DB::table('cit_cupos')->where('id', $cupoId)->where('estado', EstadoCupo::Reservado->value)
                ->update(['estado' => EstadoCupo::Libre->value, 'updated_at' => now()]);
        }
    }

    /**
     * En el central, un horario nuevo o editado genera sus cupos, igual que en el centro.
     *
     * @param  array<string, mixed>  $fila
     */
    private static function regenerarCupos(array $fila): void
    {
        if (Salud::esCentral() && $horario = Horario::withTrashed()->find($fila['id'])) {
            app(GeneradorCupos::class)->regenerarHorario($horario);
        }
    }

    /**
     * En el central, una ausencia bloquea (o libera, si se borró) los cupos de su periodo.
     *
     * @param  array<string, mixed>  $fila
     * @param  array<string, mixed>|null  $anterior
     */
    private static function aplicarBloqueo(array $fila, ?array $anterior): void
    {
        if (! Salud::esCentral() || ! $centro = Centro::find($fila['centro_id'])) {
            return;
        }

        $desde = CarbonImmutable::parse(min($fila['desde'], $anterior['desde'] ?? $fila['desde']));
        $hasta = CarbonImmutable::parse(max($fila['hasta'], $anterior['hasta'] ?? $fila['hasta']));
        app(AplicadorBloqueos::class)->aplicar($centro, $desde, $hasta);
    }
}
