<?php

use App\Models\Setting;

if (!function_exists('setting')) {
    /** Paramètre du site (coordonnées, réseaux, SEO…), modifiable dans le tableau de bord. */
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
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
        if (str_starts_with($path, 'unsplash:')) {
            return 'https://images.unsplash.com/photo-' . substr($path, 9) . "?auto=format&fit=crop&w={$w}&q=70";
        }
        return asset(ltrim($path, '/'));
    }
}

if (!function_exists('media_srcset')) {
    function media_srcset(?string $path, array $widths = [600, 1000, 1600]): ?string
    {
        if (!$path || !str_starts_with($path, 'unsplash:')) {
            return null;
        }
        return implode(', ', array_map(fn ($w) => media_url($path, $w) . " {$w}w", $widths));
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
