<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Rendez-vous proposés par les visiteurs, et noms de services uniformes dans les descriptions Google. */
return new class extends Migration
{
    /** Ne remplace que les textes d'origine, jamais une saisie faite dans le tableau de bord. */
    private const DESCRIPTIONS = [
        'expertises' => ["Conseil en communication à Abidjan : création de sens, communication à impact et production de contenus pour institutions, entreprises et décideurs.", "Conseil en communication à Abidjan : création de sens, communication à impact et production de contenu pour institutions, entreprises et décideurs."],
        'agence' => ["Agence de communication panafricaine et multiculturelle basée à Abidjan : la mission de BOMOKO, sa vision et une offre d'accompagnement modulable.", "Agence de communication panafricaine et multiculturelle basée à Abidjan : la mission de BOMOKO, sa vision, sa présence en Afrique et sa marque."],
        'expertise-creation-de-sens' => ["Création de sens : audit d'image, positionnement, plateforme de marque, storytelling et personal branding pour institutions et dirigeants, à Abidjan.", "Création de sens : mécénat, réformes et politiques publiques, partenariats public-privé, RSE et patrimoine. L'expertise identité de BOMOKO, à Abidjan."],
        'expertise-production-de-contenu' => ["Production de contenus : rapports, tribunes, vidéos, réseaux sociaux et relations influenceurs pour faire rayonner votre organisation en Afrique.", "Production de contenu : rapports, tribunes, vidéos, réseaux sociaux et relations influenceurs pour faire rayonner votre organisation en Afrique."],
    ];

    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dateTime('meeting_at')->nullable()->after('deadline');
            $table->string('meeting_mode', 20)->nullable()->after('meeting_at');
        });
        foreach (self::DESCRIPTIONS as $key => [$old, $new]) {
            DB::table('seo_pages')->where('key', $key)->where('description', $old)->update(['description' => $new, 'updated_at' => now()]);
        }
        Cache::forget('seo.sitemap');
    }

    public function down(): void
    {
        Schema::table('contact_messages', fn (Blueprint $table) => $table->dropColumn(['meeting_at', 'meeting_mode']));
    }
};
