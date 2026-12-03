"""Gabarit commun : <head>, navigation, pied de page, modale, scripts."""

SITE = "https://bomoko-africa.com"

NAV = [("agence.html", "L'agence", "n1"), ("expertises.html", "Expertises", "n2"),
       ("references.html", "Références", "n3"), ("equipe.html", "Équipe", "n4"),
       ("analyses.html", "Analyses", "n5")]

# ======================================================================
# COORDONNÉES — à renseigner une seule fois ici. Un réseau ou un fichier
# laissé à None n'est pas affiché (aucun lien cassé sur le site).
# ======================================================================
CONFIG = dict(
    phone_display="+225 XX XX XX XX XX", phone_tel="+225XXXXXXXXXX",
    whatsapp="225XXXXXXXXXX",
    email="info@bomoko-africa.com", email_presse="info@bomoko-africa.com", email_rh="info@bomoko-africa.com",
    address="Immeuble Longchamp, Plateau", city="Abidjan, Côte d'Ivoire",
    linkedin=None, facebook=None, x=None, instagram=None,   # comptes présents sur la plaquette : à renseigner
    kit_media=None,                           # ex. "assets/docs/kit-media-bomoko.pdf"
    booking=None,                             # ex. lien Calendly ; sinon le formulaire s'ouvre
)

# Logo officiel (vectorisé depuis la charte graphique, oct. 2022) — version blanche pour fonds foncés
LOGO = '<img src="assets/img/logo/bomoko-logo-blanc.svg" alt="BOMOKO" width="160" height="33">'
WA = f"https://wa.me/{CONFIG['whatsapp']}"


def head(title, desc, slug):
    return f'''<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<meta name="description" content="{desc}">
<link rel="canonical" href="{SITE}/{'' if slug == 'index' else slug + '.html'}">
<meta property="og:locale" content="fr_FR">
<meta property="og:type" content="website">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:url" content="{SITE}/{'' if slug == 'index' else slug + '.html'}">
<meta property="og:image" content="{SITE}/assets/img/og-bomoko.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#3A2218">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<!-- Polices hébergées sur le site (assets/fonts). Bootstrap et ses icônes : à héberger aussi en production. -->
<link rel="preload" href="assets/fonts/montserrat-var.woff" as="font" type="font/woff" crossorigin>
<link rel="preload" href="assets/fonts/sourcesans3-var.woff" as="font" type="font/woff" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<link rel="preconnect" href="https://images.unsplash.com">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/bomoko.min.css" rel="stylesheet">
'''


def navbar(current):
    items = ""
    for href, label, k in NAV:
        on = bool(current) and href.startswith(current)
        cls = " current" if on else ""
        aria = ' aria-current="page"' if on else ""
        items += f'<li class="nav-item"><a class="nav-link{cls}" href="{href}"{aria}>{label}</a></li>'
    return f'''<a href="#main" class="skip">Aller au contenu</a>
<nav class="navbar navbar-expand-lg nav-bk fixed-top" id="nav" aria-label="Navigation principale">
  <div class="container">
    <a class="logo" href="index.html" title="Retour à l'accueil">{LOGO}</a>
    <div class="d-flex align-items-center gap-2 order-lg-3">
      <div class="lang" role="group" aria-label="Langue"><span class="on" aria-current="true">FR</span><span class="off" title="English version in preparation" aria-disabled="true">EN</span></div>
      <a class="btn btn-or btn-sm px-3 py-2 d-none d-sm-inline-block" href="contact.html">Contact</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><span class="burger" aria-hidden="true"></span></button>
    </div>
    <div class="collapse navbar-collapse order-lg-2" id="menu">
      <ul class="navbar-nav mx-auto">{items}<li class="nav-item d-sm-none"><a class="nav-link" href="contact.html">Contact</a></li></ul>
    </div>
  </div>
</nav>
'''


def page_hero(kicker, title, lead, crumbs, meta=""):
    c = '<li><a href="index.html">Accueil</a></li>' + "".join(
        f'<li><a href="{h}">{t}</a></li>' if h else f'<li aria-current="page">{t}</li>' for h, t in crumbs)
    return f'''<header class="page-hero">
  <div class="container position-relative" style="z-index:1">
    <nav aria-label="Fil d'Ariane"><ol class="crumbs">{c}</ol></nav>
    <span class="kicker mt-4 rv" style="color:var(--or)">{kicker}</span>
    <h1 class="rv d1">{title}</h1>
    <p class="lead rv d2">{lead}</p>
    {meta}
  </div>
</header>
'''


