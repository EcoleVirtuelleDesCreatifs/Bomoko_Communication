<?php

use App\Http\Controllers\FrontController;
use App\Http\Middleware\CanonicalPath;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PublicPageCache;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->redirectUsersTo('/admin');
        $middleware->web(prepend: [
            CanonicalPath::class,
            PublicPageCache::class,
        ], append: [
            HandleInertiaRequests::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // 404 du site public : page Inertia avec en-tête, recherche et suggestions.
        // L'admin, l'API et les fichiers (sitemaps, images) gardent la réponse par défaut.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (FrontController::isTechnicalPath($request)) {
                return null;
            }
            try {
                return app(FrontController::class)->notFound($request);
            } catch (Throwable $inner) {
                report($inner);

                return null; // vue Blade errors/404 en secours
            }
        });
        // Session expirée (419) : revenir à la connexion au lieu d'afficher une page d'erreur.
        // L'API JSON garde son code 419, traité par admin.js.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() !== 419 || $request->expectsJson() || ! $request->is('admin/login', 'admin/logout')) {
                return $response;
            }

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Votre session a expiré après une période d’inactivité. Reconnectez-vous.']);
        });
    })->create();
