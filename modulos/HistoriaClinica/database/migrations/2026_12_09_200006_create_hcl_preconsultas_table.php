<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Preconsulta de enfermería (Etapa 12): signos vitales, peso y talla antes de entrar al
| consultorio. Cuando el médico abre la consulta de ese paciente, los signos se copian
| a la consulta y la preconsulta queda vinculada.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_preconsultas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->dateTime('tomada_en');
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('frecuencia_respiratoria')->nullable();
            $table->decimal('temperatura', 4, 1)->nullable();
            $table->unsignedTinyInteger('saturacion')->nullable();
            $table->decimal('peso', 5, 2)->nullable();
            $table->decimal('talla', 4, 1)->nullable();
            $table->text('nota')->nullable(); // cifrado: lo que refiere el paciente
            $table->foreignUuid('consulta_id')->nullable()->unique()->constrained('hcl_consultas');
            $table->timestamps();

            $table->index(['centro_id', 'tomada_en']);
            $table->index(['paciente_id', 'tomada_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_preconsultas');
    }
};
