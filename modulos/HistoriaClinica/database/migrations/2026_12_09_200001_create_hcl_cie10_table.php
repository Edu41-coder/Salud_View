<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Catálogo CIE-10 (Etapa 8). Se instala uno básico con los diagnósticos más frecuentes del
| primer nivel; el catálogo oficial completo se importa con "php artisan salud:cie10".
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hcl_cie10', function (Blueprint $table) {
            $table->string('codigo', 7)->primary(); // J06.9
            $table->string('descripcion', 255);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_cie10');
    }
};
