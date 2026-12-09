<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un cupo asignado a un paciente.
        Schema::create('cit_citas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Sin índice único: una cita cancelada libera su cupo y otra puede ocuparlo.
            // Que un cupo tenga una sola cita vigente lo asegura su estado (bloqueado con lockForUpdate).
            $table->foreignUuid('cupo_id')->index()->constrained('cit_cupos');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->string('canal_origen', 12);  // web, whatsapp, sms, telefono, promotor, ventanilla
            $table->string('estado', 12);        // reservada, confirmada, presente, atendida, ausente, cancelada
            $table->string('prioridad', 20)->nullable();
            $table->string('codigo_corto', 9)->nullable()->unique(); // Etapa 4
            $table->foreignId('creada_por')->nullable()->constrained('users');
            $table->timestamp('cancelada_en')->nullable();
            $table->sincronizable();
            $table->timestamps();

            $table->index(['paciente_id', 'estado']);
            $table->index(['centro_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_citas');
    }
};
