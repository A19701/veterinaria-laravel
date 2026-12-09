<?php

use App\Http\Middleware\VerificarSesion;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // en Render la app está detrás de un proxy con HTTPS; así los links y estilos salen con https
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'sesion' => VerificarSesion::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 1. Manejador para rutas inexistentes (404 general)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Ruta o recurso no encontrado',
                ], 404);
            }
        });

        // 2. Manejador general de errores internos (500 sin exponer detalles)
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Error interno del servidor',
                ], 500);
            }
        });
    })->create();
