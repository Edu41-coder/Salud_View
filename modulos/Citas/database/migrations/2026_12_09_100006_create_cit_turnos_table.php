<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El número en la cola del día (A-015).
        Schema::create('cit_turnos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cita_id')->unique()->constrained('cit_citas');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('servicio_id')->constrained('servicios');
            $table->foreignUuid('consultorio_id')->constrained('consultorios');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->string('prefijo', 2);
            $table->unsignedSmallInteger('secuencia');
            $table->string('numero', 8);
            // 0 = normal, 1 = prioritario (embarazada, adulto mayor, discapacidad), 2 = emergencia.
            $table->unsignedTinyInteger('nivel_prioridad')->default(0);
            $table->string('estado', 12); // en_espera, llamado, en_atencion, atendido, ausente, cancelado
            $table->unsignedTinyInteger('veces_llamado')->default(0);
            $table->timestamp('primer_llamado_en')->nullable(); // para medir la espera
            $table->timestamp('llamado_en')->nullable();        // último llamado (lo anuncia la pantalla)
            $table->timestamp('atendido_en')->nullable();
            $table->sincronizable();
            $table->timestamps();

            $table->unique(['centro_id', 'fecha', 'prefijo', 'secuencia']);
            $table->index(['personal_id', 'fecha', 'estado']);
            $table->index(['centro_id', 'fecha', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_turnos');
    }
};
