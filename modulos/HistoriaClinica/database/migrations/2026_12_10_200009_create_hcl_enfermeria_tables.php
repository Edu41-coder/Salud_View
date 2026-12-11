<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Atención de enfermería (Etapa 18): lo que enfermería hace sin médico (curación,
| inyectable, nebulización…). Es un registro aparte de la consulta médica: su autor la
| corrige el mismo día y después solo admite aclaraciones. Los medicamentos aplicados
| pueden salir como receta interna hacia Farmacia (evento RecetaEmitida).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_atenciones_enfermeria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->dateTime('atendida_en');
            $table->boolean('primera_vez'); // primera atención de enfermería del año en el centro
            $table->text('motivo')->nullable(); // cifrado
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('frecuencia_respiratoria')->nullable();
            $table->decimal('temperatura', 4, 1)->nullable();
            $table->unsignedTinyInteger('saturacion')->nullable();
            $table->decimal('peso', 5, 2)->nullable();
            $table->decimal('talla', 4, 1)->nullable();
            $table->text('observaciones')->nullable(); // cifrado
            $table->dateTime('receta_emitida_en')->nullable(); // los medicamentos se pidieron a Farmacia
            $table->timestamps();

            $table->index(['centro_id', 'atendida_en']);
            $table->index(['paciente_id', 'atendida_en']);
        });

        Schema::create('hcl_enfermeria_procedimientos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('atencion_id')->constrained('hcl_atenciones_enfermeria')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->timestamps();

            $table->unique(['atencion_id', 'tipo']);
        });

        Schema::create('hcl_enfermeria_medicamentos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('atencion_id')->constrained('hcl_atenciones_enfermeria')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden');
            $table->string('medicamento', 150);
            $table->unsignedSmallInteger('cantidad')->nullable();
            $table->text('indicaciones')->nullable(); // cifrado: dosis y vía
            $table->timestamps();
        });

        Schema::create('hcl_enfermeria_aclaraciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('atencion_id')->constrained('hcl_atenciones_enfermeria')->cascadeOnDelete();
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->text('texto'); // cifrado
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_enfermeria_aclaraciones');
        Schema::dropIfExists('hcl_enfermeria_medicamentos');
        Schema::dropIfExists('hcl_enfermeria_procedimientos');
        Schema::dropIfExists('hcl_atenciones_enfermeria');
    }
};
