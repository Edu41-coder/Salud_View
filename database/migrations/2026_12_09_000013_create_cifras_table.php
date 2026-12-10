<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Cifras de los reportes de cada centro (Etapa 11): una fila por centro, reporte y periodo,
| con los conteos en JSON. Las calcula el centro y suben al central, que las suma por
| municipio. Solo números: nunca pacientes, nombres ni textos clínicos.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cifras', function (Blueprint $table) {
            $table->uuid('id')->primary(); // UUID v5 de centro, reporte y periodo
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->string('reporte', 60);  // historia.produccion, farmacia.movimiento…
            $table->string('periodo', 10);  // 2026-11 (mes) o 2026-S48 (semana epidemiológica)
            $table->json('datos');
            $table->dateTime('generado_en');
            $table->sincronizable();
            $table->timestamps();

            $table->unique(['centro_id', 'reporte', 'periodo']);
            $table->index(['reporte', 'periodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cifras');
    }
};
