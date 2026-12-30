<?php

use App\Models\Setting;
use App\Support\Veille\Directory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Radar élargi : annuaire par pays, actualités, alertes immédiates, nouvelles tentatives sur les sites en panne. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tender_sources', function (Blueprint $table) {
            $table->string('kind', 10)->default('notice');      // notice : avis | news : actualités
            $table->string('found_url', 500)->nullable();       // page des avis trouvée à partir de l'adresse saisie
            $table->unsignedInteger('fails')->default(0);       // échecs de suite
            $table->timestamp('last_ok_at')->nullable();
        });
        Schema::table('tenders', function (Blueprint $table) {
            $table->string('kind', 10)->default('notice')->index();
            $table->timestamp('alerted_at')->nullable();
        });
        DB::table('tender_sources')->where('last_status', 'ok')->update(['last_ok_at' => DB::raw('last_run_at')]);

        $position = (int) DB::table('tender_sources')->max('position');
        foreach (Directory::SOURCES as $s) {
            if (!DB::table('tender_sources')->where('url', $s['url'])->exists()) {
                DB::table('tender_sources')->insert($s + ['country' => null, 'link_pattern' => null, 'note' => null, 'kind' => 'notice', 'is_active' => true, 'position' => ++$position, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        DB::table('tender_sources')->whereIn('url', Directory::RETRY)->where('type', 'manual')
            ->update(['type' => 'page', 'note' => 'Ne répondait pas lors de la vérification : le radar réessaie tout seul.']);

        // Ancien rythme par défaut (une fois par jour) : une fois par heure
        if (Setting::where('key', 'veille_every')->value('value') === '24') {
            Setting::put(['veille_every' => '1']);
        }
    }

    public function down(): void
    {
        DB::table('tenders')->where('kind', 'news')->delete();
        DB::table('tender_sources')->whereIn('url', array_column(Directory::SOURCES, 'url'))->delete();
        DB::table('tender_sources')->whereIn('url', Directory::RETRY)->update(['type' => 'manual']);
        Schema::table('tenders', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'alerted_at']);
        });
        Schema::table('tender_sources', fn (Blueprint $table) => $table->dropColumn(['kind', 'found_url', 'fails', 'last_ok_at']));
    }
};
