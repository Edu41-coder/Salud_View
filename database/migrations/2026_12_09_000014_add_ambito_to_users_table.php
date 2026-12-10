<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Ámbito de una cuenta del central que no es de un centro (Etapa 11): el responsable
| municipal de salud ve las cifras de los centros de su municipio.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('ambito_departamento', 2)->nullable()->after('centro_id');
            $table->string('ambito_municipio', 80)->nullable()->after('ambito_departamento');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ambito_departamento', 'ambito_municipio']);
        });
    }
};
