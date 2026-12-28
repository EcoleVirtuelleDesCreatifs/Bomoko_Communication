<?php

use App\Models\Setting;

if (!function_exists('setting')) {
    /** Paramètre du site (coordonnées, réseaux, SEO…), modifiable dans le tableau de bord. */
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('photo_local')) {
    /**
     * Photo hébergée sur le site, en plusieurs largeurs (public/assets/img/photos) :
     * [racine, [largeurs]] ou null si elle n'existe pas en local.
     */
    function photo_local(?string $path): ?array
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'unsplash:')) {
            [$base, $widths] = ['assets/img/photos/' . basename(substr($path, 9)), [800, 1400, 2000]];
        } elseif (preg_match('#^(assets/img/photos/[a-z0-9-]+)-1280\.webp$#', $path, $m)) {
            [$base, $widths] = [$m[1], is_file(public_path($m[1] . '-800.webp')) ? [640, 800, 1280] : [640, 1280]];
        } else {
            return null;
        }
        return is_file(public_path($base . '-' . $widths[0] . '.webp')) ? [$base, $widths] : null;
    }
}

if (!function_exists('media_share_url')) {
    /** Image de partage (Open Graph) : JPEG 1200 × 630, lu par tous les réseaux sociaux. */
    function media_share_url(?string $path): ?string
    {
        $p = photo_local($path);
        return $p && is_file(public_path($p[0] . '-og.jpg')) ? asset($p[0] . '-og.jpg') : media_url($path, 1200);
    }
}

if (!function_exists('media_url')) {
    /**
     * URL d'une image : fichier téléversé (uploads/…), fichier du thème (assets/…),
     * photo Unsplash (unsplash:ID) ou URL complète.
     */
    function media_url(?string $path, int $w = 1000): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if ($p = photo_local($path)) {
            $fit = array_filter($p[1], fn ($x) => $x >= $w);
            return asset($p[0] . '-' . ($fit ? min($fit) : max($p[1])) . '.webp');
        }
        if (str_starts_with($path, 'unsplash:')) {
            return 'https://images.unsplash.com/photo-' . substr($path, 9) . "?auto=format&fit=crop&w={$w}&q=70";
        }
        return asset(ltrim($path, '/'));
    }
}

if (!function_exists('media_srcset')) {
    function media_srcset(?string $path, array $widths = [600, 1000, 1600]): ?string
    {
        if ($p = photo_local($path)) {
            return implode(', ', array_map(fn ($w) => asset("{$p[0]}-{$w}.webp") . " {$w}w", $p[1]));
        }
        if (!$path || !str_starts_with($path, 'unsplash:')) {
            return null;
        }
        return implode(', ', array_map(fn ($w) => media_url($path, $w) . " {$w}w", $widths));
    }
}

if (!function_exists('has_phone')) {
    /** Vrai si un numéro de téléphone réel est renseigné (et non la valeur d'attente « XX XX »). */
    function has_phone(): bool
    {
        return setting('phone_tel') && !str_contains(setting('phone_tel') . setting('phone_display'), 'X');
    }
}

if (!function_exists('has_whatsapp')) {
    /** Vrai si un numéro WhatsApp réel est renseigné : sinon les boutons sont masqués (lien mort). */
    function has_whatsapp(): bool
    {
        return (bool) preg_match('/^\d{10,15}$/', preg_replace('/[\s+().-]/', '', (string) setting('whatsapp')));
    }
}

if (!function_exists('whatsapp_url')) {
    function whatsapp_url(?string $text = null): string
    {
        $n = preg_replace('/\D/', '', (string) setting('whatsapp'));
        return 'https://wa.me/' . $n . ($text ? '?text=' . rawurlencode($text) : '');
    }
}

if (!function_exists('date_fr')) {
    function date_fr($date, string $format = 'd MMMM y'): string
    {
        if (!$date) {
            return '';
        }
        return \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY');
    }
}

if (!function_exists('csv_safe')) {
    /** Neutralise les formules (=, +, -, @) saisies par un visiteur avant ouverture dans Excel. */
    function csv_safe(array $row): array
    {
        return array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row);
    }
}

if (!function_exists('english_url')) {
    /** Adresse de la page courante traduite en anglais par Google (service gratuit, sans clé ni cookie déposé par le site). */
    function english_url(): string
    {
        return translated_origin(config('app.url')) . request()->getPathInfo() . '?_x_tr_sl=fr&_x_tr_tl=en&_x_tr_hl=en';
    }
}

if (!function_exists('translated_origin')) {
    /** Origine de la version traduite : autorisée à envoyer les formulaires du site (config/cors.php). */
    function translated_origin(?string $url): string
    {
        return 'https://' . str_replace(['-', '.'], ['--', '-'], (string) parse_url((string) $url, PHP_URL_HOST)) . '.translate.goog';
    }
}
