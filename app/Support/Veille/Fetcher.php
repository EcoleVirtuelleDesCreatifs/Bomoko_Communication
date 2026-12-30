<?php

namespace App\Support\Veille;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Téléchargement d'une source : le programme se présente, respecte robots.txt et ne contourne aucune protection. */
class Fetcher
{
    public const AGENT = 'BOMOKO-Veille/1.0 (+https://bomoko-africa.com)';
    private const MAX = 12_000_000;

    /** Page ou flux public. */
    public static function page(string $url): string
    {
        self::allowed($url);
        return self::check(self::send($url, fn ($http) => $http->accept('text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8')->get($url)))->body();
    }

    /** Interface officielle prévue pour les programmes. */
    public static function json(string $url, ?array $post = null): array
    {
        $r = self::check(self::send($url, fn ($http) => $post === null ? $http->acceptJson()->get($url) : $http->acceptJson()->post($url, $post)));
        return is_array($data = $r->json()) ? $data : throw new SourceException('Réponse illisible : le format de cette source a peut-être changé.');
    }

    private static function send(string $url, callable $call): Response
    {
        self::guard($url);
        $http = Http::withUserAgent(self::AGENT)->withHeaders(['Accept-Language' => 'fr,en;q=0.8'])->connectTimeout(12)->timeout(35)
            ->withOptions(['allow_redirects' => ['max' => 5, 'protocols' => ['http', 'https'], 'on_redirect' => fn ($req, $res, $uri) => self::guard((string) $uri)]]);
        try {
            return $call($http);
        } catch (ConnectionException $e) {
            throw new SourceException(str_contains($e->getMessage(), 'SSL') ? 'Certificat de sécurité du site invalide.' : (str_contains($e->getMessage(), 'timed out') ? 'Le site ne répond pas assez vite.' : 'Site injoignable.'));
        }
    }

    private static function check(Response $r): Response
    {
        $body = $r->body();
        if (in_array($r->status(), [401, 403, 429], true) || preg_match('~<title>\s*(just a moment|vérification en cours|attention required|access denied)|cf-challenge|/cdn-cgi/challenge-platform|checking your browser~iu', substr($body, 0, 20000))) {
            throw new SourceException('Ce site bloque les programmes automatiques : à consulter à la main.', restricted: true);
        }
        if (!$r->successful()) {
            throw new SourceException($r->status() === 404 ? 'Page introuvable (404) : l\'adresse a changé.' : "Le site répond par une erreur ({$r->status()}).");
        }
        if (strlen($body) > self::MAX) {
            throw new SourceException('Page trop volumineuse.');
        }
        return $r;
    }

    /** Adresses publiques seulement : jamais le réseau interne du serveur. */
    public static function guard(string $url): void
    {
        $p = parse_url($url);
        $host = trim((string) ($p['host'] ?? ''), '[]');
        if (!in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || $host === '' || isset($p['user']) || !in_array($p['port'] ?? 443, [80, 443], true)) {
            throw new SourceException('Adresse non valide : elle doit commencer par https://.');
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (app()->runningUnitTests() ? [] : (gethostbynamel($host) ?: throw new SourceException('Site introuvable : vérifiez l\'adresse.')));
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new SourceException('Adresse interne refusée.');
            }
        }
        if (strtolower($host) === 'localhost') {
            throw new SourceException('Adresse interne refusée.');
        }
    }

    /** Secondes à attendre entre deux pages, si le site le demande ; 10 au maximum. */
    public static function delay(string $url): int
    {
        $p = parse_url($url);
        return (int) Cache::get('veille.delay.' . sha1(($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '')), 0);
    }

    /** Règles robots.txt destinées à tous les programmes. */
    private static function allowed(string $url): void
    {
        $p = parse_url($url);
        $root = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
        $rules = Cache::remember('veille.robots.' . sha1($root), now()->addDays(6), function () use ($root) {
            try {
                $r = self::send($root . '/robots.txt', fn ($http) => $http->timeout(10)->get($root . '/robots.txt'));
                if (!$r->successful() || str_contains(strtolower(substr($r->body(), 0, 300)), '<html')) {
                    return [];
                }
                Cache::put('veille.delay.' . sha1($root), self::pause($r->body()), now()->addDays(7));
                return self::rules($r->body());
            } catch (\Throwable) {
                return [];
            }
        });
        $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        $best = ['', true];
        foreach ($rules as [$allow, $rule]) {
            $re = '~^' . str_replace(['\*', '\$'], ['.*', '$'], preg_quote($rule, '~')) . '~';
            if (strlen($rule) >= strlen($best[0]) && preg_match($re, $path)) {
                $best = [$rule, $allow];
            }
        }
        if (!$best[1]) {
            throw new SourceException('Le site demande de ne pas lire cette page automatiquement (robots.txt) : à consulter à la main.', restricted: true);
        }
    }

    private static function pause(string $txt): int
    {
        return preg_match('/^\s*user-agent\s*:\s*\*\s*$(?:(?!^\s*user-agent\s*:).)*?^\s*crawl-delay\s*:\s*(\d+)/imsu', substr($txt, 0, 100000), $m) ? min(10, (int) $m[1]) : 0;
    }

    /** @return array<int, array{0: bool, 1: string}> */
    private static function rules(string $txt): array
    {
        $rules = [];
        $mine = $agents = false;
        foreach (preg_split('/\R/', substr($txt, 0, 100000)) as $line) {
            if (!preg_match('/^\s*([a-z-]+)\s*:\s*([^#]*)/i', $line, $m)) {
                continue;
            }
            [$k, $v] = [strtolower($m[1]), trim($m[2])];
            if ($k === 'user-agent') {
                $mine = ($agents ? $mine : false) || $v === '*';
                $agents = true;
                continue;
            }
            $agents = false;
            if ($mine && $v !== '' && in_array($k, ['allow', 'disallow'], true)) {
                $rules[] = [$k === 'allow', $v];
            }
        }
        return $rules;
    }
}
