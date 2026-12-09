<?php

namespace App\Sync;

use App\Support\Salud;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aplica un registro que llegó del otro lado (subida en el central, bajada en el centro).
 * Escribe directo en la tabla, sin eventos de Eloquent: conserva el updated_at de origen
 * y no vuelve a anotar el cambio en sync_outbox.
 *
 * Regla: si este lado no cambió el registro desde la última versión acordada («base»),
 * se aplica la versión más nueva. Si los dos lo cambiaron, gana el dueño (columna
 * origen) y queda constancia en sync_conflictos (solo nombres de campos).
 */
class ReceptorSync
{
    public const APLICADO = 'aplicado';

    public const IGUAL = 'igual';

    public const ANTIGUO = 'antiguo';

    public const CONFLICTO = 'conflicto';

    public const ERROR = 'error';

    /** Columnas que no cuentan como diferencia de contenido. */
    private const TECNICAS = ['created_at', 'updated_at', 'sincronizado_en', 'origen'];

    /** @var array<string, list<string>> */
    private array $columnas = [];

    /**
     * @param  array<string, mixed>  $datos  Fila completa, tal como está en la base del emisor.
     * @param  string|null  $base  updated_at de la última versión que el emisor acordó con este lado
     *                             (null: se usa la que este lado tiene anotada en sincronizado_en).
     * @param  array<string, mixed>  $adjuntos  Datos extra del emisor (ver EntidadSync::adjuntos).
     * @return array{resultado: string, datos?: array<string, mixed>, error?: string}
     */
    public function aplicar(EntidadSync $entidad, string $operacion, string $id, array $datos, ?string $base, string $emisor, array $adjuntos = []): array
    {
        try {
            return DB::transaction(function () use ($entidad, $operacion, $id, $datos, $base, $emisor, $adjuntos) {
                if ($operacion === BandejaSync::ELIMINAR) {
                    return $this->eliminar($entidad, $id);
                }
                if ($entidad->antes) {
                    ($entidad->antes)($datos, $adjuntos);
                }

                return $this->guardar($entidad, $id, $this->filtrar($entidad, $datos), $base, $emisor);
            });
        } catch (UniqueConstraintViolationException) {
            $this->anotarConflicto($entidad, $id, 'duplicado', [], null, $emisor);

            return ['resultado' => self::ERROR, 'error' => 'duplicado'];
        } catch (QueryException $e) {
            // Solo el código: el mensaje de la base puede contener datos personales.
            return ['resultado' => self::ERROR, 'error' => 'sql-'.($e->errorInfo[1] ?? $e->getCode())];
        }
    }

