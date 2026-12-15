<?php

namespace App\Console\Commands;

use App\Support\ResponsiveImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('images:optimize {--force : Regénère toutes les variantes}')]
#[Description('Génère les variantes responsives (webp/jpg/png) des images du site')]
class OptimizeImages extends Command
{
    private const IMAGES = [
        'logo/logo.png',
        'section/bg-location.jpg',
        'cercle/assiette-jardin.jpg',
        'cercle/cave.jpg',
        'cercle/chef.jpg',
        'cercle/chef-dressage.jpg',
        'cercle/cigare-chocolat.jpg',
        'cercle/degustation.jpg',
        'cercle/dressage.jpg',
        'cercle/flambe.jpg',
        'cercle/jardin-verre.jpg',
        'cercle/pavillon.jpg',
        'cercle/pergola.jpg',
        'cercle/salle.jpg',
        'cercle/salle-hero.jpg',
        'cercle/table-jardin.jpg',
        'cercle/table-partage.jpg',
        'cercle/table-piscine.jpg',
        'cercle/tapas-palme.jpg',
        'cercle/tartare-betterave.jpg',
        'cercle/verres-vin.jpg',
        'cercle/cave-cigares.jpg',
        'cercle/coin-bar.jpg',
        'cercle/jardin-claustra.jpg',
        'cercle/jardin-cocons.jpg',
        'cercle/jardin-feuillage.jpg',
        'cercle/jardin-sculpture.jpg',
        'cercle/jardin-soir.jpg',
        'cercle/pavillon-nuit.jpg',
        'cercle/piscine-jour.jpg',
        'cercle/piscine-nuit.jpg',
        'cercle/piscine-vue-haut.jpg',
        'cercle/salle-clair-obscur.jpg',
        'cercle/salle-intime.jpg',
        'cercle/salle-panorama.jpg',
        'cercle/salon-cigares.jpg',
        'cercle/salon-cigares-boiseries.jpg',
        'cercle/salon-cigares-fauteuil.jpg',
        'cercle/table-baie-vitree.jpg',
        'cercle/table-bougie-roses.jpg',
        'cercle/table-roses-large.jpg',
    ];

    private const PNG_WIDTHS = [240, 480];

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $baseDir = public_path('assets/images');
        $outDir = $baseDir.'/optimized';

        foreach (self::IMAGES as $src) {
            $source = $baseDir.'/'.$src;

            if (! is_file($source)) {
                $this->warn("Source manquante : {$src}");

                continue;
            }

            $isPng = str_ends_with(strtolower($src), '.png');
            $base = preg_replace('/\.[^.]+$/', '', $src);
            $sourceWidth = getimagesize($source)[0] ?? 0;

            $widths = array_unique(array_merge(ResponsiveImage::WIDTHS, [$sourceWidth]));

            if ($isPng) {
                $widths = array_merge($widths, self::PNG_WIDTHS);
            }

            sort($widths);

            foreach ($widths as $width) {
                if ($width > $sourceWidth) {
                    continue;
                }

                $extensions = $isPng
                    ? ($width > self::PNG_WIDTHS[1] ? ['webp'] : ['png', 'webp'])
                    : ['webp', 'jpg'];

                foreach ($extensions as $ext) {
                    $relative = "{$base}-{$width}.{$ext}";
                    $target = "{$outDir}/{$relative}";

                    if (! $force && file_exists($target) && filemtime($target) >= filemtime($source)) {
                        continue;
                    }

                    if ($this->resize($source, $target, $width, $ext)) {
                        $this->line("  + {$relative}");
                    }
                }
            }
        }

        $this->info('Variantes générées dans public/assets/images/optimized/');

        return self::SUCCESS;
    }

    private function resize(string $source, string $target, int $width, string $ext): bool
    {
        $image = match (strtolower(pathinfo($source, PATHINFO_EXTENSION))) {
            'png' => imagecreatefrompng($source),
            default => imagecreatefromjpeg($source),
        };

        if (! $image) {
            $this->error("Lecture impossible : {$source}");

            return false;
        }

        $scaled = imagescale($image, $width);
        imagedestroy($image);

        if (! $scaled) {
            $this->error("Redimensionnement impossible : {$source}");

            return false;
        }

        $dir = dirname($target);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $result = match ($ext) {
            'webp' => imagewebp($scaled, $target, 78),
            'png' => $this->savePng($scaled, $target),
            default => imagejpeg($scaled, $target, 80),
        };

        imagedestroy($scaled);

        return $result;
    }

    private function savePng(\GdImage $image, string $target): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return imagepng($image, $target);
    }
}
