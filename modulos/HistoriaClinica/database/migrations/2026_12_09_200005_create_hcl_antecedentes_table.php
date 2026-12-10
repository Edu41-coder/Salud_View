<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Antecedentes del paciente (uno por paciente en este centro) y aclaraciones a consultas
| cerradas. Textos cifrados.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_antecedentes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('paciente_id')->unique()->constrained('pacientes');
            $table->text('alergias')->nullable();
            $table->text('personales')->nullable();
            $table->text('familiares')->nullable();
            $table->timestamps();
        });

        Schema::create('hcl_aclaraciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('consulta_id')->constrained('hcl_consultas');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->text('texto');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_aclaraciones');
        Schema::dropIfExists('hcl_antecedentes');
    }
};