def end_cta(title="Un projet, une réforme, une prise de parole à préparer ?", sub="Ponctuel ou continu, un accompagnement adapté à vos objectifs."):
    return f'''<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>{title}</h2><p class="text-muted mb-0 mt-2">{sub}</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{WA}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
'''


def qform(prefix, inline=False):
    p = prefix
    return f'''<form class="q-form" id="{p}Form" novalidate>
  <div class="step-dots" aria-hidden="true"><span class="on"></span><span></span><span></span></div>
  <fieldset class="form-step on" data-step="1">
    <legend class="form-label fs-6 mb-3">1 · Vous êtes…</legend>
    <div class="row g-2">
      <div class="col-6"><label class="choice"><input type="radio" name="{p}-structure" value="institution" required>Institution publique</label></div>
      <div class="col-6"><label class="choice"><input type="radio" name="{p}-structure" value="bailleur">Bailleur / ONG</label></div>
      <div class="col-6"><label class="choice"><input type="radio" name="{p}-structure" value="entreprise">Entreprise</label></div>
      <div class="col-6"><label class="choice"><input type="radio" name="{p}-structure" value="decideur">Décideur / personnalité</label></div>
    </div>
    <label class="form-label mt-4" for="{p}-exp">Expertise recherchée</label>
    <select class="form-select" id="{p}-exp"><option>Création de sens</option><option>Communication à impact</option><option>Conception de contenus</option><option>Communication de crise</option><option>Je ne sais pas encore</option></select>
  </fieldset>
  <fieldset class="form-step" data-step="2">
    <legend class="form-label fs-6 mb-3">2 · Votre projet</legend>
    <div class="row g-3"><div class="col-sm-6"><label class="form-label" for="{p}-budget">Budget indicatif</label>
    <select class="form-select" id="{p}-budget"><option>À définir</option><option>&lt; 5 M FCFA</option><option>5 – 20 M FCFA</option><option>20 – 50 M FCFA</option><option>&gt; 50 M FCFA</option></select></div>
    <div class="col-sm-6"><label class="form-label" for="{p}-delai">Échéance</label>
    <select class="form-select" id="{p}-delai"><option>Urgent (moins d'un mois)</option><option>1 à 3 mois</option><option>Plus de 3 mois</option></select></div>
    <div class="col-12"><label class="form-label" for="{p}-msg">Décrivez votre besoin *</label>
    <textarea class="form-control" id="{p}-msg" rows="{5 if inline else 3}" required></textarea><div class="invalid-feedback">Quelques mots suffisent.</div></div></div>
  </fieldset>
  <fieldset class="form-step" data-step="3">
    <legend class="form-label fs-6 mb-3">3 · Vos coordonnées</legend>
    <div class="row g-3">
      <div class="col-sm-6"><label class="form-label" for="{p}-nom">Nom *</label><input class="form-control" id="{p}-nom" autocomplete="name" required></div>
      <div class="col-sm-6"><label class="form-label" for="{p}-org">Structure</label><input class="form-control" id="{p}-org" autocomplete="organization"></div>
      <div class="col-sm-6"><label class="form-label" for="{p}-mail">E-mail *</label><input type="email" class="form-control" id="{p}-mail" autocomplete="email" required></div>
      <div class="col-sm-6"><label class="form-label" for="{p}-tel">Téléphone / WhatsApp</label><input type="tel" class="form-control" id="{p}-tel" autocomplete="tel"></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="{p}-rgpd" required><label class="form-check-label small" for="{p}-rgpd">J'accepte d'être recontacté·e (voir la <a href="confidentialite.html">politique de confidentialité</a>).</label></div></div>
    </div>
  </fieldset>
  <div class="form-step" data-step="4"><div class="text-center py-4"><i class="bi bi-check-circle-fill fs-1" style="color:var(--or)"></i><h3 class="h4 mt-3">Merci, message reçu.</h3><p class="text-muted mb-0">Un membre de l'équipe revient vers vous très vite.</p></div></div>
  <div class="d-flex justify-content-between mt-4 q-nav">
    <button type="button" class="btn btn-link text-decoration-none px-0 q-prev" style="visibility:hidden;color:var(--gris)"><i class="bi bi-arrow-left"></i> Retour</button>
    <button type="button" class="btn btn-brun q-next">Continuer <i class="bi bi-arrow-right ms-1"></i></button>
  </div>
</form>'''


