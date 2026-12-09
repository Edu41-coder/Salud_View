<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitácora de quién vio o cambió qué. Solo inserción: nunca se edita ni se borra.
        Schema::create('auditoria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->uuid('centro_id')->nullable()->index();
            $table->string('accion', 30);
            $table->string('entidad', 60);
            // Texto y no uuid: algunas entidades (users) tienen id numérico.
            $table->string('entidad_id', 36)->nullable();
            // Solo nombres de campos cambiados, nunca sus valores.
            $table->json('detalle')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
