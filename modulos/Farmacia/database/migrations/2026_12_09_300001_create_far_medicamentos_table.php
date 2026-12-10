<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Catálogo de medicamentos de la farmacia (Etapa 9). Básico de fábrica; la LINAME completa
| se importa con "php artisan salud:liname". Uno por instalación (cada centro tiene su
| servidor), por eso el stock mínimo vive aquí.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('far_medicamentos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo_liname', 20)->nullable()->unique();
            $table->string('nombre_generico', 120);
            $table->string('concentracion', 60)->default('');
            $table->string('forma_farmaceutica', 60)->default('');
            $table->string('unidad', 30); // unidad de entrega: comprimido, frasco, ampolla…
            $table->unsignedInteger('stock_minimo')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['nombre_generico', 'concentracion', 'forma_farmaceutica'], 'far_medicamentos_nombre_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('far_medicamentos');
    }
};