MODAL = f'''<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="row g-0">
    <div class="col-md-5 modal-side d-none d-md-block">
      <span class="kicker">Contact</span><h2 class="h3 mt-2 mb-4" id="contactTitle">Parlons de votre projet</h2>
      <ul class="list-unstyled">
        <li><i class="bi bi-sliders"></i>Accompagnement ponctuel ou continu</li>
        <li><i class="bi bi-shield-check"></i>Échanges strictement confidentiels</li>
        <li><i class="bi bi-whatsapp"></i><a class="text-white" href="{WA}">Préférez WhatsApp ?</a></li>
        <li><i class="bi bi-calendar-check"></i><a class="text-white" href="contact.html#rdv">Réserver un rendez-vous</a></li>
      </ul>
    </div>
    <div class="col-md-7 p-4 p-lg-5 position-relative">
      <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Fermer"></button>
      {qform("m")}
    </div>
  </div></div></div>
</div>
'''


def socials_html():
    nets = [("linkedin", "LinkedIn"), ("facebook", "Facebook"), ("x", "X"), ("instagram", "Instagram")]
    icons = {"linkedin": "linkedin", "facebook": "facebook", "x": "twitter-x", "instagram": "instagram"}
    items = "".join(f'<a href="{CONFIG[k]}" aria-label="BOMOKO sur {n}"><i class="bi bi-{icons[k]}"></i></a>' for k, n in nets if CONFIG[k])
    return f'<div class="socials mt-3">{items}</div>' if items else ""


def footer():
    C = CONFIG
    socials = socials_html()
    kit = f'<a class="d-inline-block mt-3" href="{C["kit_media"]}"><i class="bi bi-download me-1" aria-hidden="true"></i> Kit média (PDF)</a>' if C["kit_media"] else ""
    links = "".join(f'<li><a href="{h}">{t}</a></li>' for h, t, _ in NAV)
    return f'''<footer>
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4">
        <a class="logo" href="index.html">{LOGO}</a>
        <p class="mt-3">Agence de communication multiculturelle à vocation panafricaine, basée à Abidjan.</p>
        {socials}
      </div>
      <div class="col-6 col-lg-2"><h2 class="f-title">Navigation</h2><ul>{links}<li><a href="contact.html">Contact</a></li></ul></div>
      <div class="col-6 col-lg-3"><h2 class="f-title">Contact</h2>
        <ul class="f-contact">
          <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span>{C["address"]}<br>{C["city"]}</span></li>
          <li><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:{C["phone_tel"]}">{C["phone_display"]}</a></li>
          <li><i class="bi bi-whatsapp" aria-hidden="true"></i><a href="{WA}">WhatsApp</a></li>
          <li><i class="bi bi-envelope" aria-hidden="true"></i><a href="mailto:{C["email"]}">{C["email"]}</a></li>
        </ul>
      </div>
      <div class="col-lg-3"><h2 class="f-title">Newsletter</h2><p class="small">Nos analyses et l'actualité de l'agence, une fois par mois.</p>
        <form class="nl"><label for="nl-mail" class="visually-hidden">Votre e-mail</label><input id="nl-mail" type="email" placeholder="Votre e-mail" required><button class="btn btn-or px-3" aria-label="S'inscrire"><i class="bi bi-arrow-right"></i></button></form>
        {kit}
      </div>
    </div>
    <div class="f-bottom d-flex flex-wrap justify-content-between gap-2">
      <span>© <span id="year"></span> BOMOKO. Tous droits réservés.</span>
      <span><a href="mentions-legales.html">Mentions légales</a> · <a href="confidentialite.html">Politique de confidentialité</a> · <a href="plan-du-site.html">Plan du site</a></span>
    </div>
  </div>
</footer>
'''


def tail(extra=""):
    return f'''{MODAL}
<a class="wa-float" id="waFloat" href="{WA}" target="_blank" rel="noopener" aria-label="Nous écrire sur WhatsApp"><i class="bi bi-whatsapp"></i><span class="tip">Une question ? Écrivez-nous</span></a>
<button id="toTop" aria-label="Retour en haut de page"><i class="bi bi-arrow-up"></i></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/bomoko.min.js" defer></script>
{extra}</body>
</html>
'''


