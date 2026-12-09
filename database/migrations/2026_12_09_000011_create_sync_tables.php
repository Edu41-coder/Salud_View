<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cambios locales pendientes de enviar al central. Solo la referencia al registro:
        // los datos se leen de la tabla al enviarlos (aquí no se guarda nada personal).
        Schema::create('sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('entidad', 40);
            $table->uuid('entidad_id');
            $table->string('operacion', 10);              // guardar, eliminar
            $table->unsignedInteger('version')->default(1); // sube en cada cambio del registro
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestamp('proximo_intento')->nullable()->index();
            $table->string('ultimo_error', 120)->nullable(); // código del error, nunca datos
            $table->timestamps();
            $table->unique(['entidad', 'entidad_id']);
        });

        // Historial de sincronizaciones (en el local y en el central).
        Schema::create('sync_log', function (Blueprint $table) {
            $table->id();
            $table->string('centro', 20)->nullable()->index(); // en el central: qué centro se conectó
            $table->string('tipo', 10);                         // subida, bajada
            $table->boolean('exito')->default(false);
            $table->unsignedInteger('enviados')->default(0);
            $table->unsignedInteger('recibidos')->default(0);
            $table->unsignedInteger('errores')->default(0);
            $table->unsignedInteger('conflictos')->default(0);
            $table->string('cursor', 30)->nullable();          // bajada: hasta dónde se recibió
            $table->string('mensaje', 200)->nullable();        // sin datos personales
            $table->timestamp('inicio');
            $table->timestamp('fin')->nullable();
            $table->index(['tipo', 'exito']);
        });

        // Registros que cambiaron en los dos lados a la vez. Solo nombres de campos, nunca valores.
        Schema::create('sync_conflictos', function (Blueprint $table) {
            $table->id();
            $table->string('entidad', 40);
            $table->uuid('entidad_id');
            $table->string('motivo', 20);           // concurrente, duplicado
            $table->json('campos')->nullable();     // nombres de los campos que no coincidían
            $table->string('ganador', 20)->nullable(); // identidad cuyo cambio quedó
            $table->string('emisor', 20);
            $table->timestamp('revisado_en')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['revisado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_conflictos');
        Schema::dropIfExists('sync_log');
        Schema::dropIfExists('sync_outbox');
    }
};
