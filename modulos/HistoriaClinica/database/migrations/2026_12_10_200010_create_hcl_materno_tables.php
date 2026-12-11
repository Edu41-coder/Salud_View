<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Materno-infantil (Etapa 15): datos del carnet perinatal (CLAP) que faltaban, exámenes
| de la embarazada, parto con sus recién nacidos, controles de puerperio y la fecha del
| próximo control en los controles prenatales y de crecimiento.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hcl_embarazos', function (Blueprint $table) {
            $table->decimal('peso_previo', 5, 2)->nullable()->after('abortos'); // kg antes del embarazo
            $table->decimal('talla_madre', 4, 1)->nullable()->after('peso_previo'); // cm
            $table->boolean('planeado')->nullable()->after('talla_madre');
        });

        Schema::table('hcl_controles_prenatales', function (Blueprint $table) {
            $table->date('proximo_control')->nullable()->after('hierro');
            $table->index(['centro_id', 'proximo_control']);
        });

        Schema::table('hcl_controles_crecimiento', function (Blueprint $table) {
            $table->date('proximo_control')->nullable()->after('z_peso_talla');
            $table->index(['centro_id', 'proximo_control']);
        });

        Schema::create('hcl_examenes_prenatales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('embarazo_id')->constrained('hcl_embarazos');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->string('tipo', 20);         // grupo_factor, hemoglobina, vih, sifilis, glucemia, orina, hepatitis_b
            $table->text('resultado');          // cifrado: «O Rh+», «11,2 g/dl», «no reactivo»
            $table->boolean('alterado');        // reactivo, anemia, glucemia alta… (cuenta en el reporte)
            $table->timestamps();

            $table->index(['embarazo_id', 'tipo']);
            $table->index(['centro_id', 'fecha']);
        });

        Schema::create('hcl_partos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('embarazo_id')->unique()->constrained('hcl_embarazos');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal'); // quien lo registró
            $table->dateTime('fecha_hora');
            $table->unsignedSmallInteger('edad_gestacional')->nullable(); // días
            $table->string('tipo', 12);          // vaginal, cesarea
            $table->string('lugar', 20);         // este_centro, otro_establecimiento, domicilio, en_camino
            $table->string('atendido_por', 20);  // medico, enfermeria, partera, familiar, otro
            $table->boolean('complicado')->default(false);
            $table->text('complicaciones')->nullable(); // cifrado
            $table->timestamps();

            $table->index(['centro_id', 'fecha_hora']);
        });

        Schema::create('hcl_recien_nacidos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('parto_id')->constrained('hcl_partos')->cascadeOnDelete();
            $table->foreignUuid('paciente_id')->nullable()->constrained('pacientes'); // registrado como paciente
            $table->unsignedTinyInteger('orden');   // 1, 2 (gemelos)
            $table->char('sexo', 1);
            $table->boolean('vivo');
            $table->unsignedSmallInteger('peso_gramos')->nullable();
            $table->decimal('talla', 4, 1)->nullable();
            $table->decimal('perimetro_cefalico', 4, 1)->nullable();
            $table->unsignedTinyInteger('apgar_1')->nullable();
            $table->unsignedTinyInteger('apgar_5')->nullable();
            $table->text('observaciones')->nullable(); // cifrado
            $table->timestamps();

            $table->unique(['parto_id', 'orden']);
        });

        Schema::create('hcl_controles_puerperio', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('embarazo_id')->constrained('hcl_embarazos');
            $table->foreignUuid('centro_id')->constrained('centros');
            $table->foreignUuid('personal_id')->constrained('personal');
            $table->date('fecha');
            $table->unsignedTinyInteger('numero');
            $table->unsignedTinyInteger('dias_posparto');
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->decimal('temperatura', 4, 1)->nullable();
            $table->boolean('involucion_normal')->nullable();
            $table->boolean('loquios_normales')->nullable();
            $table->boolean('lactancia_exclusiva')->nullable();
            $table->string('anticoncepcion', 20)->nullable(); // método elegido, si eligió
            $table->boolean('hierro')->default(false);
            $table->text('observaciones')->nullable(); // cifrado
            $table->date('proximo_control')->nullable();
            $table->timestamps();

            $table->unique(['embarazo_id', 'numero']);
            $table->index(['centro_id', 'fecha']);
            $table->index(['centro_id', 'proximo_control']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hcl_controles_puerperio');
        Schema::dropIfExists('hcl_recien_nacidos');
        Schema::dropIfExists('hcl_partos');
        Schema::dropIfExists('hcl_examenes_prenatales');

        Schema::table('hcl_controles_crecimiento', function (Blueprint $table) {
            $table->dropIndex(['centro_id', 'proximo_control']);
            $table->dropColumn('proximo_control');
        });
        Schema::table('hcl_controles_prenatales', function (Blueprint $table) {
            $table->dropIndex(['centro_id', 'proximo_control']);
            $table->dropColumn('proximo_control');
        });
        Schema::table('hcl_embarazos', function (Blueprint $table) {
            $table->dropColumn(['peso_previo', 'talla_madre', 'planeado']);
        });
    }
};
