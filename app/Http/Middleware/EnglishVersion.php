<?php

namespace App\Http\Middleware;

use App\Models\Translation;
use App\Support\I18n\DeepL;
use App\Support\I18n\Translator;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Adresses /en/… : la page française correspondante est préparée, puis traduite avant l'envoi. */
class EnglishVersion
{
    public function __construct(private Translator $translator)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $path = $request->getPathInfo();
        if (!preg_match('~^/en(?=/|$)~', $path)) {
            return $next($request);
        }
        $french = substr($path, 3) ?: '/';
        if (preg_match('~^/(en|admin|feed|up|sitemap\.xml|robots\.txt)(/|$)~', $french)) {
            return redirect($french);                       // pas de version anglaise
        }
        if ($path === '/en/' && $request->isMethod('GET')) {
            return redirect($request->getSchemeAndHttpHost() . $request->getBaseUrl() . '/en', 301);
        }

        // Même requête, à l'adresse française : routes, formulaires et redirections restent uniques
        $server = $request->server->all();
        $base = $request->getBaseUrl();
        $uri = substr($request->getRequestUri(), strlen($base) + 3);
        $server['REQUEST_URI'] = $base . (str_starts_with($uri, '/') ? $uri : '/' . $uri);
        unset($server['PATH_INFO'], $server['ORIG_PATH_INFO']);
        $request->initialize($request->query->all(), $request->request->all(), $request->attributes->all() + ['english' => true],
            $request->cookies->all(), $request->files->all(), $server, $request->getContent());
        if (!$request->isMethod('GET')) {
            app()->setLocale('en');                         // messages de contrôle des formulaires
        }

        $response = $next($request);

        if ($to = $response->headers->get('Location')) {
            $response->headers->set('Location', $this->translator->url($to));
        }
        $type = (string) $response->headers->get('Content-Type');
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            array_walk_recursive($data, function (&$v) {
                $v = is_string($v) ? $this->translator->text($v) : $v;
            });
            $response->setData($data);
        } elseif (str_contains($type, 'text/html') && is_string($html = $response->getContent())) {
            $response->setContent($this->translator->page($html));
            $response->headers->set('Content-Language', 'en');
            // Une recherche peut contenir n'importe quel texte saisi : rien n'est retenu dans ce cas
            if ($response->getStatusCode() === 200 && $request->isMethod('GET') && !$request->getQueryString() && !$request->is('newsletter/*')) {
                $request->attributes->set('untranslated', $this->translator->missing());
            }
        }
        return $response;
    }

    /** Après l'envoi de la page : le visiteur n'attend pas. */
    public function terminate(Request $request, $response): void
    {
        if ($missing = $request->attributes->get('untranslated')) {
            rescue(function () use ($missing, $request) {
                if (Translation::note($missing, '/' . ltrim($request->path(), '/'))) {
                    DeepL::pending();
                }
            }, report: false);
        }
    }
}
