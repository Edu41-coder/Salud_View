<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Lotes en existencia y su kárdex. far_lotes.cantidad es el saldo actual; cada cambio queda
| en far_movimientos (solo inserción), con quién lo hizo y el saldo resultante.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('far_lotes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('medicamento_id')->constrained('far_medicamentos');
            $table->string('numero', 40);
            $table->date('vencimiento');
            $table->unsignedInteger('cantidad');
            $table->timestamps();

            $table->unique(['centro_id', 'medicamento_id', 'numero', 'vencimiento'], 'far_lotes_unico');
            $table->index(['centro_id', 'vencimiento']);
        });

        Schema::create('far_movimientos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('medicamento_id')->constrained('far_medicamentos');
            $table->foreignUuid('lote_id')->constrained('far_lotes');
            $table->string('tipo', 15);
            $table->integer('cantidad');          // con signo
            $table->unsignedInteger('saldo_lote'); // después del movimiento
            $table->string('motivo', 200)->nullable(); // nota de remisión, motivo del ajuste o de la baja
            $table->uuid('dispensacion_id')->nullable()->index();
            $table->uuid('receta_item_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamp('created_at')->nullable();

            $table->index(['medicamento_id', 'created_at']);
            $table->index(['centro_id', 'tipo', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('far_movimientos');
        Schema::dropIfExists('far_lotes');
    }
};
