<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Nombre de références affiché par secteur, et nouveau secteur « Campagne électorale et nationale ». */
return new class extends Migration
{
    public const COUNTS = ['public' => 10, 'territoires' => 7, 'cooperation' => 3, 'campagnes' => 10, 'entreprises' => 10, 'culture' => 4];

    public function up(): void
    {
        Schema::table('sectors', fn (Blueprint $table) => $table->unsignedInteger('displayed_count')->nullable()->after('position'));
        // Base neuve : les secteurs sont créés ensuite par le seeder
        if (DB::table('sectors')->exists() && !DB::table('sectors')->where('slug', 'campagnes')->exists()) {
            $after = (int) (DB::table('sectors')->where('slug', 'cooperation')->value('position') ?? DB::table('sectors')->max('position'));
            DB::table('sectors')->where('position', '>', $after)->increment('position');
            DB::table('sectors')->insert(['slug' => 'campagnes', 'name' => 'Campagne électorale et nationale', 'position' => $after + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (self::COUNTS as $slug => $count) {
            DB::table('sectors')->where('slug', $slug)->update(['displayed_count' => $count, 'updated_at' => now()]);
        }
        foreach (['seo.sitemap', 'site.home_clients', 'site.reference_total'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        DB::table('sectors')->where('slug', 'campagnes')->delete();
        Schema::table('sectors', fn (Blueprint $table) => $table->dropColumn('displayed_count'));
    }
};
