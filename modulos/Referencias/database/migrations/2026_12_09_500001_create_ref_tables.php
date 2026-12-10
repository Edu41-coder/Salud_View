<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo Referencias (Etapa 13): hoja de referencia de un centro a otro y su
 * contrarreferencia. Es lo único clínico que viaja entre centros (por el central); los
 * textos van cifrados con la clave de la red (cast CifradoRed).
 *
 * Cada centro escribe solo sus filas: la referencia es del centro de origen y la
 * contrarreferencia, del que la registra (normalmente el de destino).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_referencias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');                       // origen
            $table->foreignUuid('paciente_id')->constrained('pacientes');
            $table->uuid('personal_id')->nullable();                                       // local del origen
            $table->string('profesional', 150);                                            // nombre y matrícula, para la hoja
            $table->foreignUuid('centro_destino_id')->nullable()->constrained('centros');  // de la red
            $table->string('destino_externo', 150)->nullable();                             // fuera de la red
            $table->string('servicio_destino', 100)->nullable();
            $table->string('prioridad', 12);                                               // emergencia, urgente, programada
            $table->dateTime('fecha');
            $table->text('motivo');                  // cifrado (red)
            $table->text('resumen')->nullable();     // cifrado (red): anamnesis y examen
            $table->string('diagnostico_codigo', 7)->nullable(); // CIE-10
            $table->text('diagnostico')->nullable(); // cifrado (red)
            $table->text('tratamiento')->nullable(); // cifrado (red): tratamiento inicial
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('frecuencia_respiratoria')->nullable();
            $table->decimal('temperatura', 4, 1)->nullable();
            $table->unsignedTinyInteger('saturacion')->nullable();
            $table->decimal('peso', 5, 2)->nullable();
            $table->boolean('consentimiento');       // el paciente aceptó que la hoja viaje
            $table->dateTime('anulada_en')->nullable();
            $table->sincronizable();
            $table->timestamps();

            $table->index(['centro_id', 'fecha']);
            $table->index(['centro_destino_id', 'fecha']);
            $table->index('paciente_id');
        });

        Schema::create('ref_contrarreferencias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('referencia_id')->unique()->constrained('ref_referencias');
            $table->foreignUuid('centro_id')->constrained('centros'); // quien la registra
            $table->uuid('personal_id')->nullable();
            $table->string('profesional', 150)->nullable();
            $table->dateTime('recibida_en');          // el paciente llegó al destino
            $table->dateTime('respondida_en')->nullable();
            $table->string('diagnostico_codigo', 7)->nullable();
            $table->text('diagnostico')->nullable();  // cifrado (red)
            $table->text('resumen')->nullable();      // cifrado (red): atención recibida
            $table->text('indicaciones')->nullable(); // cifrado (red): tratamiento y recomendaciones
            $table->sincronizable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_contrarreferencias');
        Schema::dropIfExists('ref_referencias');
    }
};
