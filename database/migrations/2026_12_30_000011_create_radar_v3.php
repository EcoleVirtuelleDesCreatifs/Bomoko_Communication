<?php

use App\Models\Setting;
use App\Models\Tender;
use App\Support\Veille\Catalogue;
use App\Support\Veille\Config;
use App\Support\Veille\Countries;
use App\Support\Veille\Notice;
use App\Support\Veille\Runner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Radar V3 : catalogue d'expertises, publications, historique, qualification, candidatures, référentiel et journal d'envoi. */
return new class extends Migration
{
    private const TENDER = ['type', 'candidate', 'relevance', 'services', 'evidence', 'locked', 'official', 'deadline_time', 'budget', 'currency', 'lots', 'eligibility', 'merged_into'];
    private const SOURCE = ['family', 'language', 'priority', 'terms'];

    public function up(): void
    {
        Schema::create('radar_services', function (Blueprint $table) {
            $table->id();
            $table->string('family', 80)->index();
            $table->string('name', 160);
            $table->string('status', 10)->default('pending')->index();      // pending | direct | partner | off
            $table->unsignedTinyInteger('priority')->default(5);            // priorité interne, sur 10
            $table->text('terms');
            $table->string('codes', 190)->nullable();                       // débuts de codes CPV ou UNSPSC
            $table->text('references')->nullable();                         // réalisations vérifiables de BOMOKO
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::table('tenders', function (Blueprint $table) {
            $table->string('type', 12)->default('other')->index();
            $table->string('candidate', 12)->nullable();                    // individual : réservé aux personnes
            $table->string('relevance', 10)->default('off')->index();       // direct | partial | partner | verify | off
            $table->json('services')->nullable();
            $table->string('evidence', 400)->nullable();
            $table->boolean('locked')->default(false);                      // classement choisi par une personne
            $table->string('official', 12)->nullable()->index();            // suspended | cancelled | awarded | relaunched ; vide : déduit des dates
            $table->string('deadline_time', 5)->nullable();
            $table->decimal('budget', 18, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->json('lots')->nullable();
            $table->string('eligibility', 10)->default('confirm')->index(); // eligible | confirm | partner | no
            $table->unsignedBigInteger('merged_into')->nullable()->index();
        });
        Schema::create('tender_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tender_source_id')->constrained()->cascadeOnDelete();
            $table->char('hash', 40);
            $table->string('url', 1000);
            $table->string('reference', 120)->nullable();
            $table->date('deadline_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['hash', 'tender_source_id']);
        });
        Schema::create('tender_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 15)->index();                            // version | official | class | decision | stage | comment | merge
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
        Schema::create('tender_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label', 190);
            $table->boolean('required')->default(true);
            $table->boolean('partner_ok')->default(false);                  // un partenaire autorisé peut remplir cette condition
            $table->string('state', 8)->default('unknown');                 // yes | no | unknown | na
            $table->text('evidence')->nullable();
            $table->date('due_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tender_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 12)->default('analyse')->index();
            $table->unsignedTinyInteger('feasibility')->nullable();         // de 0 à 4 ; vide : pas encore évalué
            $table->unsignedTinyInteger('potential')->nullable();
            $table->unsignedTinyInteger('partners')->nullable();
            $table->decimal('cost', 18, 2)->nullable();
            $table->decimal('revenue', 18, 2)->nullable();
            $table->decimal('margin', 5, 2)->nullable();
            $table->string('decision', 12)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->date('submitted_at')->nullable();
            $table->decimal('submitted_amount', 18, 2)->nullable();
            $table->string('proof', 500)->nullable();
            $table->date('result_at')->nullable();
            $table->decimal('awarded_amount', 18, 2)->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
        });
        Schema::create('tender_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 190);
            $table->date('due_at')->nullable()->index();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });
        Schema::create('radar_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 15)->index();
            $table->string('title', 190);
            $table->string('version', 40)->nullable();
            $table->string('status', 12)->nullable();                       // inscriptions chez un acheteur
            $table->boolean('confidential')->default(true);
            $table->date('expires_at')->nullable()->index();
            $table->string('countries', 190)->nullable();
            $table->string('url', 500)->nullable();
            $table->text('note')->nullable();
            $table->string('path', 300)->nullable();
            $table->string('filename', 190)->nullable();
            $table->timestamps();
        });
        Schema::create('radar_asset_tender', function (Blueprint $table) {
            $table->foreignId('radar_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tender_id')->constrained()->cascadeOnDelete();
            $table->primary(['radar_asset_id', 'tender_id']);
        });
        Schema::create('radar_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('key', 190)->unique();                           // événement | objet | version | destinataire : jamais deux envois
            $table->string('event', 15)->index();
            $table->foreignId('tender_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('recipient', 160);
            $table->string('status', 8)->default('pending')->index();       // pending | sent | failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 250)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tender_source_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_source_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10);
            $table->unsignedInteger('found')->default(0);
            $table->unsignedInteger('created')->default(0);
            $table->boolean('full')->default(true);                         // lecture complète, comparable aux précédentes
            $table->unsignedInteger('ms')->default(0);
            $table->string('message', 250)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
        Schema::table('tender_sources', function (Blueprint $table) {
            $table->string('family', 12)->nullable();
            $table->string('language', 40)->nullable();
            $table->unsignedTinyInteger('priority')->default(2);            // 1 stratégique | 2 ordinaire | 3 basse
            $table->string('terms', 255)->nullable();                       // conditions d'accès et de réutilisation
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('radar_role', 14)->nullable();
            $table->json('radar_views')->nullable();
        });

        $this->fill();
    }

    /** Reprise de l'existant : rien n'est perdu, rien n'est renvoyé. */
    private function fill(): void
    {
        DB::table('users')->where('role', 'editor')->update(['radar_role' => 'veille']);       // mêmes droits qu'avant : consulter et trier
        DB::table('radar_services')->insert(Catalogue::rows());

        // Mots-clés ajoutés à la main dans les anciens réglages
        $word = fn ($l) => Countries::plain(explode('=', $l)[0]);
        $base = array_map($word, preg_split('/\R/', Config::KEYWORDS));
        $own = array_filter(preg_split('/\R/', (string) Setting::where('key', 'veille_keywords')->value('value')), fn ($l) => $word($l) !== '' && !in_array($word($l), $base, true));
        if ($own) {
            $terms = array_map(fn ($l) => ((int) trim(explode('=', $l . '=30')[1]) >= 40 ? '' : '? ') . trim(explode('=', $l)[0]), $own);
            DB::table('radar_services')->insert(['family' => 'Mots-clés repris', 'name' => 'Vos anciens mots-clés', 'status' => 'pending', 'priority' => 5, 'terms' => implode("\n", $terms), 'position' => 999, 'created_at' => now(), 'updated_at' => now()]);
        }

        DB::table('tender_sources')->insert(['name' => 'Ajout manuel', 'type' => 'internal', 'url' => 'https://bomoko-africa.com/', 'kind' => 'notice', 'is_active' => false, 'position' => 9999, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tender_sources')->whereIn('type', ['worldbank', 'undp', 'ted'])->update(['priority' => 1, 'family' => 'bailleur']);
        DB::table('tender_sources')->where('url', 'like', '%marchespublics.ci%')->update(['priority' => 1]);
        DB::table('tender_sources')->whereNull('family')->where('kind', 'news')->update(['family' => 'presse']);
        DB::table('tender_sources')->whereNull('family')->whereNotNull('country')->where('country', '!=', Countries::REGION)->update(['family' => 'national']);
        DB::table('tender_sources')->whereNull('family')->where('country', Countries::REGION)->update(['family' => 'region']);
        DB::table('tender_sources')->whereNull('family')->update(['family' => 'bailleur']);

        DB::table('tenders')->orderBy('id')->chunkById(300, function ($rows) {
            foreach ($rows as $t) {
                DB::table('tenders')->where('id', $t->id)->update(['type' => Notice::type($t->title, $t->category), 'candidate' => $c = Notice::candidate($t->title, $t->summary), 'eligibility' => $c ? 'no' : 'confirm']);
                DB::table('tender_publications')->insert(['tender_id' => $t->id, 'tender_source_id' => $t->tender_source_id, 'hash' => $t->hash, 'url' => $t->url, 'reference' => $t->reference, 'deadline_at' => $t->deadline_at, 'last_seen_at' => $t->last_seen_at, 'created_at' => $t->created_at, 'updated_at' => now()]);
                if ($t->status === 'kept') {
                    DB::table('tender_bids')->insert(['tender_id' => $t->id, 'stage' => 'analyse', 'created_at' => now(), 'updated_at' => now()]);
                }
                if ($t->reminded_at && $t->deadline_at) {
                    foreach (Config::emails() as $to) {
                        DB::table('radar_notifications')->insertOrIgnore(['key' => "remind|{$t->id}|" . substr($t->deadline_at, 0, 10) . "|3|{$to}", 'event' => 'remind', 'tender_id' => $t->id, 'recipient' => $to, 'status' => 'sent', 'attempts' => 1, 'sent_at' => $t->reminded_at, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }
        });
        Runner::rescore();
    }

    public function down(): void
    {
        DB::table('tenders')->where('kind', 'forecast')->delete();
        DB::table('tender_sources')->where('type', 'internal')->delete();
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['radar_role', 'radar_views']));
        Schema::table('tender_sources', fn (Blueprint $table) => $table->dropColumn(self::SOURCE));
        foreach (['tender_source_checks', 'radar_notifications', 'radar_asset_tender', 'radar_assets', 'tender_tasks', 'tender_bids', 'tender_checks', 'tender_events', 'tender_publications', 'radar_services'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('tenders', function (Blueprint $table) {
            foreach (['type', 'relevance', 'official', 'eligibility', 'merged_into'] as $c) {
                $table->dropIndex([$c]);
            }
            $table->dropColumn(self::TENDER);
        });
    }
};
