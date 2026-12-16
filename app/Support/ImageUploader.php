<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Enregistre une image téléversée dans public/uploads (compatible hébergement mutualisé,
 * sans lien symbolique), la redimensionne et la convertit en WebP quand c'est possible.
 */
class ImageUploader
{
    public static function store(UploadedFile $file, string $folder, int $maxWidth = 1600): array
    {
        $dir = 'uploads/' . trim($folder, '/') . '/' . date('Y/m');
        $abs = public_path($dir);
        if (!is_dir($abs)) {
            mkdir($abs, 0755, true);
        }
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $base = Str::limit($base, 60, '') . '-' . Str::lower(Str::random(6));
        // Extension déduite du contenu réel du fichier, jamais du nom envoyé
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][(@getimagesize($file->getRealPath()) ?: [])[2] ?? 0] ?? null;
        abort_unless($ext, 422, 'Format d\'image non pris en charge.');

        if (!function_exists('imagewebp')) {
            $name = $base . '.' . $ext;
            $file->move($abs, $name);
            $size = @getimagesize("$abs/$name") ?: [null, null];
            return ['path' => "$dir/$name", 'width' => $size[0], 'height' => $size[1]];
        }

        $src = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        abort_unless($src, 422, 'Image illisible.');
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > $maxWidth) {
            $nh = (int) round($h * $maxWidth / $w);
            $dst = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
            [$w, $h] = [$maxWidth, $nh];
        } else {
            imagepalettetotruecolor($src);
            imagealphablending($src, false);
            imagesavealpha($src, true);
        }
        $name = $base . '.webp';
        imagewebp($src, "$abs/$name", 82);
        imagedestroy($src);
        return ['path' => "$dir/$name", 'width' => $w, 'height' => $h];
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
