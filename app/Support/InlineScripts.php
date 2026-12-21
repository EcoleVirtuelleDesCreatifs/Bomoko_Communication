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

    /**
     * Google Analytics chargé seulement avec le consentement du visiteur (cookie aq_consent=all,
     * posé par le bandeau). Sans consentement, ni gtag.js ni aucune requête vers Google.
     * Les pages vues sont envoyées par resources/js/app.js à chaque navigation.
     */
    public static function analytics(?string $id): ?string
    {
        if (! $id) {
            return null;
        }
        $js = json_encode($id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return 'window.AQ_GA_ID='.$js.';'
            .'window.aqLoadGA=function(){if(window.gtag)return;window.dataLayer=window.dataLayer||[];'
            .'window.gtag=function(){dataLayer.push(arguments)};gtag(\'js\',new Date());gtag(\'config\','.$js.',{send_page_view:false});'
            .'var s=document.createElement(\'script\');s.async=true;s.src=\'https://www.googletagmanager.com/gtag/js?id=\'+encodeURIComponent('.$js.');document.head.appendChild(s)};'
            .'if(/(?:^|;\\s*)aq_consent=all(?:;|$)/.test(document.cookie))window.aqLoadGA();';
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
