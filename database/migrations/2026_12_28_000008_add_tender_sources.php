<?php

use App\Support\Veille\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Sources vérifiées le 28 décembre 2026, ajoutées aux installations existantes. */
return new class extends Migration
{
    private const HOSTS = ['dgcmp.gov.gn', 'luxdev.lu', 'www.comesa.int', 'tenders.wahooas.org', 'www.eac.int', 'www.giz.de', 'nppa.gov.sl',
        'www.uemoa.int', 'www.ecowas.int', 'au.int', 'www.sadc.int', 'www.eeas.europa.eu', 'www.francophonie.org', 'www.ungm.org', 'egpuganda.go.ug', 'tenders.go.ke', 'tenders.ppa.gov.gh'];

    public function up(): void
    {
        $position = (int) DB::table('tender_sources')->max('position');
        foreach (Config::SOURCES as $s) {
            if (in_array(parse_url($s['url'], PHP_URL_HOST), self::HOSTS, true) && !DB::table('tender_sources')->where('url', $s['url'])->exists()) {
                DB::table('tender_sources')->insert($s + ['country' => null, 'link_pattern' => null, 'note' => null, 'is_active' => true, 'position' => ++$position, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        // BOAD : la liste n'existe que dans un navigateur
        $boad = collect(Config::SOURCES)->firstWhere('name', 'BOAD');
        DB::table('tender_sources')->where('url', $boad['url'])->where('type', 'page')->update(['type' => 'manual', 'note' => $boad['note'], 'last_status' => null, 'last_message' => null]);
    }

    public function down(): void
    {
        foreach (self::HOSTS as $host) {
            DB::table('tender_sources')->where('url', 'like', "https://{$host}/%")->delete();
        }
    }
};
