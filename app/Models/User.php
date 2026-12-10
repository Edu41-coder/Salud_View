<?php

namespace App\Models;

use App\Enums\Rol;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'usuario', 'email', 'centro_id', 'ambito_departamento', 'ambito_municipio', 'password', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function personal(): HasOne
    {
        return $this->hasOne(Personal::class);
    }

    public function esAdminCentral(): bool
    {
        return $this->hasRole(Rol::AdminCentral->value);
    }

    /**
     * ¿Tiene alguno de estos roles?
     */
    public function tieneRol(Rol ...$roles): bool
    {
        return $this->hasAnyRole(array_map(fn (Rol $rol) => $rol->value, $roles));
    }
}
