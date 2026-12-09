<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Centro al que pertenece el usuario (nulo para admin_central).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('centro_id')->nullable()->after('email')->constrained('centros');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('centro_id');
        });
    }
};
