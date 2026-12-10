<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Odontología (Etapa 13): atención odontológica con odontograma (hallazgos por pieza
 * dental y por cara, numeración FDI), procedimientos e índices CPO-D y ceo-d. No se
 * sincroniza: queda en el centro, como la historia clínica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odo_atenciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->dateTime('fecha');
            $table->boolean('primera_vez')->default(false); // primera del año en el centro (SNIS)
            $table->text('motivo')->nullable();             // cifrado
            $table->text('observaciones')->nullable();      // cifrado
            // Índices calculados al guardar: dientes permanentes (CPO-D) y temporales (ceo-d).
            $table->unsignedTinyInteger('cariados')->default(0);
            $table->unsignedTinyInteger('perdidos')->default(0);
            $table->unsignedTinyInteger('obturados')->default(0);
            $table->unsignedTinyInteger('cariados_temporales')->default(0);
            $table->unsignedTinyInteger('extraccion_temporales')->default(0);
            $table->unsignedTinyInteger('obturados_temporales')->default(0);
            $table->timestamps();

            $table->index(['paciente_id', 'fecha']);
            $table->index(['centro_id', 'fecha']);
        });

        Schema::create('odo_hallazgos', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('atencion_id')->constrained('odo_atenciones')->cascadeOnDelete();
            $table->unsignedTinyInteger('pieza');  // FDI: 11–48 permanentes, 51–85 temporales
            $table->char('cara', 1)->nullable();   // O, M, D, V, L; null = toda la pieza
            $table->string('hallazgo', 20);

            $table->unique(['atencion_id', 'pieza', 'cara']);
        });

        Schema::create('odo_procedimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('atencion_id')->constrained('odo_atenciones')->cascadeOnDelete();
            $table->unsignedTinyInteger('pieza')->nullable();
            $table->string('tipo', 20);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odo_procedimientos');
        Schema::dropIfExists('odo_hallazgos');
        Schema::dropIfExists('odo_atenciones');
    }
};
