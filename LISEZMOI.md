# Site BOMOKO Communication — Laravel 12

Site public de l'agence BOMOKO (bomoko-africa.com) et son tableau de bord, construits à partir de la maquette v5 (conservée dans `_maquette-v5/`).

- **Site public** : 15 pages de la maquette, rendu identique, contenus dynamiques (analyses, références, équipe, coordonnées).
- **Tableau de bord** : `/admin` — analyses, rubriques, références, secteurs, équipe, demandes de contact, newsletter, SEO, redirections, paramètres, utilisateurs, statistiques.
- **SEO intégré** : balises complètes, données structurées, sitemap XML, robots.txt, flux RSS, redirections 301, journal des 404, analyse SEO en direct dans l'éditeur, audit global.

---

## 1. Installation en local

Prérequis : PHP 8.2 ou plus (extensions `pdo_sqlite` ou `pdo_mysql`, `gd`, `mbstring`, `intl`, `fileinfo`), Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # ou configurer MySQL dans .env
php artisan migrate --seed              # crée les tables, les contenus de départ et le compte administrateur
php artisan serve                       # http://127.0.0.1:8000  —  tableau de bord : /admin
```

Le mot de passe administrateur est celui de `ADMIN_PASSWORD` dans `.env` ; s'il est vide, un mot de passe est généré et affiché par `db:seed`. **Changez-le dès la première connexion** (menu en haut à droite › Mon profil).

Sur un site déjà installé, `php artisan bomoko:admin` crée le compte administrateur bilebossombra@bomoko-africa.com et affiche un mot de passe provisoire. Autre personne : `php artisan bomoko:admin adresse@exemple.com "Prénom Nom"`. Mot de passe oublié : ajouter `--reinitialiser`. Ne jamais écrire de mot de passe dans le dépôt, qui est public.

Aucune compilation front n'est nécessaire (pas de Node/Vite) : Bootstrap 5.3, Bootstrap Icons et les polices sont hébergés dans `public/`.

## 2. Mise en ligne (LWS ou tout hébergement Apache + PHP 8.2)

1. Créer une base MySQL/MariaDB et renseigner dans `.env` :
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://bomoko-africa.com
   DB_CONNECTION=mysql
   DB_HOST=…  DB_DATABASE=…  DB_USERNAME=…  DB_PASSWORD=…
   MAIL_MAILER=smtp   (+ MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD de la boîte info@bomoko-africa.com)
   ```
