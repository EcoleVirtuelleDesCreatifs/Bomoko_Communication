<?php

namespace App\Support;

use App\Models\Article;
use GdImage;

/**
 * Variantes d'images (audit SEO 12/2026) : 3 largeurs en WebP pour srcset, une image de
 * partage 1200×630 et les formats 16:9, 4:3 et 1:1 du schema NewsArticle.
 *
 * Les fichiers sont écrits sous storage/app/public/medias/variants/ avec une empreinte de la
 * source dans le nom : une image remplacée produit de nouveaux noms, ce qui permet de les
 * servir avec « Cache-Control: immutable ».
 */
class ImageVariants
{
    public const VERSION = 1;

    public const WIDTHS = [400, 800, 1200];

    public const CROPS = ['16x9' => [16, 9], '4x3' => [4, 3], '1x1' => [1, 1]];

    public const QUALITY = 75;

    public static function absolute(string $path): string
    {
        return storage_path('app/public/'.ltrim($path, '/'));
    }

    /** Dimensions de l'image source, sans la décoder entièrement. */
    public static function dimensions(string $path): ?array
    {
        $abs = self::absolute($path);
        $info = is_file($abs) ? @getimagesize($abs) : false;

        return $info ? ['w' => (int) $info[0], 'h' => (int) $info[1]] : null;
    }

    /**
     * Calcule (et écrit si besoin) les variantes d'une image. Renvoie les métadonnées à
     * stocker dans articles.image_meta, ou null si la source est absente ou illisible.
     */
    public static function build(string $path): ?array
    {
        $abs = self::absolute($path);
        if (str_contains($path, '..') || ! is_file($abs) || ! function_exists('imagewebp')) {
            return null;
        }
        $info = @getimagesize($abs);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return null;
        }
        [$w, $h] = [(int) $info[0], (int) $info[1]];
        if ($w < 16 || $h < 16 || $w * $h > 40_000_000) {
            return null;
        }
        $hash = substr(sha1($path.'|'.filesize($abs).'|'.filemtime($abs).'|'.self::VERSION), 0, 16);
        $dir = 'medias/variants/'.substr($hash, 0, 2);
        $meta = ['v' => self::VERSION, 'w' => $w, 'h' => $h, 'sizes' => [], 'crops' => []];

        $src = null;
        $load = function () use (&$src, $abs, $info) {
            if ($src === null) {
                $src = match ($info[2]) {
                    IMAGETYPE_JPEG => @imagecreatefromjpeg($abs),
                    IMAGETYPE_PNG => @imagecreatefrompng($abs),
                    IMAGETYPE_WEBP => @imagecreatefromwebp($abs),
                    IMAGETYPE_GIF => @imagecreatefromgif($abs),
                };
                if ($src instanceof GdImage && $info[2] === IMAGETYPE_JPEG) {
                    $src = self::orient($src, $abs);
                }
            }

            return $src instanceof GdImage ? $src : null;
        };

        // les dimensions réelles tiennent compte de l'orientation EXIF
        if ($info[2] === IMAGETYPE_JPEG && self::exifRotated($abs)) {
            [$w, $h] = [$h, $w];
            $meta['w'] = $w;
            $meta['h'] = $h;
        }

        foreach (self::WIDTHS as $target) {
            $tw = min($target, $w);
            $file = $dir.'/'.$hash.'-'.$tw.'w.webp';
            if (isset($meta['sizes'][$tw])) {
                continue;
            }
            if (! is_file(self::absolute($file))) {
                $img = $load();
                if (! $img) {
                    return null;
                }
                self::save(self::resize($img, $tw, (int) round($h * $tw / $w)), $file, 'webp');
            }
            $meta['sizes'][$tw] = $file;
            if ($tw === $w) {
                break; // pas d'agrandissement
            }
        }

        // image de partage : recadrage 1200×630 (ou plus petit si la source est étroite)
        $ow = min(1200, $w, (int) floor($h * 1200 / 630));
        $oh = (int) round($ow * 630 / 1200);
        $ogFile = $dir.'/'.$hash.'-og.jpg';
        if (! is_file(self::absolute($ogFile))) {
            $img = $load();
            if (! $img) {
                return null;
            }
            self::save(self::cover($img, $ow, $oh), $ogFile, 'jpg');
        }
        $meta['og'] = ['path' => $ogFile, 'w' => $ow, 'h' => $oh];

        foreach (self::CROPS as $key => [$rx, $ry]) {
            $cw = min(1200, $w, (int) floor($h * $rx / $ry));
            $ch = (int) round($cw * $ry / $rx);
            $file = $dir.'/'.$hash.'-'.$key.'.webp';
            if (! is_file(self::absolute($file))) {
                $img = $load();
                if (! $img) {
                    return null;
                }
                self::save(self::cover($img, $cw, $ch), $file, 'webp');
            }
            $meta['crops'][$key] = ['path' => $file, 'w' => $cw, 'h' => $ch];
        }

        return $meta;
    }

    /** Remplit image_meta pour un article, sans toucher à ses dates. */
    public static function refresh(Article $article): bool
    {
        $meta = $article->image_path ? self::build($article->image_path) : null;
        if ($meta === $article->image_meta) {
            return false;
        }
        Article::withoutTimestamps(fn () => $article->forceFill(['image_meta' => $meta])->saveQuietly());

        return true;
    }

    /** Attributs srcset/sizes pour le front : chemins → URLs publiques. */
    public static function publicSrcset(?array $meta): ?string
    {
        if (empty($meta['sizes']) || ($meta['v'] ?? 0) !== self::VERSION) {
            return null;
        }

        return collect($meta['sizes'])->map(fn ($p, $w) => asset('storage/'.$p).' '.$w.'w')->implode(', ');
    }

    private static function resize(GdImage $src, int $w, int $h): GdImage
    {
        $dst = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));

        return $dst;
    }

    /** Recadrage centré (object-fit: cover). */
    private static function cover(GdImage $src, int $w, int $h): GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        $dst = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagecopyresampled($dst, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $w, $h, $cw, $ch);

        return $dst;
    }

    private static function save(GdImage $img, string $file, string $format): void
    {
        $abs = self::absolute($file);
        if (! is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0775, true);
        }
        $tmp = $abs.'.'.bin2hex(random_bytes(4)).'.tmp';
        $ok = $format === 'webp' ? imagewebp($img, $tmp, self::QUALITY) : imagejpeg($img, $tmp, 82);
        if ($ok) {
            rename($tmp, $abs);
        } else {
            @unlink($tmp);
        }
    }

    private static function exifRotated(string $abs): bool
    {
        $o = function_exists('exif_read_data') ? (@exif_read_data($abs)['Orientation'] ?? 1) : 1;

        return in_array($o, [5, 6, 7, 8], true);
    }

    private static function orient(GdImage $img, string $abs): GdImage
    {
        $o = function_exists('exif_read_data') ? (@exif_read_data($abs)['Orientation'] ?? 1) : 1;
        $rotated = match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };

        return $rotated ?: $img;
    }
}
