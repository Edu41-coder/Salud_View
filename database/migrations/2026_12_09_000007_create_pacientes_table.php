<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un paciente se registra una sola vez y lo comparten todos los módulos.
        Schema::create('pacientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ci', 20)->nullable();
            // Cadena vacía (no NULL) cuando no hay complemento: así el índice único funciona.
            $table->string('ci_complemento', 5)->default('');
            $table->char('ci_expedido', 2)->nullable();
            $table->boolean('sin_documento')->default(false);
            $table->string('codigo_temporal', 20)->nullable()->unique();
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 60)->nullable();
            $table->string('apellido_materno', 60)->nullable();
            $table->date('fecha_nacimiento');
            $table->char('sexo', 1);
            $table->string('celular', 20)->nullable();
            $table->char('idioma', 2)->default('es');
            $table->string('direccion', 200)->nullable();
            $table->foreignUuid('centro_registro_id')->constrained('centros');
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['ci', 'ci_complemento']);
            $table->index(['apellido_paterno', 'apellido_materno', 'nombres']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pacientes');
    }
};
