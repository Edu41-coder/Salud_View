<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use App\Notificaciones\CanalConfigurable;
use App\Notificaciones\Notificador;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Estado de los avisos al paciente: canales activos, cuántos salieron y los últimos de la
 * cola. Nunca muestra el celular ni el texto (además se borran al enviar).
 */
class AvisoController extends Controller
{
    public function __invoke(Request $request, Notificador $notificador): View
    {
        $this->authorize('avisos.ver');

        $centroId = $request->user()->centro_id;
        $base = fn (): Builder => Notificacion::query()->when($centroId, fn (Builder $q) => $q->where('centro_id', $centroId));

        $porTipo = $base()->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('tipo, estado, count(*) as total')->groupBy('tipo', 'estado')->get()
            ->groupBy('tipo')
            ->map(fn ($filas) => $filas->pluck('total', 'estado')->map(fn ($n) => (int) $n)->all());

        return view('avisos.index', [
            'canales' => collect($notificador->activos())->mapWithKeys(function (string $nombre) use ($notificador) {
                $canal = $notificador->canal($nombre);

                return [$nombre => $canal instanceof CanalConfigurable ? $canal->faltaConfigurar() : null];
            }),
            'desconocidos' => $notificador->desconocidos(),
            'porTipo' => $porTipo,
            'pendientes' => $base()->where('estado', Notificacion::PENDIENTE)->count(),
            'ultimos' => $base()->latest()->limit(50)->get(),
            'notificador' => $notificador,
            'horario' => config('salud.avisos.horario'),
        ]);
    }
}
