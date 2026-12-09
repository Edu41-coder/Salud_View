<?php

use App\Http\Middleware\CuentaActiva;
use App\Http\Middleware\SoloCentral;
use App\Support\Salud;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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

        // Un error de base de datos trae los valores de la consulta (y MariaDB repite el
        // valor duplicado en su mensaje): pueden ser datos de pacientes. En el log queda
        // solo el código y la consulta con sus «?», nunca los valores.
        $exceptions->report(function (QueryException $e) {
            Log::error('Error de base de datos', [
                'codigo' => $e->errorInfo[1] ?? $e->getCode(),
                'estado' => $e->errorInfo[0] ?? null,
                'sql' => Str::limit($e->getSql(), 500),
                'conexion' => $e->getConnectionName(),
            ]);

            return false;
        });
    })->create();