def page(slug, title, desc, body, current="", hero="", extra_head="", no_footer=False, spy=False):
    html = head(title, desc, slug) + extra_head + "</head>\n<body>\n" + navbar(current) + hero
    html += f'<main id="main"{" data-spy" if spy else ""}>\n' + body + "</main>\n"
    if not no_footer:
        html += footer()
    html += tail()
    return html


# ======================================================================
# BANQUE D'IMAGES — photos libres Unsplash (licence Unsplash), chargées
# depuis leur CDN. À remplacer progressivement par les photos BOMOKO
# (assets/img/…) : il suffit de changer la valeur dans ce dictionnaire.
# ======================================================================
IMG = {
 "abidjan_lagune": ("1648770664367-54d43741edf1", "La ville vue depuis la lagune"),
 "abidjan_tours": ("1599474462637-eeedfe72b12f", "Immeubles d'affaires en plein jour"),
 "abidjan_toits": ("1718766304636-cb9309953a55", "Vue d'une ville africaine depuis un toit"),
 "abidjan_rue": ("1552709586-d1aefe5d04b4", "Rue animée d'une ville d'Afrique de l'Ouest"),
 "marche": ("1734866660928-f7cd6e1b90f9", "Marché animé"),
 "pagnes": ("1552710307-537199cd41c0", "Pagnes et tissus colorés"),
 "reunion": ("1573164574572-cb89e39749b4", "Réunion de travail autour d'une table"),
 "atelier": ("1573164574511-73c773193279", "Atelier de travail en équipe"),
 "equipe_femmes": ("1573164574397-dd250bc8a598", "Trois professionnelles en réunion"),
 "binome": ("1573164574048-f968d7ee9f20", "Deux professionnelles travaillant sur ordinateur"),
 "redaction": ("1573164574308-edcb95e8b261", "Professionnelle rédigeant sur ordinateur"),
 "panel": ("1776039325163-f45315a484f3", "Table ronde avec des intervenants"),
 "concertation": ("1644174547761-de211415598e", "Groupe réuni autour d'une table"),
 "dirigeante": ("1573496799515-eebbb63814f2", "Dirigeante souriante, bras croisés"),
 "dirigeant": ("1614023342667-6f060e9d1e04", "Portrait d'un dirigeant"),
 "dirigeant_ville": ("1521443331827-88ee11ea2706", "Homme d'affaires marchant en ville"),
 "micro": ("1573164574001-518958d9baa2", "Professionnelle préparant une intervention"),
 "interview": ("1573164574230-db1d5e960238", "Veille sur smartphone et ordinateur"),
 "pupitre": ("1554446422-d05db23719d2", "Microphone prêt pour une prise de parole"),
 "camera": ("1612548403247-aa2873e9422d", "Caméra professionnelle sur trépied"),
 "tournage": ("1625690303837-654c9666d2d0", "Tournage vidéo en studio"),
 "communaute": ("1515658323406-25d61c141a6e", "Communauté rassemblée en plein air"),
 "mains": ("1655720359248-eeace8c709c5", "Mains jointes en signe d'unité"),
 "foule": ("1781263378197-9ea12f94b827", "Foule enthousiaste levant les mains"),
 "agriculture": ("1509099342178-e323b1717dba", "Agricultrice au travail dans un champ"),
 "sourire": ("1509099863731-ef4bff19e808", "Femme souriante"),
 "cercle": ("1761666520005-3ffcf13e74c8", "Groupe assis en cercle"),
 "telephone": ("1758876202167-f81c995c3fdc", "Jeune femme au téléphone à son bureau"),
 "evenement": ("1550305080-4e029753abcf", "Public d'un événement"),
 # Visuels de la plaquette BOMOKO 2025 (œuvres reproduites dans la plaquette : vérifier les droits et crédits d'auteur)
 "art_portrait": ("local:visuels/oeuvre-portrait.webp", "Œuvre : portrait coloré aux lunettes, visuel de la plaquette BOMOKO"),
 "art_jaune": ("local:visuels/oeuvre-jaune.webp", "Œuvre sur fond jaune, visuel de la plaquette BOMOKO"),
 "art_nb": ("local:visuels/oeuvre-noir-blanc.webp", "Œuvre graphique en noir et blanc, visuel de la plaquette BOMOKO"),
 "art_sculptures": ("local:visuels/oeuvre-sculptures.webp", "Sculptures en bois, visuel de la plaquette BOMOKO"),
 "villes": ("local:visuels/villes-afrique.webp", "Noms de capitales africaines, visuel de la plaquette BOMOKO"),
}


