<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Consulta (Etapa 8): una atención registrada por un profesional. Los textos clínicos van
| cifrados con la clave de la aplicación. No se sincroniza: la historia queda en el centro.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_consultas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->foreignUuid('servicio_id')->nullable()->constrained('servicios');
            // Cita de origen (módulo Citas), sin llave foránea: el módulo puede estar desactivado.
            $table->uuid('cita_id')->nullable()->unique();
            $table->dateTime('atendida_en');
            $table->boolean('primera_vez'); // primera consulta del año en el centro (SNIS: nueva / repetida)
            $table->string('estado', 15)->default('borrador');
            $table->dateTime('cerrada_en')->nullable();

            // Cifrados.
            $table->text('motivo')->nullable();
            $table->text('enfermedad_actual')->nullable();
            $table->text('examen_fisico')->nullable();
            $table->text('plan')->nullable();

            // Signos vitales.
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('frecuencia_respiratoria')->nullable();
            $table->decimal('temperatura', 4, 1)->nullable();
            $table->unsignedTinyInteger('saturacion')->nullable();
            $table->decimal('peso', 5, 2)->nullable();  // kg
            $table->decimal('talla', 4, 1)->nullable(); // cm

            $table->timestamps();
            $table->softDeletes();

            $table->index(['paciente_id', 'atendida_en']);
            $table->index(['personal_id', 'estado']);
            $table->index(['centro_id', 'atendida_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_consultas');
    }
};
