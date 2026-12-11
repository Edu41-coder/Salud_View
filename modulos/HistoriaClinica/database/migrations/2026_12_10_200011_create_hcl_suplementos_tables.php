<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Suplementos del menor de 5 años (Etapa 15): el esquema (se importa con
| salud:suplementos; el que viene es de referencia) y las entregas a cada niño.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_suplementos_esquema', function (Blueprint $table) {
            $table->id();
            $table->string('suplemento', 20);     // VITA, CHISPITAS, HIERRO…
            $table->string('nombre', 80);
            $table->unsignedTinyInteger('dosis'); // 1, 2… de ese suplemento
            $table->string('etiqueta', 40);       // «6 meses», «2.ª dosis»
            $table->string('cantidad', 120)->nullable(); // lo que se entrega: «100 000 UI», «60 sobres»
            $table->unsignedSmallInteger('edad_dias');
            $table->unsignedSmallInteger('edad_maxima_dias')->nullable();
            $table->unsignedSmallInteger('orden');
            $table->timestamps();

            $table->unique(['suplemento', 'dosis']);
        });

        Schema::create('hcl_suplementos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->string('suplemento', 20);
            $table->unsignedTinyInteger('dosis');
            $table->unsignedSmallInteger('edad_dias');
            $table->timestamps();

            $table->unique(['paciente_id', 'suplemento', 'dosis']);
            $table->index(['centro_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_suplementos');
        Schema::dropIfExists('hcl_suplementos_esquema');
    }
};
