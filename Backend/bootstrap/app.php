<?php

use App\Exceptions\ErreurSql;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CompteActif;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API pure : pas de page de connexion vers laquelle rediriger un invité.
        // (Par défaut Laravel appelle route('login'), inexistante => erreur 500.)
        // Sans redirection, l'AuthenticationException est rendue en JSON 401 ci-dessous.
        $middleware->redirectGuestsTo(fn () => null);

        $middleware->alias([
            'compte.actif' => CompteActif::class,
            'role' => CheckRole::class,
        ]);

        // Global (et non dans le groupe api) : les en-têtes sont aussi posés sur les réponses d'erreur.
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $json = fn (string $message, int $status, array $headers = []) => response()->json(
            ['message' => $message, 'data' => null], $status, $headers, JSON_UNESCAPED_UNICODE,
        );

        // Jeton absent, invalide, expiré ou révoqué (auth:sanctum).
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json('Non authentifié : jeton absent, invalide ou expiré.', 401);
            }
        });

        // Trop de tentatives (throttle) : les en-têtes Retry-After sont conservés.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json('Trop de tentatives. Réessayez dans '.($e->getHeaders()['Retry-After'] ?? 60).' secondes.', 429, $e->getHeaders());
            }
        });

        // Refus de la base : déclencheurs (SIGNAL 45000), CHECK, doublons, clés étrangères.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*')) {
                return ErreurSql::rendre($e);
            }
        });

        // Route inconnue ou ressource introuvable (liaison de modèle).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json('Ressource introuvable.', 404);
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json('Méthode HTTP non autorisée pour cette adresse.', 405, $e->getHeaders());
            }
        });
    })->create();
