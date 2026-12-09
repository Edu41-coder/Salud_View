<?php

namespace App\Sync;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Llamadas del centro a la API del central (/api/v1/sync), con el token del centro.
 * Lanza ConnectionException si no hay conexión y RequestException si el central responde con error.
 */
class ClienteSync
{
    public const VERSION_API = 'v1';

    public function configurado(): bool
    {
        return filled(config('salud.sync.url')) && filled(config('salud.sync.token'));
    }

    /**
     * @param  list<array<string, mixed>>  $cambios
     * @return list<array<string, mixed>>
     */
    public function subir(array $cambios): array
    {
        return $this->http()->post('subir', ['cambios' => $cambios])->throw()->json('resultados', []);
    }

    /**
     * @return array{cambios: list<array<string, mixed>>, cursor: string, hay_mas: bool}
     */
    public function bajar(?string $desde): array
    {
        return $this->http()->get('bajar', array_filter(['desde' => $desde]))->throw()->json();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('salud.sync.url'), '/').'/api/'.self::VERSION_API.'/sync/')
            ->withToken((string) config('salud.sync.token'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout((int) config('salud.sync.timeout', 20));
    }
}
