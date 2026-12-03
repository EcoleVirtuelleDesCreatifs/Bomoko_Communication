# Maquette BOMOKO v5 — bomoko-africa.com

Maquette HTML/CSS Bootstrap 5.3 conforme à l'audit du 27 novembre 2026 (arborescence p.11, zoning p.12, charte p.13, socle technique p.14), corrigée après l'audit de maquette du 30 novembre 2026, puis alignée (v5) sur la plaquette commerciale 2025 et la charte graphique d'octobre 2022.
Pour la voir : ouvrir `index.html`. Pour la tester comme en ligne (polices comprises), la servir depuis un serveur web, par exemple `python3 -m http.server` dans ce dossier.

## Optimisations v5.1 (3 décembre 2026)
- Largeur et hauteur réelles ajoutées automatiquement à toutes les images locales (logos clients, visuels) : plus de décalage de mise en page au chargement (CLS). Le calcul est fait par `build.py`.
- Visuels de la plaquette allégés : `oeuvre-sculptures.webp` 158 → 76 Ko, `oeuvre-portrait.webp` 127 → 97 Ko (soit −39 % sur les deux).
- Connexion anticipée (`preconnect`) au CDN de Bootstrap, en plus de celle vers Unsplash.
- `sitemap.xml` : date de mise à jour (`lastmod`) sur chaque page, recalculée à chaque génération.
- `.htaccess` : fichiers internes (`.md`, `.py`, `.zip`) et listage des dossiers bloqués, types MIME des polices, compression du JSON-LD et du XML, cache des polices WOFF2 et des icônes.

## Pages (15)
| Rubrique | Fichiers |
|---|---|
| Accueil | `index.html` |
| L'agence | `agence.html` |
| Expertises | `expertises.html`, `expertise-creation-de-sens.html`, `expertise-communication-a-impact.html`, `expertise-production-de-contenu.html` |
| Références | `references.html` (21 références de la plaquette, filtrables par secteur) |
| Équipe | `equipe.html` |
| Analyses | `analyses.html`, `article.html` |
| Contact | `contact.html` |
| Légal | `mentions-legales.html`, `confidentialite.html`, `plan-du-site.html`, `404.html` |

## Fichiers techniques
- `assets/css/bomoko.css` (lisible) et `bomoko.min.css` (utilisé par les pages) — la charte est dans le bloc `:root`
- `assets/js/bomoko.js` (lisible) et `bomoko.min.js` (utilisé par les pages)
- `assets/fonts/` — Montserrat et Source Sans 3 hébergées sur le site (licence OFL jointe)
- `assets/img/logo/` — logo et sigle officiels vectorisés depuis la charte (versions brun/or et blanc/or)
- `assets/img/trame-*.png` — trame ADN + cauri de la charte
- `assets/img/clients/` — les 21 logos de la plaquette (WebP)
- `assets/img/visuels/` — visuels de la plaquette (WebP)
- `assets/img/` — favicon (sigle), icône mobile, image de partage 1200 × 630
- `robots.txt`, `sitemap.xml`, `.htaccess` (HTTPS, en-têtes de sécurité, cache, compression, page 404)
- `_generateur/` — scripts Python qui produisent toutes les pages (à ne pas mettre en ligne)

## Modifier les coordonnées, réseaux et liens
Tout est centralisé dans `_generateur/layout.py`, bloc `CONFIG` : téléphone, WhatsApp, e-mails, adresse, LinkedIn, Facebook, X, kit média, lien de prise de rendez-vous.
Un réseau ou un fichier laissé à `None` n'est pas affiché. Puis lancer `python3 build.py` dans `_generateur/`.

## Sources des contenus
- Textes : plaquette commerciale BOMOKO 2025 (mission, vision, 3 piliers, offre, valeur ajoutée, références) ; les tribunes de la rubrique Analyses ont été rédigées pour le site.
- Charte : couleurs #3A2218 et #C49D29, logo, sigle, trame, usage des crochets.
- Polices : la charte prévoit Bizmo Bold (titres) et Aktiv Grotesk (textes), en versions d'essai. Leur licence web doit être achetée ; d'ici là, Montserrat et Source Sans 3 (libres) sont utilisées. Il suffit de déposer les fichiers web de Bizmo et Aktiv Grotesk et de déclarer leurs @font-face : la feuille de style les utilise en priorité.
- Photos des carrousels : Unsplash (libres de droits), provisoires.
- Visuels de la plaquette : œuvres d'art reproduites dans la plaquette ; vérifier les droits d'auteur et ajouter les crédits avant publication.

## À fournir avant mise en ligne
- Téléphone et numéro WhatsApp (le modèle de carte de visite de la charte ne donne pas le numéro)
- Comptes LinkedIn, Facebook, X et Instagram (icônes présentes sur la plaquette, adresses inconnues)
- Noms, portraits et parcours de l'équipe ; mentions légales (forme juridique, RCCM, NCC, hébergeur)
- Études de cas détaillées, avec l'accord des clients
- Photos de l'équipe et des missions
- Bootstrap et Bootstrap Icons hébergés sur le site (encore chargés depuis cdn.jsdelivr.net)
- Envoi des formulaires (contact, newsletter), outil de prise de rendez-vous, Google Analytics 4 + Search Console
- Version anglaise (le bouton EN est désactivé en attendant)
- Validation juridique des pages légales (loi ivoirienne n° 2013-450, ARTCI)
