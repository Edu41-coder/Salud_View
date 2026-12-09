<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultorios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->string('nombre', 60);
            $table->boolean('activo')->default(true);
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['centro_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultorios');
    }
};
