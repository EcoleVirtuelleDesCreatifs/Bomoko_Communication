<?php

use App\Models\NotFoundLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\HandleRedirects::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\TrackPageView::class]);
        // Formulaires publics sans compte : envoyés aussi depuis la version anglaise, où le cookie de session n'existe pas.
        // Protégés par le pot de miel, la limite d'envoi et l'heure d'affichage chiffrée.
        $middleware->validateCsrfTokens(except: ['contact', 'rendez-vous', 'newsletter']);
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class, 'active' => \App\Http\Middleware\EnsureActive::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        // Serveurs mandataires de confiance : voir AppServiceProvider (TRUSTED_PROXIES)
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Journal des pages introuvables (SEO › Erreurs 404) pour créer les bonnes redirections
        $exceptions->report(function (NotFoundHttpException $e) {
            try {
                $r = request();
                if ($r->isMethod('GET') && !$r->is('admin/*') && !preg_match('/\.(php|env|git|xml\.gz|sql|bak)/i', $r->path())) {
                    $log = NotFoundLog::firstOrNew(['path' => '/' . ltrim($r->path(), '/')]);
                    $log->hits = $log->exists ? $log->hits + 1 : 1;
                    $log->referrer = substr((string) $r->headers->get('referer'), 0, 250) ?: $log->referrer;
                    $log->save();
                }
            } catch (\Throwable) {
            }
            return false;
        });
    })->create();
