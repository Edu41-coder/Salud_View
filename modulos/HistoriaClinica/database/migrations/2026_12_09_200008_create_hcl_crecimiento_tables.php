<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Control de crecimiento del niño menor de 5 años (Etapa 12) y las tablas de referencia
| de la OMS (patrones de crecimiento infantil, método LMS) para los puntajes Z. Las
| tablas no vienen con el sistema: se importan de los archivos oficiales (salud:oms).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_controles_crecimiento', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->unsignedSmallInteger('edad_dias');
            $table->decimal('peso', 5, 2);            // kg
            $table->decimal('talla', 4, 1);           // cm
            $table->string('medicion', 10);           // acostado, de_pie
            $table->decimal('perimetro_cefalico', 4, 1)->nullable();
            $table->decimal('z_peso_edad', 4, 2)->nullable();
            $table->decimal('z_talla_edad', 4, 2)->nullable();
            $table->decimal('z_peso_talla', 4, 2)->nullable();
            $table->text('observaciones')->nullable(); // cifrado
            $table->timestamps();

            $table->index(['paciente_id', 'fecha']);
            $table->index(['centro_id', 'fecha']);
        });

        Schema::create('hcl_oms_referencia', function (Blueprint $table) {
            $table->string('indicador', 15); // peso_edad, talla_edad, peso_longitud, peso_estatura
            $table->char('sexo', 1);
            $table->decimal('x', 6, 1);      // edad en días o longitud/estatura en cm
            $table->decimal('l', 12, 8);
            $table->decimal('m', 12, 6);
            $table->decimal('s', 12, 8);

            $table->primary(['indicador', 'sexo', 'x']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_oms_referencia');
        Schema::dropIfExists('hcl_controles_crecimiento');
    }
};
