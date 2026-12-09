<?php

namespace App\Sync;

use App\Models\Centro;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

/**
 * Cómo se sincroniza una tabla. El núcleo y cada módulo registran las suyas en RegistroSync:
 *
 *   EntidadSync::para(Paciente::class)->sube()->orden(40)
 *   EntidadSync::para(Cita::class)->sube()->baja(fn ($q, $centro, $completo) => ...)
 *
 * - sube: los cambios del centro se envían al central (sync_outbox).
 * - baja: el centro descarga del central los registros que devuelve la consulta.
 */
final class EntidadSync
{
    public int $orden = 50;

    public bool $sube = false;

    /** @var (Closure(Builder, Centro, bool): void)|null */
    public ?Closure $baja = null;

    /** @var list<string> Columnas que no viajan (p. ej. ids de usuarios, que son locales). */
    public array $excluir = [];

    /** @var array<string, string> columna => entidad: al bajar, se incluye también el registro relacionado. */
    public array $incluir = [];

    /** Registros compartidos entre centros (pacientes): no se exige que sean del centro que los envía. */
    public bool $compartida = false;

    /** @var (Closure(array<string, mixed>, ?array<string, mixed>): void)|null */
    public ?Closure $alAplicar = null;

    /** @var (Closure(array<string, mixed>): array<string, mixed>)|null */
    public ?Closure $adjuntar = null;

    /** @var (Closure(array<string, mixed>, array<string, mixed>): void)|null */
    public ?Closure $antes = null;

    /**
     * @param  class-string<Model>  $modelo
     */
    private function __construct(public readonly string $modelo, public readonly string $tabla) {}

    /**
     * @param  class-string<Model>  $modelo
     */
    public static function para(string $modelo): self
    {
        return new self($modelo, (new $modelo)->getTable());
    }

    public function nombre(): string
    {
        return $this->tabla;
    }

    public function sube(): self
    {
        $this->sube = true;

        return $this;
    }

    /**
     * @param  Closure(Builder, Centro, bool): void  $alcance  Filtra lo que baja a un centro ($completo: sincronización nocturna).
     */
    public function baja(Closure $alcance): self
    {
        $this->baja = $alcance;

        return $this;
    }

    public function orden(int $orden): self
    {
        $this->orden = $orden;

        return $this;
    }

    /**
     * @param  list<string>  $columnas
     */
    public function excluir(array $columnas): self
    {
        $this->excluir = $columnas;

        return $this;
    }

    /**
     * @param  array<string, string>  $relaciones
     */
    public function incluir(array $relaciones): self
    {
        $this->incluir = $relaciones;

        return $this;
    }

    public function compartida(): self
    {
        $this->compartida = true;

        return $this;
    }

    /**
     * Acción después de aplicar un registro recibido (p. ej. marcar el cupo de una cita).
     *
     * @param  Closure(array<string, mixed>, ?array<string, mixed>): void  $accion  (fila nueva, fila anterior)
     */
    public function alAplicar(Closure $accion): self
    {
        $this->alAplicar = $accion;

        return $this;
    }

    /**
     * Datos extra que acompañan al registro (p. ej. el cupo de una cita, para que exista
     * del otro lado) y lo que el receptor hace con ellos antes de guardarlo.
     *
     * @param  Closure(array<string, mixed>): array<string, mixed>  $adjuntar  En el emisor: fila => adjuntos.
     * @param  Closure(array<string, mixed>, array<string, mixed>): void  $antes  En el receptor: (fila, adjuntos).
     */
    public function adjuntos(Closure $adjuntar, Closure $antes): self
    {
        $this->adjuntar = $adjuntar;
        $this->antes = $antes;

        return $this;
    }
}
