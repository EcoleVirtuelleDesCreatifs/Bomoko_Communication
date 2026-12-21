# Audit technique & SEO (21/12/2026) — corrections et mise en production

Audit d’origine : [`Audit_Technique_SEO_Afriquinfos_2026-12.pdf`](Audit_Technique_SEO_Afriquinfos_2026-12.pdf).

Correspondance avec le plan d’action de l’audit (p. 8). « Code » = fait dans ce dépôt ;
« Serveur » = réglage à faire sur Cloudflare / le serveur web, décrit plus bas.

| Priorité | Tâche de l’audit | État |
|---|---|---|
| P1 | Cache HTML Cloudflare + purge à la publication | Code (en-têtes, sans cookie, purge API) + **Serveur** (règle Cloudflare) |
| P1 | Images 3 largeurs WebP, srcset/sizes | Code (`images:variants`, génération à l’enregistrement, `srcset`) |
| P1 | Polices sur le site, Bootstrap allégé | Code (`resources/css/site.scss`) — CSS critique en ligne : non fait, voir « Limites » |
| P1 | Cache d’un an sur `/build/` et `/storage/medias/` | Code (`public/.htaccess`) ou **Serveur** (Nginx) |
| P1 | Pagination des rubriques en vraies URL | Code (`?page=N`, canonical, liens précédent/suivant) |
| P1 | Titre SEO ≤ 60, meta obligatoire 120–160, og:description = meta | Code (admin + validation serveur) |
| P2 | Slug propre, modifiable, 301 automatique | Code |
| P2 | Pages auteur + `author.url` | Code (`/auteur/{slug}`, profil dans Équipe › Profil public) |
| P2 | og:image 1200×630, dimensions exactes, image < 1 200 px refusée | Code |
| P2 | Sitemap Google News + lastmod réel | Code (`/sitemaps/news.xml` dans l’index, `content_updated_at`) |
| P2 | Schema : description, 3 formats d’image, BreadcrumbList, date de MAJ | Code |
| P2 | Temps de lecture | Code (mots du texte ÷ 230) + commande pour l’archive |
| P3 | H2 du gabarit → balises neutres | Code |
| P3 | 301 vers la forme canonique, robots.txt `/recherche` | Code |
| P3 | HSTS `includeSubDomains; preload`, CSP sans `unsafe-inline` | Code (scripts autorisés par empreinte SHA-256) |
| P3 | Analyse de l’archive avec Search Console | Hors code : à faire par l’équipe éditoriale |

