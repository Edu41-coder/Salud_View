<?php

namespace App\Http\Controllers;

use App\Models\Centro;
use App\Support\Salud;
use App\Sync\ClienteSync;
use App\Sync\Sincronizador;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Estado de la sincronización: en el centro, lo pendiente y los errores; en el central,
 * cuándo se conectó cada centro. En los dos, los conflictos por revisar.
 */
class SincronizacionController extends Controller
{
    public function index(ClienteSync $cliente): View
    {
        $this->authorize('verSincronizacion');

        $datos = [
            'conflictos' => DB::table('sync_conflictos')->whereNull('revisado_en')->latest('id')->limit(50)->get(),
            'historial' => DB::table('sync_log')->latest('id')->limit(15)->get(),
        ];

        if (Salud::esLocal()) {
            return view('sincronizacion.local', $datos + [
                'configurado' => $cliente->configurado(),
                'sinRedClave' => blank(config('salud.red_clave')),
                'urlInsegura' => $this->urlInsegura((string) config('salud.sync.url')),
                'pendientes' => DB::table('sync_outbox')->count(),
                'conErrores' => DB::table('sync_outbox')->where('intentos', '>', 0)->orderByDesc('intentos')->limit(20)->get(),
                'ultimaSubida' => DB::table('sync_log')->where('tipo', 'subida')->where('exito', true)->latest('id')->value('fin'),
                'ultimaBajada' => DB::table('sync_log')->where('tipo', 'bajada')->where('exito', true)->latest('id')->value('fin'),
            ]);
        }

        return view('sincronizacion.central', $datos + [
            'centros' => Centro::with('tokens')->orderBy('codigo')->get(),
        ]);
    }

    public function sincronizar(Sincronizador $sincronizador, ClienteSync $cliente): RedirectResponse
    {
        $this->authorize('verSincronizacion');
        abort_unless(Salud::esLocal() && $cliente->configurado(), 404);

        $resultado = $sincronizador->sincronizar();
        $ok = $resultado['subida']['exito'] && $resultado['bajada']['exito'];

        return back()->with('exito', $ok
            ? "Sincronización correcta: {$resultado['subida']['enviados']} enviados, {$resultado['bajada']['recibidos']} recibidos."
            : 'La sincronización no terminó: '.($resultado['subida']['mensaje'] ?? $resultado['bajada']['mensaje'] ?? 'hubo errores').' Lo pendiente se reintentará solo.');
    }

    public function revisar(Request $request, int $conflicto): RedirectResponse
    {
        $this->authorize('verSincronizacion');

        DB::table('sync_conflictos')->where('id', $conflicto)->update(['revisado_en' => now(), 'revisado_por' => $request->user()->id]);

        return back()->with('exito', 'Conflicto marcado como revisado.');
    }

    /**
     * El token viaja en cada petición: fuera de la red local hace falta https.
     */
    private function urlInsegura(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $url !== '' && str_starts_with($url, 'http://') && ! in_array($host, ['localhost', '127.0.0.1'], true);
    }
}
