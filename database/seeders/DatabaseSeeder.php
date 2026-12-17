<?php

namespace Database\Seeders;

use App\Http\Controllers\Site\PageController;
use App\Models\Article;
use App\Models\Category;
use App\Models\Client;
use App\Models\Sector;
use App\Models\SeoPage;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Contenus de départ, repris de la maquette v5 et de la plaquette commerciale BOMOKO 2025.
 * Relançable sans doublons : php artisan db:seed
 */
class DatabaseSeeder extends Seeder
{
    /** Titre et description Google des rubriques. */
    private const CATEGORY_SEO = ['politiques-publiques'=>['Communication publique : analyses et méthodes',"Communication publique en Afrique : comment expliquer une réforme, toucher les territoires et choisir ses médias. Analyses et méthodes de BOMOKO."],
        'rse'=>['Communication RSE en Afrique : nos analyses',"Communication RSE en Afrique de l'Ouest : montrer, mesurer et raconter un engagement crédible. Les analyses de BOMOKO pour les entreprises."],
        'communication-de-crise'=>['Communication de crise : analyses et méthodes',"Communication de crise en Afrique : préparer sa cellule, réagir dans les premières heures, gérer rumeurs et pannes. Méthodes et retours d'expérience."],
        'country-branding'=>['Country branding en Afrique : nos analyses',"Country branding et marque pays en Afrique : récit national, tourisme, attractivité et investissement. Les décryptages de BOMOKO, à Abidjan."],
        'personal-branding'=>['Personal branding des dirigeants : analyses',"Personal branding des dirigeants et des personnalités publiques en Afrique : image, prise de parole en ligne, influence et responsabilité."],
        'vie-de-l-agence'=>["Vie de l'agence BOMOKO à Abidjan","Actualités de BOMOKO, agence de communication à Abidjan : les projets, les coulisses et les choix qui guident notre travail au quotidien."]];

    public function run(): void
    {
        $this->admin();
        $this->seoPages();
        $this->references();
        $this->team();
        $this->articles();
    }

    private function admin(): void
    {
        $email = env('ADMIN_EMAIL', 'bilebossombra@bomoko-africa.com');
        if (User::where('email', $email)->exists()) {
            return;
        }
        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        User::create(['name' => env('ADMIN_NAME', 'Bilé Bossombra'), 'email' => $email, 'password' => $password, 'role' => 'admin', 'is_active' => true]);
        $this->command?->warn("Compte administrateur : {$email} / {$password}  (à changer après la première connexion)");
    }

    private function seoPages(): void
    {
        $paths = ['home' => '/', 'agence' => '/agence', 'expertises' => '/expertises', 'references' => '/references', 'equipe' => '/equipe',
            'contact' => '/contact', 'mentions-legales' => '/mentions-legales', 'confidentialite' => '/confidentialite', 'plan-du-site' => '/plan-du-site'];
        $labels = ['home' => 'Accueil', 'agence' => "L'agence", 'expertises' => 'Expertises', 'references' => 'Références', 'equipe' => 'Équipe',
            'contact' => 'Contact', 'mentions-legales' => 'Mentions légales', 'confidentialite' => 'Politique de confidentialité', 'plan-du-site' => 'Plan du site'];
        $kw = ['home' => 'agence de communication Abidjan', 'agence' => 'agence de communication panafricaine', 'expertises' => 'conseil en communication',
            'references' => 'références agence de communication', 'equipe' => 'équipe agence de communication', 'contact' => 'agence de communication Abidjan'];
        $prio = ['home' => [1.0, 'weekly'], 'mentions-legales' => [0.2, 'yearly'], 'confidentialite' => [0.2, 'yearly'], 'plan-du-site' => [0.3, 'monthly'], 'contact' => [0.7, 'yearly']];

        foreach (PageController::PAGES as $key => [, $title, $desc]) {
            SeoPage::firstOrCreate(['key' => $key], [
                'label' => $labels[$key], 'path' => $paths[$key], 'title' => $title, 'description' => $desc,
                'focus_keyword' => $kw[$key] ?? null, 'noindex' => false,
                'sitemap_priority' => $prio[$key][0] ?? 0.8, 'changefreq' => $prio[$key][1] ?? 'monthly',
            ]);
        }
        foreach (PageController::EXPERTISES as $slug => [$title, $desc, $name]) {
            SeoPage::firstOrCreate(['key' => 'expertise-' . $slug], [
                'label' => 'Expertise · ' . $name, 'path' => '/expertises/' . $slug, 'title' => $title, 'description' => $desc,
                'focus_keyword' => Str::lower($name), 'sitemap_priority' => 0.9, 'changefreq' => 'monthly',
            ]);
        }
        SeoPage::firstOrCreate(['key' => 'analyses'], [
            'label' => 'Analyses (liste)', 'path' => '/analyses', 'title' => 'Analyses : la communication institutionnelle',
            'description' => "Tribunes et décryptages de BOMOKO sur les politiques publiques, la RSE, la communication de crise et le personal branding en Afrique de l'Ouest.",
            'focus_keyword' => 'communication institutionnelle', 'sitemap_priority' => 0.8, 'changefreq' => 'weekly',
        ]);
    }

