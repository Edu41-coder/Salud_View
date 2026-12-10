<?php

use App\Enums\Rol;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/*
| Rol del responsable municipal de salud (Etapa 11). En una base nueva lo crea
| RolesSeeder; en una instalación en uso, esta migración agrega los roles que falten.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Role::query()->exists()) {
            return; // base nueva: los crea RolesSeeder
        }

        foreach (Rol::cases() as $rol) {
            Role::findOrCreate($rol->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Los roles no se quitan: puede haber cuentas que los usen.
    }
};
