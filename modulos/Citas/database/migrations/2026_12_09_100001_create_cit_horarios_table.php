<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Plantilla semanal de atención de un profesional. De aquí salen los cupos (Etapa 2).
        Schema::create('cit_horarios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->foreignUuid('servicio_id')->constrained('servicios');
            $table->foreignUuid('consultorio_id')->constrained('consultorios');
            $table->unsignedTinyInteger('dia_semana'); // 1 = lunes … 7 = domingo (ISO-8601)
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->unsignedSmallInteger('duracion_min');
            $table->unsignedSmallInteger('cupos_online');
            $table->unsignedSmallInteger('cupos_presencial');
            $table->unsignedSmallInteger('cupos_prioridad');
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['centro_id', 'dia_semana']);
            $table->index(['personal_id', 'dia_semana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_horarios');
    }
};
