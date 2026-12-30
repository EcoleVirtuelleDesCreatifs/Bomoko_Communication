<?php

use App\Models\Setting;
use App\Models\Tender;
use App\Support\Veille\Config;
use App\Support\Veille\Directory;
use App\Support\Veille\Countries;
use App\Support\Veille\Issuer;
use App\Support\Veille\Runner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Annuaire des émetteurs, rappel des offres retenues, interfaces officielles du Rwanda et de la Tanzanie, mots portugais. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tender_buyers', function (Blueprint $table) {
            $table->id();
            $table->char('key', 40)->unique();
            $table->string('name', 255);
            $table->string('country', 3)->nullable()->index();
            $table->string('kind', 15)->index();
            $table->unsignedInteger('notices')->default(0);
            $table->timestamp('last_notice_at')->nullable();
            $table->timestamps();
        });
        Schema::table('tenders', fn (Blueprint $table) => $table->timestamp('reminded_at')->nullable());
        Tender::with('source')->whereNotNull('buyer')->where('kind', 'notice')->chunkById(300, fn ($rows) => $rows->each(fn ($t) => Issuer::record($t->buyer, $t->country, $t->source)));

        foreach (Directory::OFFICIAL as $old => $new) {
            DB::table('tender_sources')->where('url', $old)->where('type', 'manual')->update($new + ['last_status' => null, 'last_message' => null, 'updated_at' => now()]);
        }
        // Listes déjà enregistrées dans les réglages : ajouter les mots nouveaux, sans toucher aux autres
        foreach (['keywords' => Config::KEYWORDS_MORE, 'ignored' => Config::IGNORED_MORE, 'excluded' => Config::EXCLUDED_MORE] as $key => $more) {
            $saved = Setting::where('key', 'veille_' . $key)->value('value');
            if ($saved !== null) {
                $word = fn ($l) => Countries::plain(explode('=', $l)[0]);
                $have = array_map($word, preg_split('/\R/', $saved));
                $add = array_filter(preg_split('/\R/', $more), fn ($l) => !in_array($word($l), $have, true));
                Setting::put(['veille_' . $key => trim($saved . "\n" . implode("\n", $add))]);
            }
        }
        Runner::rescore();
    }

    public function down(): void
    {
        foreach (Directory::OFFICIAL as $old => $new) {
            DB::table('tender_sources')->where('url', $new['url'])->update(['url' => $old, 'type' => 'manual']);
        }
        Schema::table('tenders', fn (Blueprint $table) => $table->dropColumn('reminded_at'));
        Schema::dropIfExists('tender_buyers');
    }
};
