<?php

namespace App\Notificaciones\Canales;

use App\Notificaciones\Aviso;
use App\Notificaciones\CanalConfigurable;
use App\Notificaciones\CanalNotificacion;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp por la API oficial de WhatsApp Business (Cloud API de Meta)
 * (SALUD_NOTIFICACIONES=whatsapp). Necesita internet y una cuenta empresarial.
 *
 * Un mensaje que inicia la empresa tiene que usar una plantilla aprobada. Salud View usa
 * una sola plantilla de categoría «utilidad» con un único parámetro, el texto del aviso:
 * nombre SALUD_WHATSAPP_PLANTILLA (aviso_salud), idioma es, cuerpo «{{1}}».
 */
class CanalWhatsapp implements CanalConfigurable, CanalNotificacion
{
    public function nombre(): string
    {
        return 'whatsapp';
    }

    public function faltaConfigurar(): ?string
    {
        $config = config('salud.avisos.whatsapp');

        return match (true) {
            blank($config['token'] ?? null) => 'SALUD_WHATSAPP_TOKEN',
            blank($config['numero_id'] ?? null) => 'SALUD_WHATSAPP_NUMERO_ID',
            blank($config['plantilla'] ?? null) => 'SALUD_WHATSAPP_PLANTILLA',
            default => null,
        };
    }

    public function enviar(Aviso $aviso): void
    {
        if ($falta = $this->faltaConfigurar()) {
            throw new RuntimeException("Falta configurar {$falta}.");
        }

        $config = config('salud.avisos.whatsapp');
        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $config['version'], $config['numero_id']);

        Http::timeout(15)->acceptJson()->withToken((string) $config['token'])->post($url, [
            'messaging_product' => 'whatsapp',
            'to' => ltrim($aviso->celular, '+'),
            'type' => 'template',
            'template' => [
                'name' => $config['plantilla'],
                'language' => ['code' => $config['idioma']],
                'components' => [[
                    'type' => 'body',
                    // La plataforma no acepta saltos de línea en un parámetro.
                    'parameters' => [['type' => 'text', 'text' => preg_replace('/\s+/', ' ', $aviso->texto)]],
                ]],
            ],
        ])->throw();
    }
}
