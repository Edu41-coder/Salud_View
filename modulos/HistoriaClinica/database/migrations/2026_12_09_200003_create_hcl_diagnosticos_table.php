<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_diagnosticos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('consulta_id')->constrained('hcl_consultas')->cascadeOnDelete();
            $table->string('cie10_codigo', 7);
            $table->string('tipo', 12); // presuntivo, definitivo
            $table->boolean('principal')->default(false);
            $table->unsignedTinyInteger('orden');
            $table->timestamps();

            $table->foreign('cie10_codigo')->references('codigo')->on('hcl_cie10');
            $table->index('cie10_codigo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_diagnosticos');
    }
};
