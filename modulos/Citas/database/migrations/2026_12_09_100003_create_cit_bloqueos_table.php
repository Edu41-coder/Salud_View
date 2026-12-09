<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ausencias de un profesional (vacaciones, capacitación, licencia).
        Schema::create('cit_bloqueos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->dateTime('desde');
            $table->dateTime('hasta');
            $table->string('motivo', 150);
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['personal_id', 'desde', 'hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_bloqueos');
    }
};
