<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Client;
use App\Models\Sector;
use App\Models\TeamMember;
use App\Support\Seo\SeoMeta;

class PageController extends Controller
{
    /** Pages fixes : clé SEO => [vue, titre, description, fil d'Ariane]. */
    public const PAGES = [
        'home' => ['pages.index', 'BOMOKO, agence de communication à Abidjan', "Agence de communication à Abidjan : stratégie, communication de crise, relations presse et contenus pour institutions, bailleurs et entreprises en Afrique.", null],
        'agence' => ['pages.agence', "Agence de communication panafricaine à Abidjan", "Agence de communication panafricaine et multiculturelle basée à Abidjan : la mission de BOMOKO, sa vision, sa présence en Afrique et sa marque.", "L'agence"],
        'expertises' => ['pages.expertises', "Conseil en communication : nos trois expertises", "Conseil en communication à Abidjan : création de sens, communication à impact et production de contenu pour institutions, entreprises et décideurs.", 'Expertises'],
        'references' => ['pages.references', "Références de l'agence de communication BOMOKO", "Références de l'agence de communication BOMOKO : institutions publiques, coopération internationale, entreprises, territoires, culture et médias.", 'Références'],
        'equipe' => ['pages.equipe', "L'équipe de l'agence de communication BOMOKO", "L'équipe de l'agence de communication BOMOKO, à Abidjan : des profils multiculturels, une expérience sur plusieurs continents, au service de vos projets.", 'Équipe'],
        'contact' => ['pages.contact', 'Contact – Agence de communication à Abidjan', 'Contactez BOMOKO, agence de communication à Abidjan (2 Plateaux) : formulaire, e-mail ou rendez-vous. Décrivez votre projet, nous vous répondons rapidement.', 'Contact'],
        'mentions-legales' => ['pages.mentions-legales', 'Mentions légales', "Mentions légales du site bomoko-africa.com : identité de l'éditeur, propriété intellectuelle, responsabilité et droit applicable.", 'Mentions légales'],
        'confidentialite' => ['pages.confidentialite', 'Politique de confidentialité', "Comment BOMOKO collecte, utilise et protège vos données personnelles : formulaires, rendez-vous, newsletter, durées de conservation, cookies et droits.", 'Politique de confidentialité'],
        'plan-du-site' => ['pages.plan-du-site', 'Plan du site', "Plan du site de BOMOKO, agence de communication à Abidjan : accès direct à toutes les pages, aux expertises, aux références et aux analyses.", 'Plan du site'],
    ];

    public const EXPERTISES = [
        'creation-de-sens' => ["Création de sens et identité de marque", "Création de sens : mécénat, réformes et politiques publiques, partenariats public-privé, RSE et patrimoine. L'expertise identité de BOMOKO, à Abidjan.", 'Création de sens'],
        'communication-a-impact' => ['Communication à impact (Image)', "Communication à impact : stratégie, plans de communication, relations presse, communication de crise et campagnes, en Côte d'Ivoire et en Afrique.", 'Communication à impact'],
        'production-de-contenu' => ['Production de contenu (Influence)', "Production de contenu : rapports, tribunes, vidéos, réseaux sociaux et relations influenceurs pour faire rayonner votre organisation en Afrique.", 'Production de contenu'],
    ];

    public function home()
    {
        $seo = $this->seo('home');
        $latest = Article::published()->with('category')->latest('published_at')->take(3)->get();
        return view('pages.index', compact('seo', 'latest'));
    }

    public function show(string $key)
    {
        abort_unless(isset(self::PAGES[$key]), 404);
        $seo = $this->seo($key);
        $data = ['seo' => $seo];

        if ($key === 'references') {
            $data['clients'] = Client::active()->with('sector')->get();
            $data['sectors'] = Sector::withCount(['clients' => fn ($q) => $q->where('is_active', true)])->orderBy('position')->get();
            $data['countries'] = $data['clients']->pluck('country')->filter()->unique()->values();
        }
        if ($key === 'equipe') {
            $data['members'] = TeamMember::active()->get();
        }
        if ($key === 'plan-du-site') {
            $data['sitemapArticles'] = Article::published()->latest('published_at')->get(['id', 'title', 'slug']);
            $data['sitemapCategories'] = Category::orderBy('position')->get();
        }
        if ($key === 'contact') {
            $seo->addSchema(['@type' => 'ContactPage', 'name' => 'Contact BOMOKO', 'url' => route('contact')]);
        }
        return view(self::PAGES[$key][0], $data);
    }

    public function expertise(string $slug)
    {
        abort_unless(isset(self::EXPERTISES[$slug]), 404);
        [$title, $desc, $name] = self::EXPERTISES[$slug];
        $seo = SeoMeta::page('expertise-' . $slug, $title, $desc)
            ->crumbs([['Expertises', route('expertises')], [$name, null]])
            ->addSchema([
                '@type' => 'Service', 'name' => $name, 'serviceType' => 'Conseil en communication',
                'description' => $desc, 'url' => route('expertises.show', $slug),
                'provider' => ['@id' => rtrim(config('app.url'), '/') . '/#organisation'],
                'areaServed' => ["Côte d'Ivoire", 'Afrique francophone'],
            ]);
        return view('pages.expertise-' . $slug, compact('seo'));
    }

    private function seo(string $key): SeoMeta
    {
        [, $title, $desc, $crumb] = self::PAGES[$key];
        $seo = SeoMeta::page($key, $title, $desc);
        if ($crumb) {
            $seo->crumbs([[$crumb, null]]);
        }
        if ($key === 'home') {
            $seo->canonical = rtrim(config('app.url'), '/') . '/';
        }
        return $seo;
    }
}
