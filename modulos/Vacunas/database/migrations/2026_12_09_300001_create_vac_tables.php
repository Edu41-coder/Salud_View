<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Vacunas (Etapa 13): el esquema de vacunación (catálogo de referencia, igual en
 * todas las instalaciones) y las dosis aplicadas, que se comparten entre los centros del
 * municipio a través del central.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vac_esquema', function (Blueprint $table) {
            $table->id();
            $table->string('vacuna', 20);            // código corto: BCG, PENTA, SRP…
            $table->string('vacuna_nombre', 100);
            $table->string('protege', 200)->nullable();
            $table->unsignedTinyInteger('dosis');
            $table->string('etiqueta', 40);          // «1.ª», «Refuerzo 1», «Única»
            $table->unsignedSmallInteger('edad_dias')->nullable();        // null = a demanda, sin edad
            $table->unsignedSmallInteger('edad_maxima_dias')->nullable();
            $table->char('sexo', 1)->nullable();     // null = ambos
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['vacuna', 'dosis']);
        });

        Schema::create('vac_dosis', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');   // quien la registró
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->uuid('personal_id')->nullable(); // sin llave: el personal de otro centro no está aquí
            $table->string('vacuna', 20);            // sin llave: el esquema es un catálogo de cada instalación
            $table->unsignedTinyInteger('dosis');
            $table->date('fecha');
            $table->string('lote', 30)->nullable();
            $table->boolean('externa')->default(false); // copiada del carnet físico, aplicada en otro lugar
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['paciente_id', 'vacuna']);
            $table->index(['centro_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vac_dosis');
        Schema::dropIfExists('vac_esquema');
    }
};
