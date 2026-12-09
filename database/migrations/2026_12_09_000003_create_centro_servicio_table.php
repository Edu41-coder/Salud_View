<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Qué servicios ofrece cada centro y con qué letra se numeran sus turnos.
        Schema::create('centro_servicio', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('servicio_id')->constrained('servicios');
            $table->string('prefijo_turno', 2);
            $table->boolean('activo')->default(true);
            $table->sincronizable();
            $table->timestamps();

            $table->unique(['centro_id', 'servicio_id']);
            $table->unique(['centro_id', 'prefijo_turno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('centro_servicio');
    }
};
