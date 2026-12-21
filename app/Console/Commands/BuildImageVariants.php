<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Support\ImageVariants;
use Illuminate\Console\Command;

class BuildImageVariants extends Command
{
    protected $signature = 'images:variants
        {--limit=500 : Nombre maximal d’articles traités par exécution}
        {--all : Inclure les articles non publiés}
        {--force : Recalculer même les variantes à jour}';

    protected $description = 'Génère les images WebP 400/800/1200 px, l’image de partage 1200×630 et les formats du schema (sans modifier les dates des articles)';

    public function handle(): int
    {
        $query = ($this->option('all') ? Article::query() : Article::published())->whereNotNull('image_path')
            ->orderByDesc('published_at');
        if (! $this->option('force')) {
            $query->where(fn ($q) => $q->whereNull('image_meta')
                ->orWhere('image_meta->v', '!=', ImageVariants::VERSION));
        }
        $limit = max(1, (int) $this->option('limit'));
        $done = $missing = 0;
        $query->limit($limit)->get(['id', 'image_path', 'image_meta'])->each(function (Article $a) use (&$done, &$missing) {
            try {
                ImageVariants::refresh($a);
                $a->image_meta ? $done++ : $missing++;
            } catch (\Throwable $e) {
                $missing++;
                $this->warn($a->image_path.' : '.$e->getMessage());
            }
        });
        $this->info($done.' image(s) traitée(s), '.$missing.' introuvable(s) ou illisible(s).');
        $this->comment('Relancez la commande jusqu’à ce qu’il ne reste plus d’image à traiter (les plus récentes passent en premier).');

        return self::SUCCESS;
    }
}
