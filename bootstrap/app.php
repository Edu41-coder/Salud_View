<?php

use App\Http\Middleware\CuentaActiva;
use App\Http\Middleware\SoloCentral;
use App\Support\Salud;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Rutas propias de cada modo: routes/central.php o routes/local.php
            Route::middleware('web')->group(base_path('routes/'.Salud::modo().'.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [CuentaActiva::class]);
        // La API de sincronización recibe filas tal como están en la base: sin recortar
        // espacios ni convertir '' en null.
        $middleware->trimStrings(except: [fn (Request $request) => $request->is('api/*')]);
        $middleware->convertEmptyStringsToNull(except: [fn (Request $request) => $request->is('api/*')]);
        $middleware->redirectUsersTo(fn () => route('inicio'));
        // Fuera del central, la API responde 404 antes de pedir el token (sin esto, 401).
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SoloCentral::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
