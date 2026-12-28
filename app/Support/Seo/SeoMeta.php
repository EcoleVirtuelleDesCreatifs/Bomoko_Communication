<?php

namespace App\Support\Seo;

use App\Models\SeoPage;
use Illuminate\Support\Str;

/**
 * Métadonnées SEO d'une page : titre, description, canonique, Open Graph,
 * robots, fil d'Ariane et données structurées (JSON-LD).
 */
class SeoMeta
{
    public string $title = '';
    public string $description = '';
    public ?string $canonical = null;
    public ?string $image = null;
    public string $type = 'website';
    public bool $noindex = false;
    public array $breadcrumbs = [];
    public array $schema = [];
    public ?string $publishedTime = null;
    public ?string $modifiedTime = null;
    public ?string $section = null;
    public array $tags = [];

    public static function make(string $title, string $description = ''): self
    {
        $s = new self();
        $s->title = $title;
        $s->description = $description;
        return $s;
    }

    /** Page fixe : titre et description modifiables dans le tableau de bord (SEO › Pages). */
    public static function page(string $key, string $title, string $description): self
    {
        $s = self::make($title, $description);
        if (is_file(public_path("assets/img/og/{$key}.jpg"))) {
            $s->image = asset("assets/img/og/{$key}.jpg");   // visuel de partage propre à la page (1200 × 630)
        }
        if ($p = SeoPage::for($key)) {
            $s->title = $p->title ?: $title;
            $s->description = $p->description ?: $description;
            $s->noindex = (bool) $p->noindex;
            if ($p->og_image) {
                $s->image = media_share_url($p->og_image);
            }
        }
        return $s;
    }

    public function crumbs(array $items): self
    {
        $this->breadcrumbs = $items; // [[libellé, url|null], …]
        return $this;
    }

    public function addSchema(array $schema): self
    {
        $this->schema[] = $schema;
        return $this;
    }

    public function fullTitle(): string
    {
        $suffix = trim((string) setting('title_suffix', '| BOMOKO'));
        $t = trim($this->title);
        return ($suffix && !Str::contains($t, trim($suffix, ' |–-'))) ? $t . ' ' . $suffix : $t;
    }

    public function canonicalUrl(): string
    {
        return $this->canonical ?: url()->current();
    }

    public function imageUrl(): string
    {
        return $this->image ?: media_url(setting('default_og_image', 'assets/img/og-bomoko.jpg'), 1200);
    }

    /** Toutes les données structurées de la page. */
    public function jsonLd(): array
    {
        $site = rtrim(config('app.url'), '/');
        $org = [
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => $site . '/#organisation',
            'name' => setting('site_name', 'BOMOKO'),
            'alternateName' => 'BOMOKO Communication',
            'legalName' => setting('site_name', 'BOMOKO'),
            'taxID' => setting('ncc'),
            'identifier' => array_values(array_filter([
                setting('rccm') ? ['@type' => 'PropertyValue', 'propertyID' => 'RCCM', 'value' => setting('rccm')] : null,
                setting('idu') ? ['@type' => 'PropertyValue', 'propertyID' => 'IDU', 'value' => setting('idu')] : null,
            ])),
            'url' => $site . '/',
            'logo' => asset('assets/img/logo/bomoko-logo.svg'),
            'image' => media_url(setting('default_og_image'), 1200),
            'description' => setting('site_description'),
            'email' => setting('email'),
            'telephone' => str_contains((string) setting('phone_tel'), 'X') ? null : setting('phone_tel'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => setting('address'),
                'addressLocality' => 'Abidjan',
                'addressCountry' => 'CI',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) setting('geo_lat'), 'longitude' => (float) setting('geo_lng')],
            'openingHoursSpecification' => setting('opening_hours') !== \App\Models\Setting::DEFAULTS['opening_hours'] ? null : ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '08:00', 'closes' => '18:00'],
            'areaServed' => ["Côte d'Ivoire", 'Afrique de l\'Ouest', 'Afrique centrale', 'Afrique francophone'],
            'knowsAbout' => ['Communication institutionnelle', 'Communication de crise', 'Relations presse', 'Stratégie de communication', 'Personal branding', 'Country branding', 'RSE', 'Storytelling'],
            'sameAs' => array_values(array_filter([setting('linkedin'), setting('facebook'), setting('x'), setting('instagram'), setting('youtube')])),
        ];
        $org = array_filter($org, fn ($v) => $v !== null && $v !== []);
        $graph = [$org, [
            '@type' => 'WebSite',
            '@id' => $site . '/#site',
            'url' => $site . '/',
            'name' => setting('site_name', 'BOMOKO'),
            'inLanguage' => 'fr-FR',
            'publisher' => ['@id' => $site . '/#organisation'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('analyses.index') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ]];
        if ($this->breadcrumbs) {
            $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => $site . '/']];
            foreach ($this->breadcrumbs as $i => [$label, $u]) {
                $items[] = array_filter(['@type' => 'ListItem', 'position' => $i + 2, 'name' => strip_tags($label), 'item' => $u ?: $this->canonicalUrl()]);
            }
            $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }
        foreach ($this->schema as $s) {
            $graph[] = $s;
        }
        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
