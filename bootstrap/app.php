<?php

use App\Http\Middleware\LogApiRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tymon\JWTAuth\Exceptions\JWTException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API tidak punya halaman login: tamu cukup dibalas 401, bukan di-redirect
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');

        $middleware->append(LogApiRequest::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                $message = match (true) {
                    $e->getPrevious() instanceof ModelNotFoundException => 'Data not found.',
                    $e instanceof NotFoundHttpException => 'Endpoint not found.',
                    default => $e->getMessage()
                };

                return response()->json(["message" => $message], $e->getStatusCode(), $e->getHeaders());
            }
        });

        // Token tidak ada, rusak, kedaluwarsa, atau sudah di-blacklist saat refresh: 401
        $exceptions->dontReport(JWTException::class);
        $exceptions->render(function (JWTException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(["message" => $e->getMessage()], 401);
            }
        });
    })->create();
