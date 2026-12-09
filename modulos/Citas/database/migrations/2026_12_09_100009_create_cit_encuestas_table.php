<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Encuesta de satisfacción anónima (Etapa 7): un toque en la pantalla de la sala de espera.
| No guarda quién respondió, ni su turno, ni el equipo.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cit_encuestas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->date('fecha');
            $table->unsignedTinyInteger('puntaje'); // 1 = mal … 4 = muy bien
            $table->sincronizable();
            $table->timestamps();

            $table->index(['centro_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_encuestas');
    }
};
