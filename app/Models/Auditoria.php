<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Bitácora de auditoría: solo inserción.
 */
class Auditoria extends Model
{
    use HasUuids;

    protected $table = 'auditoria';

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }

    /**
     * Registra una acción de una persona autenticada. Las acciones sin usuario (comandos,
     * seeders) o de un centro autenticado por token (sincronización) no se registran.
     *
     * @param  list<string>|null  $campos  Nombres de los campos afectados (nunca valores).
     */
    public static function registrar(string $accion, Model $modelo, ?array $campos = null): void
    {
        $usuario = Auth::user();

        if (! $usuario instanceof User) {
            return;
        }

        static::create([
            'user_id' => $usuario->getKey(),
            'centro_id' => $usuario->centro_id,
            'accion' => $accion,
            'entidad' => $modelo->getTable(),
            'entidad_id' => (string) $modelo->getKey(),
            'detalle' => $campos ? ['campos' => $campos] : null,
            'ip' => request()->ip(),
        ]);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \LogicException('La auditoría no se puede modificar.');
    }

    public function delete(): ?bool
    {
        throw new \LogicException('La auditoría no se puede eliminar.');
    }
}
