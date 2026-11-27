<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Support\DbErrorDetector;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/index');
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Veritabanı bağlantı hatalarını uyarı sayfasına yönlendir
        $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) {
            if (DbErrorDetector::isConnectionError($e)) {
                \Log::error('DB connection failed', ['message' => $e->getMessage()]);
                return response()->view('errors.db-unavailable', [], 503);
            }
        });

        $exceptions->render(function (\PDOException $e, $request) {
            if (DbErrorDetector::isConnectionError($e)) {
                \Log::error('DB connection failed', ['message' => $e->getMessage()]);
                return response()->view('errors.db-unavailable', [], 503);
            }
        });

    })->create();
