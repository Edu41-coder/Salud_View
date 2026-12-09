<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Claves QR de cada centro, cifradas con APP_KEY. Solo se usa en el servidor central:
        // el servidor local tiene su propia clave en .env (SALUD_QR_KEY).
        Schema::create('cit_claves_qr', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->unique()->constrained('centros');
            $table->text('clave');
            $table->text('clave_anterior')->nullable();
            $table->timestamp('rotada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cit_claves_qr');
    }
};