## Déploiement (dans cet ordre)

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate            # seo_title, content_updated_at, image_meta, index author_name, profils auteurs
npm ci && npm run build && npm run build:ssr
php artisan optimize:clear
```

Puis recharger les onglets d’administration ouverts (nouveaux champs).

Variables d’environnement (`.env`) :

```dotenv
# Purge du cache Cloudflare à chaque publication (jeton limité à « Zone › Cache Purge »)
CLOUDFLARE_ZONE_ID=
CLOUDFLARE_API_TOKEN=
# HSTS avec includeSubDomains; preload : désactiver seulement si un sous-domaine n'est pas en HTTPS
HSTS_ENABLED=true
```

## Commandes pour l’archive (≈ 40 000 articles)

Aucune ne modifie le texte ni les dates des articles.

```bash
php artisan images:variants --limit=500   # WebP 400/800/1200, og 1200×630, formats 16:9/4:3/1:1 (récents d'abord)
php artisan articles:read-time            # aperçu des temps de lecture à corriger
php artisan articles:read-time --apply
php artisan articles:fix-slugs            # aperçu : slugs tronqués ou finissant par « de », « des », « en »…
php artisan articles:fix-slugs --apply    # renomme et crée les redirections 301 (à valider avant)
```

`images:variants --limit=200` tourne aussi toutes les 10 minutes via `schedule:run` (cron déjà requis
pour la newsletter). Prévoir l’espace disque : environ 7 fichiers par image (≈ 300 à 500 Ko au total).

## Cloudflare : règle de cache du HTML

Le site envoie `Cache-Control: public, max-age=0, s-maxage=120, stale-while-revalidate=600`
uniquement pour les pages publiques identiques pour tous (visiteur sans session, pas de message
flash, pas d’appel Inertia). Ces réponses ne déposent aucun cookie. Cloudflare ne met pas le HTML en
cache par défaut : créer une **Cache Rule** :

- **Si** : `http.host eq "afriquinfos.com"`
  `and not starts_with(http.request.uri.path, "/admin")`
  `and not starts_with(http.request.uri.path, "/session/")`
  `and not starts_with(http.request.uri.path, "/debat/")`
  `and not http.cookie contains "laravel-session"`
  `and not any(http.request.headers.names[*] == "x-inertia")`
  (adapter `laravel-session` à `SESSION_COOKIE` si personnalisé)
- **Alors** : *Eligible for cache*, *Edge TTL : utiliser l’en-tête Cache-Control de l’origine*,
  *Browser TTL : respecter l’origine*.

La condition `x-inertia` est indispensable : les navigations internes (Inertia) demandent la même
adresse que la page HTML et doivent toujours atteindre Laravel. Les lectures d’article, votes et
mesures publicitaires sont envoyés après affichage (`POST /article/{slug}/vue`, `/ad-event`,
`/flash-event`, `GET /debat/{id}/mon-vote`) et restent donc exacts avec une page en cache.

Vérification après mise en ligne :

```bash
curl -sI https://afriquinfos.com/rubrique/politique | grep -i -E 'cf-cache-status|cache-control|set-cookie'
# 2e appel : cf-cache-status: HIT, aucune ligne set-cookie
```

## Nginx (si Apache/.htaccess n’est pas utilisé)

```nginx
location ^~ /build/          { add_header Cache-Control "public, max-age=31536000, immutable"; try_files $uri =404; }
location ^~ /storage/medias/ { add_header Cache-Control "public, max-age=31536000, immutable"; try_files $uri =404; }
```

Les fichiers de ces deux dossiers ont un nom unique (empreinte Vite, identifiant de média,
empreinte de la source pour les variantes) : un fichier modifié change toujours de nom.

Attention : le fichier `robots.txt` à la racine du dépôt (maquette) était servi en production à la
place de la route Laravel (il bloquait `/recherche.html`). Il est aligné sur la route ; vérifier que
la racine web pointe bien sur `public/`.

## Limites connues

- **CSS critique en ligne** : non fait. Les 4 feuilles tierces (Google Fonts, Bootstrap, Bootstrap
  Icons, jsDelivr) sont remplacées par une seule feuille servie par le site (33 Ko gzip) ; extraire
  le CSS critique demanderait un outil de build supplémentaire. À évaluer après la nouvelle mesure
  PageSpeed.
- **Styles** : `style-src` garde `'unsafe-inline'`, nécessaire aux attributs `style` générés par Vue.
  Lighthouse ne contrôle que `script-src`, qui n’a plus `'unsafe-inline'` sur le site public.
  L’administration (maquette historique) garde `'unsafe-inline'`.
- **Meta obligatoire** : imposée à la mise en ligne d’un article et quand la meta d’un article publié
  est modifiée. Une simple correction d’un ancien article dont la meta ne change pas n’est pas
  bloquée ; sur le site, une meta vide ou identique au titre est remplacée par le chapô nettoyé.
- **Signatures génériques** (« Afriquinfos Editeur », « AfriquinfosCom »…) : présentées comme
  l’organisation (page `/auteur/redaction-afriquinfos`), jamais comme une personne. Réattribuer ces
  articles à leurs vrais auteurs reste un travail éditorial.
- En développement, Laravel Boost injecte un script de journalisation que la CSP bloque
  (`BOOST_ENABLED=false` pour tester comme en production).
