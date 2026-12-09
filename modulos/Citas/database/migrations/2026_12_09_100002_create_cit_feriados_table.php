<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Feriados nacionales (departamento nulo) y departamentales. Los mantiene el central.
        Schema::create('cit_feriados', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->date('fecha');
            $table->string('descripcion', 100);
            $table->char('departamento', 2)->nullable();
            $table->sincronizable();
            $table->timestamps();

            $table->index(['fecha', 'departamento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_feriados');
    }
};
