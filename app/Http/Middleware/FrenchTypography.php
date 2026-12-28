<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pages françaises : espaces insécables devant « : ; ? ! % », dans les guillemets et les grands nombres, pour qu'un signe ne commence jamais une ligne. */
class FrenchTypography
{
    /** Balises, blocs à ne pas toucher (scripts, champs de saisie…), puis texte. */
    private const TOKEN = '~<!--.*?-->|<(script|style|svg|textarea|pre|code)\b.*?</\1\s*>|</?[a-zA-Z](?:"[^"]*"|\'[^\']*\'|[^"\'>])*>|[^<]+~is';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->is('admin', 'admin/*') || is_english() || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || !is_string($html = $response->getContent()) || $html === '') {
            return $response;
        }
        $response->setContent(self::apply($html));
        return $response;
    }

    public static function apply(string $html): string
    {
        return preg_replace_callback(self::TOKEN, fn ($m) => $m[0][0] === '<' ? $m[0]
            : (preg_replace(['~ (?=[:;?!»%])~u', '~« ~u', '~(?<=\d) (?=\d{3}(?!\d))~u'], ["\u{00A0}", "«\u{00A0}", "\u{00A0}"], $m[0]) ?? $m[0]), $html) ?? $html;
    }
}
