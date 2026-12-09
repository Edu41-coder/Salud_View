<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Cada espacio de atención reservable. Los genera salud:generar-cupos.
         * El id es un UUID v5 calculado de (horario, fecha, hora): el central y cada
         * centro generan exactamente los mismos ids sin necesidad de conexión.
         */
        Schema::create('cit_cupos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('horario_id')->constrained('cit_horarios');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->foreignUuid('servicio_id')->constrained('servicios');
            $table->foreignUuid('consultorio_id')->constrained('consultorios');
            $table->date('fecha');
            $table->time('hora');
            $table->string('canal', 12);   // online, presencial, prioridad
            $table->string('estado', 12);  // libre, reservado, bloqueado
            $table->timestamp('liberado_en')->nullable();
            $table->sincronizable();
            $table->timestamps();

            $table->unique(['horario_id', 'fecha', 'hora']);
            $table->index(['centro_id', 'fecha', 'servicio_id', 'canal', 'estado']);
            $table->index(['personal_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_cupos');
    }
};
