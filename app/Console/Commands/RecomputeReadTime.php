<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Support\ArticleSeo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecomputeReadTime extends Command
{
    protected $signature = 'articles:read-time {--apply : Enregistrer les nouvelles valeurs}';

    protected $description = 'Recalcule le temps de lecture (mots du texte seul ÷ 230) sans modifier le contenu ni les dates';

    public function handle(): int
    {
        $changed = 0;
        $examples = [];
        Article::select('id', 'slug', 'body', 'read_time')->orderBy('id')->chunkById(500, function ($articles) use (&$changed, &$examples) {
            foreach ($articles as $a) {
                $minutes = ArticleSeo::readTime($a->body);
                if ((int) $a->read_time === $minutes) {
                    continue;
                }
                $changed++;
                if (count($examples) < 10) {
                    $examples[] = [$a->slug, $a->read_time, $minutes];
                }
                if ($this->option('apply')) {
                    DB::table('articles')->where('id', $a->id)->update(['read_time' => $minutes]);
                }
            }
        });
        if ($examples) {
            $this->table(['Article', 'Avant (min)', 'Après (min)'], $examples);
        }
        $this->info($changed.' article(s) '.($this->option('apply') ? 'corrigé(s).' : 'à corriger. Relancez avec --apply pour enregistrer.'));

        return self::SUCCESS;
    }
}
