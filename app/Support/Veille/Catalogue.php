<?php

namespace App\Support\Veille;

use App\Models\RadarService;

/**
 * Catalogue des expertises proposées au départ (cahier des charges V3, section 4).
 * Rien n'est réputé maîtrisé : chaque prestation reste « à valider » jusqu'à la décision de BOMOKO.
 * Termes : un par ligne ; « ? » devant un mot trop général pour suffire à lui seul.
 */
class Catalogue
{
    public const STATUSES = ['pending' => 'À valider', 'direct' => 'Expertise directe', 'partner' => 'Avec un partenaire', 'off' => 'Hors catalogue'];

    /** famille => [prestation => termes séparés par des virgules] */
    public const SERVICES = [
        'Communication stratégique et institutionnelle' => [
            'Stratégie et plan de communication' => 'stratégie de communication, plan de communication, conseil en communication, agence de communication, cabinet de communication, agence conseil en communication, communication strategy, communications strategy, communication plan, communication agency, communications agency, communication firm, estratégia de comunicação, plano de comunicação, agência de comunicação, estrategia de comunicación, plan de comunicación, agencia de comunicación, استراتيجية الاتصال, ? communication, ? communications, ? comunicação, ? comunicación',
            'Communication institutionnelle et publique' => 'communication institutionnelle, communication publique, communication corporate, communication externe, communication interne, communication politique, appui à la communication, services de communication, prestation de communication, communication services, communications services, corporate communication, institutional communication, communication support, serviços de comunicação, comunicação institucional, comunicação e imagem, servicios de comunicación',
            'Communication de crise' => 'communication de crise, communication sur les risques, crisis communication, risk communication, comunicação de crise',
            'Visibilité de projets' => 'plan de visibilité, visibilité du projet, visibilité du programme, communication et visibilité, communication et de visibilité, visibility services, communication and visibility, visibility plan, comunicação e visibilidade, ? visibilité, ? visibility',
        ],
        'Marketing et publicité' => [
            'Stratégie marketing' => 'stratégie marketing, plan marketing, marketing territorial, marketing services, marketing strategy, estratégia de marketing, ? marketing',
            'Campagnes et publicité' => 'campagne de communication, campagne publicitaire, campagne média, spots publicitaires, agence de publicité, régie publicitaire, communication campaign, advertising campaign, media campaign, advertising agency, advertising services, campanha de comunicação, campanha publicitária, serviços de publicidade, campaña de comunicación, ? publicité, ? publicidade, ? advertising',
            'Marque et image' => 'branding, image de marque, plateforme de marque, brand strategy, rebranding, dress code des agences',
            'Achat et plan média' => 'achat d\'espace, achat média, plan média, media buying, media planning, media services, media placement, ? médias',
        ],
        'Communication digitale' => [
            'Community management et réseaux sociaux' => 'community management, gestion des réseaux sociaux, animation des réseaux sociaux, communication digitale, communication numérique, digital communication, social media management, gestão de redes sociais, ? réseaux sociaux, ? social media, ? redes sociais',
            'Création de contenus' => 'création de contenus, production de contenus, content creation, content production, produção de conteúdos, creative agency, ? contenus numériques',
            'Influence, SEO et campagnes digitales' => 'marketing digital, marketing d\'influence, référencement naturel, référencement web, réputation numérique, digital marketing, influencer marketing, search engine optimization, digital campaign',
            'Sites institutionnels' => 'refonte du site web, conception du site web, création du site web, refonte du site internet, conception du site internet, création d\'un site web, création d\'un site internet, website design, website redesign, website development, desenvolvimento do website, ? site web, ? site internet, ? website',
        ],
        'Design et édition' => [
            'Identité visuelle et charte graphique' => 'identité visuelle, charte graphique, création de logo, visual identity, brand identity, corporate identity, identidade visual, identidad visual, ? logo',
            'Infographie et conception graphique' => 'infographie, conception graphique, design graphique, graphic design, diseño gráfico, ? illustration, ? mise en page',
            'Rapports, brochures et catalogues' => 'rapport annuel et mise en page, conception de brochures, plaquette institutionnelle, conception et impression, design and printing, layout and printing, production of publications, ? brochures, ? catalogue, ? publications',
        ],
        'Audiovisuel' => [
            'Films, spots et documentaires' => 'film institutionnel, film documentaire, production audiovisuelle, réalisation de films, production de vidéos, production vidéo, capsules vidéo, video production, documentary film, audiovisual production, audio visual production, produção audiovisual, produção de vídeo, producción audiovisual, ? vidéo, ? video, ? documentaire, ? audiovisuel, ? audio visual',
            'Radio, télévision et podcasts' => 'production radio, émission radio, émissions radio, émission télévisée, spots radio, radio spots, tv spots, production of radio, radio programme production, podcast, publicidade na radio, ? radio, ? television',
            'Photographie' => 'couverture photographique, reportage photo, services de photographie, photography services, serviços de fotografia, ? photographie, ? photography',
            'Motion design et animation' => 'motion design, film d\'animation, animated video, ? animation vidéo',
        ],
        'Relations publiques et médias' => [
            'Relations presse et relations publiques' => 'relations presse, relations publiques, relations médias, attaché de presse, conférence de presse, public relations, media relations, press relations, relações públicas, assessoria de imprensa, relaciones públicas',
            'Media training' => 'media training, formation des porte paroles, formation des portes paroles, formation des journalistes, training of journalists',
            'Veille et monitoring médiatique' => 'revue de presse, veille médiatique, monitoring des médias, media monitoring, press review, monitoria de media',
        ],
        'Événementiel' => [
            'Organisation d\'événements' => 'organisation d\'événements, organisation de l\'événement, agence événementielle, organisation de la cérémonie, organisation du forum, organisation du salon, event management, event organisation, events management, organização de eventos, organización de eventos, ? événementiel, ? forum, ? cérémonie, ? conference',
            'Stands et scénographie' => 'scénographie, conception de stands, conception de stand, exhibition stand, stand design, ? stand, ? exposition',
            'Couverture événementielle' => 'couverture médiatique, couverture événementielle, media coverage, event coverage',
        ],
        'Communication sociale et de développement' => [
            'Sensibilisation et mobilisation' => 'campagne de sensibilisation, activités de sensibilisation, mobilisation communautaire, mobilisation sociale, awareness campaign, public awareness, awareness raising, community mobilization, community mobilisation, social mobilization, campanha de sensibilização, campaña de sensibilización, ? sensibilisation, ? sensibilização, ? awareness, ? outreach',
            'Changement social et comportemental' => 'changement de comportement, changement social et comportemental, communication pour le développement, information éducation communication, information éducation et communication, behaviour change communication, behavior change communication, social and behaviour change, social and behavior change, sbcc, communication for development, mudança de comportamento, ? plaidoyer, ? advocacy, ? behaviour change',
            'Communication santé, humanitaire et environnement' => 'communication sanitaire, communication santé, communication humanitaire, communication environnementale, health communication, knowledge management and communication',
        ],
        'Impression et production publicitaire' => [
            'Supports de visibilité et affichage' => 'supports de communication, supports de visibilité, matériel de visibilité, outils de communication, panneaux publicitaires, affichage publicitaire, communication materials, visibility materials, visibility items, billboards, materiais de visibilidade, materiais de comunicação, ? affichage, ? banderoles',
            'Impression et objets promotionnels' => 'objets promotionnels, objets publicitaires, gadgets publicitaires, promotional items, promotional materials, branded items, supports imprimés, ? impression, ? printing',
            'Signalétique' => 'signalétique, enseignes, signage, ? panneaux',
        ],
        'Études, conseil et formation' => [
            'Audit et études de communication' => 'audit de communication, audit de la communication, étude d\'audience, étude de notoriété, étude de perception, enquête de perception, évaluation de la campagne, évaluation des campagnes, audience survey, perception survey, communication audit, media survey',
            'Formation en communication et digital' => 'formation en communication, formation en marketing, formation au digital, formation en community management, communication training, communications training, training in communication, formação em comunicação',
        ],
    ];

    /** Lignes à insérer au premier démarrage. */
    public static function rows(): array
    {
        $rows = [];
        foreach (self::SERVICES as $family => $services) {
            foreach ($services as $name => $terms) {
                $rows[] = ['family' => $family, 'name' => $name, 'status' => 'pending', 'priority' => 5, 'terms' => implode("\n", array_map('trim', explode(',', $terms))), 'position' => count($rows) + 1, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        return $rows;
    }

    public static function pending(): int
    {
        return RadarService::where('status', 'pending')->count();
    }

    /** Au moins une expertise confirmée : sans elle, aucune alerte ne part. */
    public static function ready(): bool
    {
        return RadarService::whereIn('status', ['direct', 'partner'])->exists();
    }
}
