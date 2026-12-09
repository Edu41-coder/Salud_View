<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // QR ya canjeados por un turno: impide usar el mismo QR dos veces.
        // Solo local: el estado de la cita ya viaja en cit_citas.
        Schema::create('cit_qr_usados', function (Blueprint $table) {
            $table->foreignUuid('cita_id')->primary()->constrained('cit_citas');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignId('validado_por')->nullable()->constrained('users');
            $table->string('metodo', 10);          // qr, codigo (código corto escrito a mano)
            $table->boolean('ci_escrito');          // la cita no estaba sincronizada: se verificó con el CI del carnet
            $table->timestamp('usado_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_qr_usados');
    }
};
