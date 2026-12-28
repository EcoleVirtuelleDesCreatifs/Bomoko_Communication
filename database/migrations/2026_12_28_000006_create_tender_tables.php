<?php

use App\Support\Veille\Config;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Veille des appels d'offres : sources, avis trouvés et historique des passages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tender_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20)->default('page');
            $table->string('url', 500);
            $table->string('country', 3)->nullable();           // pays de tous les avis de la source ; vide : lu dans chaque avis
            $table->string('link_pattern', 190)->nullable();    // partie d'adresse commune aux avis (facultatif)
            $table->string('note', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 10)->nullable();      // ok | empty | error
            $table->string('last_message', 255)->nullable();
            $table->unsignedInteger('last_count')->default(0);
            $table->timestamps();
        });
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_source_id')->constrained()->cascadeOnDelete();
            $table->char('hash', 40)->unique();
            $table->text('title');
            $table->string('reference', 120)->nullable();
            $table->string('buyer', 255)->nullable();
            $table->string('country', 3)->nullable()->index();
            $table->string('category', 120)->nullable();
            $table->text('summary')->nullable();
            $table->string('url', 1000);
            $table->date('published_at')->nullable();
            $table->date('deadline_at')->nullable()->index();
            $table->unsignedTinyInteger('score')->default(0)->index();
            $table->json('matched')->nullable();
            $table->string('status', 12)->default('new')->index();   // new | kept | dismissed
            $table->timestamp('emailed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tender_runs', function (Blueprint $table) {
            $table->id();
            $table->string('trigger', 10);                      // auto | manual
            $table->json('pending');                            // sources restant à lire
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('found')->default(0);
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedInteger('sent')->nullable();        // avis envoyés par e-mail ; vide : pas d'envoi
            $table->string('message', 255)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
        foreach (Config::SOURCES as $i => $s) {
            DB::table('tender_sources')->insert($s + ['country' => null, 'link_pattern' => null, 'note' => null, 'is_active' => true, 'position' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tender_runs');
        Schema::dropIfExists('tenders');
        Schema::dropIfExists('tender_sources');
    }
};
