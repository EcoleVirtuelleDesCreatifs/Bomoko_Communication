<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Audit SEO 12/2026 : titre SEO distinct du H1, vraie date de modification éditoriale
    // (lastmod, dateModified) et dimensions/variantes de l'image principale.
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('seo_title', 120)->nullable()->after('title');
            $table->timestamp('content_updated_at')->nullable()->after('published_at');
            $table->json('image_meta')->nullable()->after('image_path');
            $table->index('author_name');
        });

        // updated_at a été modifié en masse (import, renommages de slugs) : ces journées-là ne
        // sont pas des modifications éditoriales. Une journée de plus de 200 mises à jour est
        // considérée comme un traitement en masse et remplacée par la date de publication.
        $bulkDays = DB::table('articles')->whereNotNull('updated_at')
            ->selectRaw('DATE(updated_at) as d, COUNT(*) as n')->groupByRaw('DATE(updated_at)')
            ->havingRaw('COUNT(*) > 200')->pluck('d')->map(fn ($d) => (string) $d)->all();

        DB::table('articles')->select('id', 'published_at', 'updated_at')->orderBy('id')
            ->chunkById(1000, function ($rows) use ($bulkDays) {
                foreach ($rows as $r) {
                    $published = $r->published_at;
                    $updated = $r->updated_at;
                    $real = (! $updated || in_array(substr((string) $updated, 0, 10), $bulkDays, true)) ? $published
                        : (($published && $published > $updated) ? $published : $updated);
                    DB::table('articles')->where('id', $r->id)->update(['content_updated_at' => $real]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['author_name']);
            $table->dropColumn(['seo_title', 'content_updated_at', 'image_meta']);
        });
    }
};
