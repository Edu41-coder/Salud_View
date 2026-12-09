<?php

namespace Modulos\Citas\Tests\Feature;

use Modulos\Citas\Services\Qr\ClavesQr;
use Tests\TestCase;

/**
 * salud:qr-clave en el servidor local: escribe en .env (aquí, uno temporal).
 */
class ClaveQrComandoTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->carpeta = sys_get_temp_dir().'/salud-env-'.bin2hex(random_bytes(4));
        mkdir($this->carpeta);
        file_put_contents($this->carpeta.'/.env', "APP_NAME=Salud\nSALUD_QR_KEY=\n");
        $this->app->useEnvironmentPath($this->carpeta);
    }

    protected function tearDown(): void
    {
        @unlink($this->carpeta.'/.env');
        @rmdir($this->carpeta);
        parent::tearDown();
    }

    private function env(): string
    {
        return file_get_contents($this->carpeta.'/.env');
    }

    public function test_genera_la_clave_y_al_rotar_guarda_la_anterior(): void
    {
        config(['citas.qr.clave' => null]);
        $this->artisan('salud:qr-clave')->assertSuccessful();

        $this->assertMatchesRegularExpression('/^SALUD_QR_KEY=base64:[A-Za-z0-9+\/=]{44}$/m', $this->env());
        preg_match('/^SALUD_QR_KEY=(.+)$/m', $this->env(), $m);
        $primera = $m[1];
        ClavesQr::decodificar($primera);

        config(['citas.qr.clave' => $primera]);
        $this->artisan('salud:qr-clave', ['--force' => true])->assertSuccessful();

        $this->assertStringContainsString("SALUD_QR_KEY_ANTERIOR={$primera}", $this->env());
        $this->assertDoesNotMatchRegularExpression('/^SALUD_QR_KEY='.preg_quote($primera, '/').'$/m', $this->env());
        $this->assertStringContainsString('APP_NAME=Salud', $this->env());
    }

    public function test_instala_la_clave_del_central_y_rechaza_una_invalida(): void
    {
        config(['citas.qr.clave' => null]);
        $clave = ClavesQr::generar();

        $this->artisan('salud:qr-clave', ['--clave' => $clave])->assertSuccessful();
        $this->assertStringContainsString("SALUD_QR_KEY={$clave}", $this->env());

        $this->expectExceptionMessage('no es válida');
        $this->artisan('salud:qr-clave', ['--clave' => 'corta', '--force' => true]);
    }
}