def src(key, w=1400):
    pid = IMG[key][0]
    if pid.startswith("local:"):
        return "assets/img/" + pid[6:]
    return f"https://images.unsplash.com/photo-{pid}?auto=format&fit=crop&w={w}&q=70"


def img(key, sizes="100vw", eager=False, alt=None, widths=(600, 1000, 1600)):
    a = IMG[key][1] if alt is None else alt
    if IMG[key][0].startswith("local:"):
        load = 'fetchpriority="high"' if eager else 'loading="lazy"'
        return f'<img src="{src(key)}" alt="{a}" {load} decoding="async">'
    srcset = ", ".join(f"{src(key, w)} {w}w" for w in widths)
    load = 'fetchpriority="high"' if eager else 'loading="lazy"'
    return (f'<img src="{src(key, widths[1])}" srcset="{srcset}" sizes="{sizes}" alt="{a}" {load} '
            f'decoding="async">')


def pimg(key, cls="ratio-43", extra="", alt=None, sizes="(min-width: 992px) 50vw, 100vw", tint=False):
    """Bloc image recadré avec fond brun de secours."""
    return f'<div class="ph-img {cls}{" tint" if tint else ""}">{extra}{img(key, sizes, alt=alt)}</div>'


_HS = 0


def hero_slider(slides, kind="page", crumbs=None, meta="", label="Diaporama"):
    """slides : liste de dict(img, kicker, title, lead, buttons). La 1re diapo porte le <h1>."""
    global _HS
    _HS += 1
    sid = f"hs{_HS}"
    items, bars = "", ""
    for i, s in enumerate(slides):
        tag = "h1" if i == 0 else "h2"
        cls = "anim a2" if i == 0 else "hs-title anim a2"
        btns = s.get("buttons", "")
        m = meta if i == 0 else ""
        items += f'''<div class="carousel-item{" active" if i == 0 else ""}" role="group" aria-roledescription="diapositive" aria-label="{i + 1} sur {len(slides)}">
  <div class="hs-media">{img(s["img"], "100vw", eager=(i == 0), widths=(800, 1400, 2000))}</div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">{s["kicker"]}</span>
    <{tag} class="{cls}">{s["title"]}</{tag}>
    <p class="lead anim a3">{s["lead"]}</p>
    {f'<div class="d-flex flex-wrap gap-3 mt-4 anim a4">{btns}</div>' if btns else ""}
    {f'<div class="anim a4">{m}</div>' if m else ""}
  </div></div>
</div>'''
        bars += f'<button type="button" aria-label="Aller à la diapositive {i + 1}"><span class="track"><span class="fill"></span></span><span class="lbl">{s.get("label", s["kicker"])}</span></button>'
    crumb_html = ""
    if crumbs is not None:
        c = '<li><a href="index.html">Accueil</a></li>' + "".join(
            f'<li><a href="{h}">{t}</a></li>' if h else f'<li aria-current="page">{t}</li>' for h, t in crumbs)
        crumb_html = f'<div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d\'Ariane"><ol class="crumbs">{c}</ol></nav></div></div>'
    controls = ""
    if len(slides) > 1:
        controls = f'''<div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / {len(slides):02d}</span>
  <div class="hs-bars">{bars}</div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>'''
    scroll = '<a href="#main" class="hs-scroll">Découvrir ↓</a>' if kind == "full" else ""
    return f'''<header class="hs {kind}" aria-roledescription="carrousel" aria-label="{label}">
  {crumb_html}
  <div id="{sid}" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner">{items}</div>
  </div>
  {controls}{scroll}
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
'''


def page_hero(kicker, title, lead, crumbs, meta="", img0="abidjan_lagune", more=(), compact=False):
    """Carrousel de page interne : 1re diapo = titre de la page (h1), puis diapos complémentaires."""
    first = dict(img=img0, kicker=kicker, title=title, lead=lead, label=kicker)
    rest = [dict(img=k, kicker=kk, title=t, lead=l, label=kk) for k, kk, t, l in more]
    return hero_slider([first] + rest, "page compact" if compact else "page", crumbs, meta.replace("hero-meta", "hs-meta").replace(" rv d3", ""), label=f"{kicker} – diaporama")
