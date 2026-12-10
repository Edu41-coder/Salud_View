<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 14: cola de avisos al paciente (SMS, WhatsApp) y su consentimiento.
 *
 * El celular y el texto se guardan cifrados mientras el aviso espera y se borran al
 * enviarlo (o al darlo por perdido): queda solo el registro de qué tipo de aviso salió,
 * cuándo y por qué canal. No se sincroniza: cada instalación envía los suyos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->nullable()->constrained('centros')->nullOnDelete();
            $table->string('tipo', 40);                  // p. ej. citas.recordatorio
            $table->string('clave', 150)->unique();      // evita repetir el mismo aviso
            $table->text('celular')->nullable();         // cifrado; null después de enviar
            $table->text('texto')->nullable();           // cifrado; null después de enviar
            $table->string('estado', 12);                // pendiente, enviada, fallida, vencida, cancelada
            $table->string('canal', 20)->nullable();     // por dónde salió
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->dateTime('enviar_desde');            // respeta el horario y los reintentos
            $table->dateTime('vence_en')->nullable();    // después ya no sirve (p. ej. la hora de la cita)
            $table->dateTime('enviada_en')->nullable();
            $table->string('error', 60)->nullable();     // solo el tipo de error, nunca el mensaje
            $table->timestamps();

            $table->index(['estado', 'enviar_desde']);
            $table->index(['centro_id', 'created_at']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            $table->boolean('acepta_avisos')->default(false)->after('celular');
        });
    }

    public function down(): void
    {
        Schema::table('pacientes', fn (Blueprint $table) => $table->dropColumn('acepta_avisos'));
        Schema::dropIfExists('notificaciones');
    }
};
