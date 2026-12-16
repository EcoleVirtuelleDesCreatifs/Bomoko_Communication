<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Nouvelle adresse de l'agence : ne remplace que les anciennes valeurs, jamais une saisie plus récente. */
return new class extends Migration
{
    private const CHANGES = [
        'address' => ['Immeuble Longchamp, Plateau', 'Immeuble Émeraude, 2 Plateaux'],
        'geo_lat' => ['5.3245', '5.3847'],
        'geo_lng' => ['-4.0185', '-3.9959'],
    ];

    public function up(): void
    {
        $this->apply(0, 1);
    }

    public function down(): void
    {
        $this->apply(1, 0);
    }

    private function apply(int $from, int $to): void
    {
        foreach (self::CHANGES as $key => $values) {
            DB::table('settings')->where('key', $key)->where('value', $values[$from])->update(['value' => $values[$to]]);
        }
        $labels = ['à Abidjan (Plateau)', 'à Abidjan (2 Plateaux)'];
        $page = DB::table('seo_pages')->where('key', 'contact')->first();
        if ($page && str_contains((string) $page->description, $labels[$from])) {
            DB::table('seo_pages')->where('id', $page->id)->update(['description' => str_replace($labels[$from], $labels[$to], $page->description)]);
        }
        Cache::flush();
    }
};
