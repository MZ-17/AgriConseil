<?php

use App\Http\Middleware\DefinirLangue;
use App\Http\Middleware\VerifierCompte;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();                          // session par cookie pour le web React
        $middleware->api(prepend: [DefinirLangue::class]);   // Accept-Language : fr | en
        $middleware->alias(['compte' => VerifierCompte::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $api = fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson();
        $exceptions->shouldRenderJsonWhen($api);

        // Erreurs de l'API au format du contrat : { "message": "…" } (+ "errors" pour 422, + "code" pour 409).
        $exceptions->render(fn (AuthenticationException $e, Request $r) => $api($r)
            ? response()->json(['message' => __('Non authentifié.')], 401) : null);
        $exceptions->render(fn (AuthorizationException|AccessDeniedHttpException $e, Request $r) => $api($r)
            ? response()->json(['message' => $e->getMessage() && ! str_starts_with($e->getMessage(), 'This action')
                ? $e->getMessage() : __('Action non autorisée.')], 403) : null);
        $exceptions->render(fn (ModelNotFoundException|NotFoundHttpException $e, Request $r) => $api($r)
            ? response()->json(['message' => __('Ressource introuvable.')], 404) : null);
        $exceptions->render(fn (MethodNotAllowedHttpException $e, Request $r) => $api($r)
            ? response()->json(['message' => __('Méthode non autorisée.')], 405) : null);
        $exceptions->render(fn (ThrottleRequestsException $e, Request $r) => $api($r)
            ? response()->json(['message' => __('Trop de tentatives. Réessayez dans quelques minutes.')], 429, $e->getHeaders()) : null);
    })->create();
