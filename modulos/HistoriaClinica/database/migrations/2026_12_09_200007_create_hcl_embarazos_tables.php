<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Control prenatal (Etapa 12): el embarazo (FUM, fecha probable de parto, fórmula
| obstétrica, riesgo) y sus controles. Un solo embarazo en curso por paciente.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_embarazos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->foreignUuid('personal_id')->constrained('personal'); // quien lo captó
            $table->date('fum')->nullable();           // fecha de la última menstruación
            $table->date('fpp');                       // fecha probable de parto
            $table->unsignedTinyInteger('gestas')->default(1);
            $table->unsignedTinyInteger('partos')->default(0);
            $table->unsignedTinyInteger('cesareas')->default(0);
            $table->unsignedTinyInteger('abortos')->default(0);
            $table->string('riesgo', 10)->default('bajo');
            $table->text('factores_riesgo')->nullable(); // cifrado
            $table->string('estado', 12)->default('en_curso');
            $table->date('terminado_en')->nullable();
            $table->string('desenlace', 12)->nullable();
            $table->timestamps();

            $table->index(['paciente_id', 'estado']);
            $table->index(['centro_id', 'estado']);
        });

        Schema::create('hcl_controles_prenatales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('embarazo_id')->constrained('hcl_embarazos');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->unsignedTinyInteger('numero');            // 1.º, 2.º… control de este embarazo
            $table->unsignedSmallInteger('edad_gestacional'); // en días
            $table->decimal('peso', 5, 2)->nullable();
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedTinyInteger('altura_uterina')->nullable(); // cm
            $table->unsignedTinyInteger('fcf')->nullable();            // latidos por minuto
            $table->string('presentacion', 12)->nullable();
            $table->boolean('movimientos_fetales')->nullable();
            $table->boolean('edema')->default(false);
            $table->boolean('hierro')->default(false);                 // se entregó sulfato ferroso
            $table->text('observaciones')->nullable();                 // cifrado
            $table->timestamps();

            $table->unique(['embarazo_id', 'numero']);
            $table->index(['centro_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_controles_prenatales');
        Schema::dropIfExists('hcl_embarazos');
    }
};
