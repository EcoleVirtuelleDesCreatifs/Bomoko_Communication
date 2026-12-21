<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('newsletter:send-due --limit=100')->everyMinute()->withoutOverlapping(30);
Schedule::call(fn () => DB::table('article_view_fingerprints')
    ->where('day', '<', now()->subDays(60)->toDateString())->delete())
    ->daily()->name('prune-view-fingerprints')->withoutOverlapping();
// Variantes WebP / og:image des articles qui n'en ont pas encore (archive traitée par lots, récents d'abord)
Schedule::command('images:variants --limit=200')->everyTenMinutes()->withoutOverlapping(30);
