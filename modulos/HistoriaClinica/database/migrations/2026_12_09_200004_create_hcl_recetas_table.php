<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Receta de una consulta. Se emite al cerrar la consulta (evento RecetaEmitida, para la
| futura Farmacia). codigo_liname queda vacío hasta que exista el catálogo de Farmacia.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_recetas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('consulta_id')->unique()->constrained('hcl_consultas')->cascadeOnDelete();
            $table->dateTime('emitida_en')->nullable();
            $table->timestamps();
        });

        Schema::create('hcl_receta_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receta_id')->constrained('hcl_recetas')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden');
            $table->string('medicamento', 150);
            $table->string('codigo_liname', 20)->nullable();
            $table->unsignedSmallInteger('cantidad')->nullable();
            $table->text('indicaciones')->nullable(); // cifrado
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_receta_items');
        Schema::dropIfExists('hcl_recetas');
    }
};
