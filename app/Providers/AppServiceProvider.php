<?php

namespace App\Providers;

use App\Notificaciones\Notificador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Canales de aviso al paciente: los módulos o paquetes registran los suyos.
        $this->app->singleton(Notificador::class);
    }

    public function boot(): void
    {
        // En desarrollo, detecta consultas N+1 y atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        /*
         * Columnas comunes a las tablas que se sincronizan con el central (Etapa 5):
         *   origen          → 'central' o el código del centro que creó el registro
         *   sincronizado_en → updated_at de la última versión acordada con el otro lado
         *                     (null o menor que updated_at = cambios pendientes)
         */
        Blueprint::macro('sincronizable', function () {
            /** @var Blueprint $this */
            $this->string('origen', 20)->index();
            $this->timestamp('sincronizado_en')->nullable();
        });
    }
}
