<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Recetas por entregar: las que llegan de la historia clínica (evento RecetaEmitida) y las
| recetas en papel que trae el paciente. Las indicaciones van cifradas.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('far_recetas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->string('origen', 10); // historia, papel
            // Receta de la historia clínica, sin llave foránea: el módulo puede estar desactivado.
            $table->uuid('receta_origen_id')->nullable()->unique();
            $table->foreignUuid('prescriptor_id')->nullable()->constrained('personal');
            $table->string('prescriptor_nombre', 150)->nullable(); // receta en papel
            $table->dateTime('emitida_en');
            $table->string('estado', 12)->default('pendiente');
            $table->dateTime('cerrada_en')->nullable();
            $table->timestamps();

            $table->index(['centro_id', 'estado', 'emitida_en']);
        });

        Schema::create('far_receta_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receta_id')->constrained('far_recetas')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden');
            $table->string('medicamento_texto', 150); // como lo escribió quien recetó
            $table->foreignUuid('medicamento_id')->nullable()->constrained('far_medicamentos');
            $table->unsignedSmallInteger('cantidad_prescrita')->nullable();
            $table->unsignedSmallInteger('cantidad_entregada')->default(0);
            $table->text('indicaciones')->nullable(); // cifrado
            $table->timestamps();
        });

        Schema::create('far_dispensaciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receta_id')->constrained('far_recetas');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('far_dispensaciones');
        Schema::dropIfExists('far_receta_items');
        Schema::dropIfExists('far_recetas');
    }
};
