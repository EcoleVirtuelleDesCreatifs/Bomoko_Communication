<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Corrections de l'audit SEO : ne remplace que les textes d'origine, jamais une saisie faite dans le tableau de bord. */
return new class extends Migration
{
    private const PAGES = [
        'agence' => ['title' => ["L'agence : mission, vision et offre", "Agence de communication panafricaine à Abidjan"], 'description' => ["BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan : notre mission, notre vision et une offre d'accompagnement modulable.", "Agence de communication panafricaine et multiculturelle basée à Abidjan : la mission de BOMOKO, sa vision et une offre d'accompagnement modulable."]],
        'expertises' => ['title' => ["Nos expertises : identité, image, influence", "Conseil en communication : nos trois expertises"], 'description' => ["Création de sens, communication à impact, production de contenus : les trois expertises de BOMOKO pour les institutions, entreprises et décideurs.", "Conseil en communication à Abidjan : création de sens, communication à impact et production de contenus pour institutions, entreprises et décideurs."]],
        'references' => ['title' => ["Références : les secteurs que nous accompagnons", "Références de l'agence de communication BOMOKO"], 'description' => ["Institutions publiques, coopération internationale, entreprises, territoires, culture et médias : les secteurs que BOMOKO accompagne en Afrique.", "Références de l'agence de communication BOMOKO : institutions publiques, coopération internationale, entreprises, territoires, culture et médias."]],
        'equipe' => ['title' => ["L'équipe : multiculturelle et engagée", "L'équipe de l'agence de communication BOMOKO"], 'description' => ["Une équipe multiculturelle aux expériences sur plusieurs continents, au service des institutions, entreprises et décideurs africains.", "L'équipe de l'agence de communication BOMOKO, à Abidjan : des profils multiculturels, une expérience sur plusieurs continents, au service de vos projets."]],
        'plan-du-site' => ['description' => ["Plan du site de BOMOKO, agence de communication à Abidjan : toutes les pages, expertises, références et analyses.", "Plan du site de BOMOKO, agence de communication à Abidjan : accès direct à toutes les pages, aux expertises, aux références et aux analyses."]],
        'expertise-creation-de-sens' => ['title' => ["Création de sens (Identité)", "Création de sens et identité de marque"]],
        'analyses' => ['description' => ["Tribunes et décryptages de BOMOKO sur les politiques publiques, la RSE, la communication de crise et le personal branding en Afrique de l'Ouest.", "Communication institutionnelle en Afrique de l'Ouest : les analyses de BOMOKO sur les politiques publiques, la RSE, la crise et le personal branding."]],
    ];

    /** Lien interne ajouté avant les sources des analyses qui n'en avaient aucun. */
    private const LINKS = [
        'radio-television-reseaux-sociaux-ou-les-africains-sinforment-vraiment' => '<p>À lire aussi : <a href="/analyses/parler-aux-territoires-la-communication-publique-au-dela-des-capitales">Parler aux territoires : la communication publique au-delà des capitales</a>. Pour bâtir votre plan médias, découvrez notre expertise <a href="/expertises/communication-a-impact">Communication à impact</a>.</p>',
        'panne-dinternet-de-mars-2024-communiquer-quand-le-canal-tombe' => '<p>À lire aussi : <a href="/analyses/crise-les-72-premieres-heures-se-preparent-bien-avant-la-crise">Crise : les 72 premières heures se préparent bien avant la crise</a>. Pour préparer votre organisation, découvrez notre expertise <a href="/expertises/communication-a-impact">Communication à impact</a>.</p>',
        'sublime-cote-divoire-ce-quune-marque-pays-doit-prouver-apres-la-can' => '<p>À lire aussi : <a href="/analyses/country-branding-un-pays-se-raconte-avant-de-se-vendre">Country branding : un pays se raconte avant de se vendre</a>. Découvrez aussi notre expertise <a href="/expertises/creation-de-sens">Création de sens</a>.</p>',
        '25-000-abonnes-ce-que-la-loi-ivoirienne-change-pour-les-voix-influentes' => '<p>Dirigeant ou personnalité publique ? Découvrez notre expertise <a href="/expertises/communication-a-impact">Communication à impact</a>, qui comprend le branding personnel.</p>',
    ];

    public function up(): void
    {
        foreach (self::PAGES as $key => $fields) {
            foreach ($fields as $column => [$old, $new]) {
                DB::table('seo_pages')->where('key', $key)->where($column, $old)->update([$column => $new, 'updated_at' => now()]);
            }
        }
        DB::table('articles')->where('seo_title', 'Nouveau site BOMOKO : démontrer plutôt que déclarer')
            ->update(['seo_title' => "Nouveau site BOMOKO, agence de communication à Abidjan", 'updated_at' => now()]);
        foreach (self::LINKS as $slug => $link) {
            $article = DB::table('articles')->where('slug', $slug)->first();
            $parts = $article ? explode('<h2>Sources</h2>', (string) $article->content) : [];
            if (count($parts) === 2 && !str_contains($article->content, '<a href="/')) {
                DB::table('articles')->where('id', $article->id)->update(['content' => $parts[0] . $link . "\n<h2>Sources</h2>" . $parts[1], 'updated_at' => now()]);
            }
        }
        Cache::forget('seo.sitemap');
    }

    public function down(): void
    {
        // Textes éditoriaux : rien à annuler, ils se modifient dans le tableau de bord.
    }
};
