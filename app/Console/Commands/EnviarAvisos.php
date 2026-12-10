<?php

namespace App\Console\Commands;

use App\Notificaciones\Aviso;
use App\Notificaciones\CanalConfigurable;
use App\Notificaciones\Celular;
use App\Notificaciones\Notificador;
use Illuminate\Console\Command;
use Throwable;

/**
 * Envía los avisos al paciente que esperan en la cola (programado cada minuto si hay
 * canales activos). Con --prueba manda un aviso de prueba ya mismo, para revisar la
 * instalación de un canal.
 */
class EnviarAvisos extends Command
{
    protected $signature = 'salud:avisos
        {--prueba= : Celular al que mandar un aviso de prueba (8 dígitos)}
        {--canal= : Canal para la prueba (por defecto, el primero activo)}';

    protected $description = 'Envía los avisos por SMS o WhatsApp que están en la cola (o uno de prueba)';

    public function handle(Notificador $notificador): int
    {
        if ($this->option('prueba') !== null) {
            return $this->probar($notificador);
        }

        if ($notificador->activos() === []) {
            $this->warn('No hay canales de aviso activos (SALUD_NOTIFICACIONES).');

            return self::SUCCESS;
        }

        $r = $notificador->procesar();
        $this->info("Enviados: {$r['enviadas']}. Para reintentar: {$r['reintentos']}. No enviados: {$r['fallidas']}. Vencidos: {$r['vencidas']}.");

        return self::SUCCESS;
    }

    private function probar(Notificador $notificador): int
    {
        $nombre = $this->option('canal') ?: ($notificador->activos()[0] ?? null);
        $canal = $nombre ? $notificador->canal($nombre) : null;
        $celular = Celular::internacional((string) $this->option('prueba'));

        $problema = match (true) {
            $canal === null => 'Indica un canal existente con --canal=sms, whatsapp o simulado.',
            $celular === null => 'El celular debe tener 8 dígitos y empezar con 6 o 7.',
            $canal instanceof CanalConfigurable && $canal->faltaConfigurar() !== null => "Falta configurar {$canal->faltaConfigurar()}.",
            default => null,
        };
        if ($problema) {
            $this->error($problema);

            return self::FAILURE;
        }

        try {
            $canal->enviar(new Aviso($celular, 'Salud View: aviso de prueba. Si lo recibe, el canal funciona.'));
        } catch (Throwable $e) {
            // Solo el código: el mensaje de la excepción puede traer el número.
            $this->error("No se pudo enviar por {$nombre}: ".Notificador::codigoError($e));

            return self::FAILURE;
        }

        $this->info("Aviso de prueba enviado por {$nombre}.");

        return self::SUCCESS;
    }
}
