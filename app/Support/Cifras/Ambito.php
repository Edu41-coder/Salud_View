<?php

namespace App\Support\Cifras;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Qué centros abarca el consolidado: el responsable municipal, siempre los de su
 * municipio; el administrador central, los del departamento y municipio que elija
 * (o todos).
 */
final class Ambito
{
    private function __construct(
        public readonly ?string $departamento,
        public readonly ?string $municipio,
        public readonly bool $fijo,
    ) {}

    public static function para(User $usuario, Request $request): self
    {
        if ($usuario->tieneRol(Rol::Municipio)) {
            return new self($usuario->ambito_departamento, $usuario->ambito_municipio, true);
        }

        $departamento = Departamento::tryFrom((string) $request->query('departamento'))?->value;
        $municipio = $departamento && filled($request->query('municipio')) ? (string) $request->query('municipio') : null;

        return new self($departamento, $municipio, false);
    }

    /** @return Collection<int, Centro> */
    public function centros(): Collection
    {
        return Centro::query()
            ->where('activo', true)
            ->when($this->departamento, fn ($q) => $q->where('departamento', $this->departamento))
            ->when($this->municipio, fn ($q) => $q->where('municipio', $this->municipio))
            ->orderBy('nombre')
            ->get();
    }

    /** Municipios con centros del departamento elegido, para el filtro. */
    public function municipios(): array
    {
        return $this->departamento
            ? Centro::where('departamento', $this->departamento)->where('activo', true)->distinct()->orderBy('municipio')->pluck('municipio', 'municipio')->all()
            : [];
    }

    public function etiqueta(): string
    {
        $departamento = $this->departamento ? Departamento::from($this->departamento)->etiqueta() : null;

        return match (true) {
            $this->municipio !== null => "Municipio de {$this->municipio} ({$departamento})",
            $departamento !== null => "Departamento de {$departamento}",
            default => 'Todos los centros',
        };
    }

    /** @return array<string, string> Parámetros para los enlaces. */
    public function parametros(): array
    {
        return $this->fijo ? [] : array_filter(['departamento' => $this->departamento, 'municipio' => $this->municipio]);
    }
}
