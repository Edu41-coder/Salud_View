<?php

namespace Modulos\Citas\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modulos\Citas\Services\Portal\SesionPortal;
use Symfony\Component\HttpFoundation\Response;

/**
 * Páginas del portal que necesitan que el paciente se haya identificado.
 */
class PortalIdentificado
{
    public function __construct(private readonly SesionPortal $sesion) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->sesion->activa()) {
            return redirect()->route('citas.portal.inicio')
                ->with('aviso', 'Ingresa tus datos para continuar.');
        }

        return $next($request);
    }
}