2. Envoyer les fichiers (avec le dossier `vendor/` produit par `composer install --no-dev --optimize-autoloader` si l'hébergement n'a pas d'accès SSH).
3. **Racine du domaine** : la faire pointer sur le dossier `public/` (recommandé). Si ce n'est pas possible, le fichier `.htaccess` à la racine redirige tout vers `public/` et bloque l'accès aux fichiers sensibles.
4. Droits d'écriture sur `storage/`, `bootstrap/cache/` et `public/uploads/`.
5. Puis, en SSH :
   ```bash
   php artisan migrate --seed --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. En production uniquement, `robots.txt` autorise l'indexation (hors production, il la bloque pour éviter d'indexer une préproduction).

## 3. Tableau de bord — ce que l'équipe peut faire

| Rubrique | Fonctions |
|---|---|
| Tableau de bord | Pages vues, visiteurs, demandes, abonnés, graphique 30 jours, santé SEO, dernières demandes, pages et sources principales |
| Statistiques | 7 j / 30 j / 90 j / 12 mois : pages, sites d'origine, campagnes `utm_source`, appareils, analyses les plus lues (sans cookie) |
| Analyses | Éditeur visuel (intertitres, listes, citations, encadrés, images, vidéos YouTube/Vimeo, code HTML), brouillon / publication / programmation, mise à la une, couverture convertie en WebP, duplication, **score SEO en direct** et aperçu Google |
| Rubriques | Pages de rubrique indexables avec titre et description SEO propres |
| Références / Secteurs | Logos (WebP), secteur, pays, affichage dans les bandeaux, ordre par glisser-déposer |
| Équipe | Portraits, fonctions, parcours, LinkedIn |
| Demandes | Formulaire en 3 étapes du site : statut (nouveau, en cours, traité…), notes internes, réponse e-mail / WhatsApp, export CSV, notification par e-mail |
| Newsletter | Inscriptions du site, import, export CSV avec lien de désinscription individuel |
| SEO des pages | Titre, description, mot-clé, image de partage, priorité sitemap, noindex pour chaque page fixe |
| Audit SEO | Socle technique, doublons, score et corrections pour chaque page et analyse |
| Erreurs 404 | Adresses introuvables les plus demandées, création de redirection en un clic |
| Redirections | 301/302 pour reprendre les anciennes adresses de bomoko-africa.com (administrateurs) |
| Paramètres | Coordonnées, WhatsApp, réseaux sociaux, prise de rendez-vous, kit média PDF, Google Analytics 4, Search Console, Bing, mentions légales (administrateurs) |
| Utilisateurs | Rôles **Administrateur** et **Rédacteur** ; invitation par e-mail (lien valable 7 jours), chacun choisit son mot de passe (8 caractères minimum) |

## 4. Référencement intégré

- `<title>`, méta-description, canonique, `robots`, `hreflang`, Open Graph, Twitter Card sur toutes les pages.
- JSON-LD : `Organization` + `ProfessionalService` (adresse, coordonnées GPS, zone desservie, réseaux), `WebSite` + recherche interne, `BreadcrumbList`, `Service` (3 expertises), `BlogPosting` (analyses), `CollectionPage`, `ContactPage`.
- `/sitemap.xml` (avec images), `/robots.txt`, `/feed` (RSS) : générés automatiquement et mis à jour à chaque publication.
- Adresses propres (`/expertises/creation-de-sens`, `/analyses/…`) ; les anciennes adresses `.html` de la maquette sont redirigées en 301.
- Sommaire automatique et ancres sur les intertitres, temps de lecture, articles liés, partage LinkedIn / WhatsApp / X / Facebook.
- Performance : polices et librairies hébergées, images WebP aux dimensions fixées, chargement différé, cache navigateur et compression (`public/.htaccess`).
- Google Analytics 4 chargé uniquement après consentement (bandeau cookies) ; statistiques internes sans cookie.

**À faire après la mise en ligne** : renseigner le téléphone, WhatsApp et les réseaux (Paramètres) ; vérifier le domaine dans Google Search Console et y soumettre `https://bomoko-africa.com/sitemap.xml` ; créer la fiche Google Business Profile avec exactement le même nom, adresse et téléphone ; créer les redirections des anciennes URL ; publier deux analyses par mois sur les mots-clés visés.

## 4 bis. Sécurité

- En-têtes sur toutes les réponses : Content-Security-Policy, HSTS (en HTTPS), anti-iframe, nosniff, Referrer-Policy.
- Connexion : 5 échecs par compte et par IP (15 min), 30 par compte (1 h) ; un compte désactivé ou dont le mot de passe change est déconnecté partout.
- Articles nettoyés par liste blanche (`app/Support/HtmlCleaner.php`), images réencodées, exports CSV protégés contre les formules.
- `APP_URL` doit être l'adresse officielle en https : elle fixe les adresses canoniques et le sitemap.
- Données personnelles : ni adresse IP ni navigateur enregistrés avec les demandes ; demandes supprimées automatiquement 3 ans après leur dernière modification (`ContactMessage::purgeExpired`, une fois par jour à la première visite, sans tâche cron).
- `TRUSTED_PROXIES` : à renseigner seulement derrière Cloudflare ou un répartiteur.
- Mises à jour : `composer audit` puis `composer update`, au moins une fois par mois.

## 4 bis bis. Version anglaise

- Chaque page publique existe en anglais à la même adresse précédée de `/en` (`/en/agence`, `/en/analyses/…`). Les gabarits et les contenus restent écrits en français : la page terminée est traduite texte par texte (`app/Support/I18n/Translator.php`, `app/Http/Middleware/EnglishVersion.php`).
- Traductions livrées avec le site : `lang/en_site.php`. Corrections et textes en attente : Tableau de bord › Version anglaise (table `translations`), prioritaires sur le fichier.
- Un texte sans traduction reste en français. Au-delà de 15 % de textes manquants, la page anglaise passe en `noindex`.
- Facultatif : `DEEPL_API_KEY` dans `.env` traduit automatiquement les nouveaux textes. Seuls les textes du site sont envoyés, jamais les demandes des visiteurs.
- Contrôle : `php artisan bomoko:traduire` parcourt toutes les pages anglaises et indique les textes à traduire.

## 4 ter. Notifications par e-mail

- Demandes de contact : envoyées uniquement à l'« E-mail de réception des demandes » (Paramètres › Coordonnées), afriquinfos.all@gmail.com par défaut. Les comptes administrateurs et rédacteurs ne reçoivent rien.
- Newsletter (inscriptions et désinscriptions) : même adresse unique.
- Le visiteur reçoit un accusé de réception avec la copie de sa demande, ou la confirmation de son inscription à la newsletter (avec lien de désinscription). Contre les robots : pas d'envoi si le formulaire est rempli en moins de 2 secondes, 3 e-mails par adresse et par jour au plus, et texte non recopié s'il contient un lien (`app/Support/VisitorNotifier.php`). La demande reste toujours enregistrée.
- Aucune file d'attente ni tâche cron : l'e-mail part juste après la réponse au visiteur.
- En production, `.env` doit contenir `MAIL_MAILER=smtp`, les accès de la boîte et `MAIL_FROM_ADDRESS` = cette même boîte, puis `php artisan config:cache`.
- Vérification : `php artisan bomoko:test-mail` envoie un e-mail d'essai à cette adresse et affiche l'erreur en cas d'échec. Les échecs d'envoi sont notés dans `storage/logs/laravel.log`.

## 4 quater. Radar BOMOKO (veille des appels d'offres)

Tableau de bord › Radar BOMOKO. Outil interne : il écoute les portails publics des 49 pays d'Afrique subsaharienne, les bailleurs et la presse, classe chaque avis d'après le catalogue d'expertises de BOMOKO, puis suit les candidatures.

**Première chose à faire après la mise à jour** : ouvrir **Catalogue** et valider les prestations. Tant qu'aucune n'est « Expertise directe » ou « Avec un partenaire », tout reste « À vérifier » et aucune alerte ne part.

- **Synthèse** : priorités, échéances, tâches, décisions en attente, état des sources, résultats commerciaux ; avertit si la tâche planifiée est arrêtée.
- **Radar** : onglets Pour BOMOKO, À vérifier, Futures opportunités, Retenues, Tous les marchés, Archivés, Écartées, Actualités ; filtres et vues enregistrées ; ajout manuel d'un avis.
- **Fiche d'un marché** : preuve du classement, publications, historique des dates, éligibilité, priorité commerciale, décision GO / NO GO, étapes, tâches, pièces, commentaires. Deux fiches d'un même marché se réunissent et se séparent.
- **Classement** : direct, partiel, en partenariat, à vérifier, hors cible. Un terme précédé de `?` est trop général pour suffire seul.
- **Candidatures** : analyse, décision, préparation, validation, soumise, remportée, perdue, abandonnée. Aucune offre n'est envoyée automatiquement.
- **Référentiel** : pièces, références, CV, partenaires, inscriptions fournisseurs ; fichiers privés dans `storage/app/private/radar` (à inclure dans la sauvegarde).
- **Droits** (Utilisateurs › Radar BOMOKO) : direction (décide, règle le catalogue), responsable commercial (montants et pièces confidentielles), chargé de veille (trie et qualifie), collaborateur (consulte, commente, coche les tâches). Les anciens rédacteurs deviennent chargés de veille ; un nouvel utilisateur n'a pas d'accès par défaut.
- **E-mails** : nouvelle offre prioritaire dès qu'une source est lue, changement sur une offre suivie, rappels J-30, J-15, J-7, J-3 et J-1, tâches, pièces qui expirent, source stratégique en panne. La table `radar_notifications` empêche les doublons et retente un échec cinq fois au plus.
- **Acheteurs** : annuaire des ministères, collectivités, organismes et organisations repérés dans les avis, rempli à chaque recherche ; clic sur un nom pour voir ses marchés ; export CSV.
- **Sources** : ajouter un portail ou le site d'un ministère, puis « Essayer ». Avec une page d'accueil, le radar cherche lui-même la liste des avis. États : opérationnelle, aucun avis ouvert, lecture partielle, résultat inhabituel, illisible, indisponible, accès restreint, à la main, suspendue.
- **Réglages** : rythme de la recherche, alerte immédiate et sa note minimale, rappel des offres retenues trois jours avant la date limite, destinataires, récapitulatif quotidien ou hebdomadaire, pays, expressions trompeuses.
- **Déclenchement chez Infomaniak** : Manager › Outils avancés › Planificateur de tâches, adresse `https://bomoko-africa.com/radar/passage`, toutes les 15 minutes. Chaque appel travaille quatre minutes au plus et reprend au suivant ; la recherche complète reste horaire.
- **Déclenchement ailleurs** : tâche planifiée `php artisan schedule:run` chaque minute, ou `php artisan bomoko:veille` chaque heure. Sans elle, la recherche n'avance que lorsque quelqu'un visite le site ou ouvre le radar. Lancer tout de suite avec envoi : `php artisan bomoko:veille --maintenant`.
- **Contrôle des sources** : `php artisan bomoko:veille-sources` lit chaque source et affiche son état, sans e-mail. Ajouter un code de pays pour n'en lire qu'un : `php artisan bomoko:veille-sources SN`.
- **Pannes** : une source en erreur est réessayée à chaque recherche, puis une fois par jour après 3 échecs, une fois par semaine après 10.
- **Données ouvertes (OCDS)** : Afrique du Sud, Rwanda et Tanzanie sont lues par leur interface officielle. Dans l'adresse d'une source OCDS, le radar remplace `{from}` (il y a dix jours), `{start}` (il y a deux mois), `{to}` (aujourd'hui) et `{offset}` (numéro du premier avis de la page).
- **Pas encore fait** : lecture des PDF et OCR, synthèse par IA, codes de double authentification, WhatsApp, veille concurrentielle.
- **Limites** : le programme se présente, respecte robots.txt et ne contourne aucune protection. Les sites fermés aux programmes sont listés « à consulter vous-même ».
- **Code** : `app/Support/Veille/` (`Collector` lit les sources, `PageReader` repère les avis d'une page, `Scorer` classe selon `Catalogue`, `Notice` reconnaît le type d'avis, `Matcher` rapproche les doublons, `Notifier` envoie sans répéter, `Priority` calcule la priorité, `Runner` conduit le passage, `Config` et `Directory` contiennent les valeurs de départ et l'annuaire).

## 5. Organisation du code

```
app/Http/Controllers/Site     pages publiques, analyses, contact/newsletter, SEO (sitemap, robots, RSS)
app/Http/Controllers/Admin    tableau de bord
app/Http/Middleware           redirections 301, statistiques de visite, en-têtes de sécurité, accès administrateur
app/Support/Seo               SeoMeta (balises + JSON-LD), SeoAnalyzer (score SEO)
app/Support/ImageUploader.php redimensionnement et conversion WebP des images
resources/views/pages         pages publiques (Blade, rendu de la maquette v5)
resources/views/admin         vues du tableau de bord
public/assets                 CSS, JS, polices, logos et visuels de la charte
database/seeders              contenus de départ (plaquette 2025, 21 références, 6 analyses)
```

## 6. Points à compléter (repris de la maquette)

- Téléphone, WhatsApp, réseaux sociaux, mentions légales (RCCM, NCC, hébergeur) : **Paramètres**.
- Noms, portraits et parcours de l'équipe : **Équipe**.
- Contenus de démonstration et essais : `php artisan bomoko:nettoyer` retire la démonstration, puis liste les demandes et inscriptions pour choisir celles à supprimer.
- Photos de l'agence à la place des photos Unsplash provisoires (couvertures d'analyses : champ « Image de couverture »).
- Licence web des polices Bizmo / Aktiv Grotesk (Montserrat et Source Sans 3 en attendant).
- Version anglaise (sélecteur FR / EN masqué dans `partials/navbar.blade.php`).

## Optimisations (décembre 2026)

- `public/robots-bomoko.txt` : règles pour les moteurs de recherche, servies à l'adresse `/robots.txt` par `.htaccess` (Infomaniak remplace sinon ce fichier par le sien). `public/robots.txt` doit rester identique. Sur une préproduction, mettez `Disallow: /` dans les deux.
- Visuels de partage (LinkedIn, WhatsApp, Facebook) : `public/assets/img/og/{page}.jpg` (1200 × 630). Une image choisie dans SEO › Pages reste prioritaire.
- Styles : `vendor.min.css` et `bomoko-icones.woff2` contiennent seulement les classes Bootstrap et les icônes utilisées sur le site public (le tableau de bord garde les fichiers complets). Après l'ajout d'une nouvelle classe Bootstrap ou icône dans une page : `bash outils/styles-allegees.sh`. Les tests signalent un oubli.
- Typographie : les espaces insécables françaises sont ajoutées automatiquement (`FrenchTypography`), inutile de les saisir.
- Anciennes adresses WordPress (`/notre-credo`, `/nos-solutions`) redirigées en 301.