    private function references(): void
    {
        $sectors = [
            ['public', 'Institutions publiques'], ['territoires', 'Attractivité des territoires'], ['cooperation', 'Coopération & développement'],
            ['entreprises', 'Entreprises'], ['culture', 'Sport, culture & médias'],
        ];
        foreach ($sectors as $i => [$slug, $name]) {
            Sector::firstOrCreate(['slug' => $slug], ['name' => $name, 'position' => $i + 1]);
        }
        $ids = Sector::pluck('id', 'slug');
        $clients = [
            ['public', 'ministere-commerce-ci', 'Ministère en charge du Commerce', "Côte d'Ivoire"],
            ['public', 'douanes-ivoiriennes', 'Douanes ivoiriennes', "Côte d'Ivoire"],
            ['public', 'ministere-commerce-exterieur-rdc', 'Ministère du Commerce extérieur', 'RD Congo'],
            ['public', 'dgda-rdc', 'Direction générale des Douanes et Accises', 'RD Congo'],
            ['public', 'occ-rdc', 'Office congolais de contrôle', 'RD Congo'],
            ['public', 'dge', "Direction générale de l'Énergie", ''],
            ['territoires', 'explorez-la-rdc', "Explorez la RDC, cœur de l'Afrique", 'RD Congo'],
            ['territoires', 'congo-land-of-opportunities', 'Congo, Land of Opportunities', 'Congo'],
            ['cooperation', 'cooperation-allemande', 'Coopération allemande', ''],
            ['cooperation', 'expertise-france', 'Expertise France (groupe AFD)', ''],
            ['cooperation', 'water-energy-food', 'Water and Energy for Food', ''],
            ['entreprises', 'snpc-congo', 'SNPC', 'Congo'],
            ['entreprises', 'seguce-rdc', 'SEGUCE RDC', 'RD Congo'],
            ['entreprises', 'semlex-ci', "SEMLEX Côte d'Ivoire", "Côte d'Ivoire"],
            ['entreprises', 'bureau-veritas', 'Bureau Veritas', ''],
            ['entreprises', 'sangel', 'SANgel', ''],
            ['entreprises', '911-security', '911 Security', ''],
            ['culture', 'federation-guineenne-football', 'Fédération guinéenne de football', 'Guinée'],
            ['culture', 'fondation-amadou-hampate-ba', 'Fondation Amadou Hampâté Bâ', ''],
            ['culture', 'afriquinfos', 'Afriquinfos', ''],
            ['culture', 'africa24', 'Africa24', ''],
        ];
        foreach ($clients as $i => [$sec, $file, $name, $country]) {
            $logo = "assets/img/clients/{$file}.webp";
            $size = @getimagesize(public_path($logo)) ?: [null, null];
            Client::firstOrCreate(['name' => $name], [
                'sector_id' => $ids[$sec], 'country' => $country ?: null, 'logo' => $logo,
                'logo_width' => $size[0], 'logo_height' => $size[1], 'on_home' => true, 'is_active' => true, 'position' => $i + 1,
            ]);
        }
    }

    private function team(): void
    {
        if (TeamMember::exists()) {
            return;
        }
        foreach (['Direction', 'Conseil & stratégie', 'Contenus & influence'] as $i => $role) {
            TeamMember::create(['name' => '[Prénom Nom]', 'role' => $role, 'bio' => '[Parcours en deux ou trois phrases : expériences, institutions accompagnées, pays.]', 'position' => $i + 1, 'is_active' => true]);
        }
    }

    private function articles(): void
    {
        $cats = [
            ['politiques-publiques', 'Politiques publiques', "Communication des réformes, des politiques publiques et des institutions : nos décryptages."],
            ['rse', 'RSE', "Responsabilité sociétale des entreprises : comment montrer, mesurer et raconter un engagement crédible."],
            ['communication-de-crise', 'Communication de crise', "Préparer, gérer et sortir d'une crise de réputation : méthodes et retours d'expérience."],
            ['country-branding', 'Country branding', "Attractivité des pays et des territoires africains : marque pays, récit national, diplomatie économique."],
            ['personal-branding', 'Personal branding', "Image et prise de parole des dirigeants et des personnalités publiques."],
            ['vie-de-l-agence', "Vie de l'agence", "Actualités de BOMOKO : projets, équipe et coulisses."],
        ];
        foreach ($cats as $i => [$slug, $name, $desc]) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $desc, 'position' => $i + 1,
                'seo_title' => self::CATEGORY_SEO[$slug][0] ?? null, 'seo_description' => self::CATEGORY_SEO[$slug][1] ?? null]);
        }
        $catIds = Category::pluck('id', 'slug');
        $admin = User::where('role', 'admin')->first();
        foreach (require __DIR__ . '/data/articles.php' as $a) {
            if (Article::where('title', $a['title'])->exists()) {
                continue;
            }
            Article::create([
                'category_id' => $catIds[$a['category']] ?? null, 'user_id' => $admin?->id,
                'title' => $a['title'], 'subtitle' => $a['subtitle'], 'excerpt' => $a['excerpt'], 'content' => trim($a['content']),
                'cover_image' => $a['img'], 'cover_alt' => $a['alt'], 'author_name' => 'La rédaction BOMOKO', 'tags' => $a['tags'],
                'status' => 'published', 'published_at' => $a['date'], 'is_featured' => $a['featured'] ?? false,
                'seo_title' => $a['seo_title'], 'seo_description' => $a['seo_description'], 'focus_keyword' => $a['focus_keyword'],
            ]);
        }
    }
}
