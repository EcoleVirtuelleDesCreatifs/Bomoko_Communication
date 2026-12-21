<?php

namespace App\Support;

/**
 * Scripts en ligne des pages publiques. La CSP les autorise par empreinte SHA-256 plutôt
 * que par 'unsafe-inline' ou par nonce : un nonce figé dans une page mise en cache par le CDN
 * serait réutilisé pour tous les visiteurs, une empreinte reste valable.
 */
class InlineScripts
{
    public static function theme(): string
    {
        return "try{var t=localStorage.getItem('aq-theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}catch(e){}";
    }

    public static function analytics(?string $id): ?string
    {
        if (! $id) {
            return null;
        }
        $js = json_encode($id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}window.AQ_GA_ID='.$js.';gtag(\'js\',new Date());gtag(\'config\','.$js.');';
    }

    public static function analyticsId(): ?string
    {
        return config('services.google_analytics.measurement_id') ?: null;
    }

    /** @return list<string> sources CSP 'sha256-…' des scripts en ligne publics */
    public static function hashes(): array
    {
        return collect([self::theme(), self::analytics(self::analyticsId())])->filter()
            ->map(fn ($s) => "'sha256-".base64_encode(hash('sha256', $s, true))."'")->values()->all();
    }
}
