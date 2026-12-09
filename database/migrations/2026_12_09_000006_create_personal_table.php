<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profesionales del centro (médicos, enfermeras, odontólogos...).
        Schema::create('personal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users');
            $table->string('ci', 20);
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('profesion', 40);
            $table->string('matricula_profesional', 30)->nullable();
            $table->boolean('activo')->default(true);
            $table->sincronizable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['centro_id', 'ci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal');
    }
};
