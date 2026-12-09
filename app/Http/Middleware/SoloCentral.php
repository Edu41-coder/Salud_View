<?php

namespace App\Http\Middleware;

use App\Support\Salud;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La API de sincronización solo existe en el servidor central.
 */
class SoloCentral
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Salud::esCentral(), 404);

        return $next($request);
    }
}