    /**
     * Fila tal como debe viajar al otro lado (sin columnas excluidas ni sincronizado_en).
     *
     * @return array<string, mixed>|null
     */
    public function fila(EntidadSync $entidad, string $id): ?array
    {
        $fila = DB::table($entidad->tabla)->where('id', $id)->first();

        return $fila ? $this->filtrar($entidad, (array) $fila) : null;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function filtrar(EntidadSync $entidad, array $datos): array
    {
        $permitidas = array_diff($this->columnas($entidad), $entidad->excluir, ['sincronizado_en']);

        return array_intersect_key($datos, array_flip($permitidas));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(EntidadSync $entidad, string $id, array $datos, ?string $base, string $emisor): array
    {
        $datos['id'] = $id;
        $tabla = DB::table($entidad->tabla);
        $existente = (clone $tabla)->where('id', $id)->lockForUpdate()->first();
        $existente = $existente ? (array) $existente : null;
        $nueva = (string) ($datos['updated_at'] ?? '');

        if ($existente === null) {
            (clone $tabla)->insert($datos + ['sincronizado_en' => $nueva ?: null]);
            $this->despues($entidad, $datos, null);

            return ['resultado' => self::APLICADO];
        }

        $actual = (string) $existente['updated_at'];

        if ($nueva === $actual) {
            (clone $tabla)->where('id', $id)->update(['sincronizado_en' => $actual]);

            return ['resultado' => self::IGUAL];
        }

        // ¿Cambió aquí desde la última versión acordada? En un centro, además, cuenta lo
        // que todavía espera en sync_outbox.
        $referencia = (string) ($base ?? $existente['sincronizado_en'] ?? $existente['created_at']);
        $cambioAqui = $actual > $referencia || (Salud::esLocal() && $this->pendienteDeEnvio($entidad, $id));

        if (! $cambioAqui) {
            if ($nueva < $actual) {
                return ['resultado' => self::ANTIGUO];
            }
            $this->actualizar($entidad, $id, $datos, $existente);

            return ['resultado' => self::APLICADO];
        }

        // Los dos lados cambiaron el registro desde la última sincronización.
        $campos = $this->camposDistintos($datos, $existente);
        if ($campos === []) {
            $this->actualizar($entidad, $id, $datos, $existente);

            return ['resultado' => self::APLICADO];
        }

        $receptor = Salud::identidad();
        $dueno = (string) $existente['origen'];
        $ganador = match (true) {
            $dueno === $receptor => $receptor,
            $dueno === $emisor => $emisor,
            default => $nueva > $actual ? $emisor : $receptor, // de un tercero: el cambio más reciente
        };

        $this->anotarConflicto($entidad, $id, 'concurrente', $campos, $ganador, $emisor);

        if ($ganador === $emisor) {
            $this->actualizar($entidad, $id, $datos, $existente);

            return ['resultado' => self::APLICADO];
        }

        // Se queda la versión de este lado: se devuelve para que el emisor la adopte.
        return ['resultado' => self::CONFLICTO, 'datos' => $this->filtrar($entidad, $existente)];
    }

    /**
     * Adopta sin condiciones la versión ganadora que devolvió el otro lado.
     *
     * @param  array<string, mixed>  $datos
     */
    public function forzar(EntidadSync $entidad, string $id, array $datos): void
    {
        DB::transaction(function () use ($entidad, $id, $datos) {
            $datos = $this->filtrar($entidad, $datos);
            $existente = DB::table($entidad->tabla)->where('id', $id)->lockForUpdate()->first();
            $existente
                ? $this->actualizar($entidad, $id, $datos, (array) $existente)
                : DB::table($entidad->tabla)->insert($datos + ['id' => $id, 'sincronizado_en' => $datos['updated_at'] ?? null]);
            if (! $existente) {
                $this->despues($entidad, $datos + ['id' => $id], null);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, mixed>  $existente
     */
    private function actualizar(EntidadSync $entidad, string $id, array $datos, array $existente): void
    {
        unset($datos['id']);
        DB::table($entidad->tabla)->where('id', $id)->update($datos + ['sincronizado_en' => $datos['updated_at'] ?? null]);
        $this->despues($entidad, $datos + ['id' => $id], $existente);
    }

    private function eliminar(EntidadSync $entidad, string $id): array
    {
        $existente = DB::table($entidad->tabla)->where('id', $id)->lockForUpdate()->first();
        DB::table($entidad->tabla)->where('id', $id)->delete();

        return ['resultado' => $existente ? self::APLICADO : self::IGUAL];
    }

    /**
     * @param  array<string, mixed>  $nueva
     * @param  array<string, mixed>|null  $anterior
     */
    private function despues(EntidadSync $entidad, array $nueva, ?array $anterior): void
    {
        if ($entidad->alAplicar) {
            ($entidad->alAplicar)($nueva, $anterior);
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, mixed>  $existente
     * @return list<string>
     */
    private function camposDistintos(array $datos, array $existente): array
    {
        $distintos = [];
        foreach ($datos as $campo => $valor) {
            if (in_array($campo, self::TECNICAS, true) || ! array_key_exists($campo, $existente)) {
                continue;
            }
            if ((string) $valor !== (string) $existente[$campo]) {
                $distintos[] = $campo;
            }
        }

        return $distintos;
    }

    /**
     * @param  list<string>  $campos
     */
    private function anotarConflicto(EntidadSync $entidad, string $id, string $motivo, array $campos, ?string $ganador, string $emisor): void
    {
        DB::table('sync_conflictos')->insert([
            'entidad' => $entidad->nombre(),
            'entidad_id' => $id,
            'motivo' => $motivo,
            'campos' => json_encode($campos),
            'ganador' => $ganador,
            'emisor' => $emisor,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pendienteDeEnvio(EntidadSync $entidad, string $id): bool
    {
        return DB::table('sync_outbox')->where('entidad', $entidad->nombre())->where('entidad_id', $id)->exists();
    }

    /**
     * @return list<string>
     */
    private function columnas(EntidadSync $entidad): array
    {
        return $this->columnas[$entidad->tabla] ??= Schema::getColumnListing($entidad->tabla);
    }
}
