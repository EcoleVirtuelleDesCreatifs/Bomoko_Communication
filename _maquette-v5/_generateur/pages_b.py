"""Références, Équipe, Analyses, article, Contact, pages légales, plan du site, 404."""
from layout import *
from pages_a import PAGES, EXP, NB_SERVICES, offre_html, logo_strip
from content import POSTS, CLIENTS, SECTEURS, PAYS, VALEUR, OFFRE_INTRO

# ------------------------------------------------------------------ RÉFÉRENCES (plaquette p.8)
lab = dict(SECTEURS)
tiles = ""
for k, (sec, f, name, pays) in enumerate(CLIENTS):
    tiles += f'''<li class="filter-item" data-cat="{sec}"><figure class="client-tile">
  <img src="assets/img/clients/{f}.webp" alt="{name}" loading="lazy" decoding="async">
  <figcaption><strong>{name}</strong><span>{lab[sec]}{" · " + pays if pays else ""}</span></figcaption></figure></li>'''
counts = {k: sum(1 for c in CLIENTS if c[0] == k) for k, _ in SECTEURS}
filters = '<button class="on" data-f="*" aria-pressed="true">Toutes <span>' + str(len(CLIENTS)) + '</span></button>' + "".join(
    f'<button data-f="{k}" aria-pressed="false">{v} <span>{counts[k]}</span></button>' for k, v in SECTEURS)

refs = f'''
<section class="section">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-4">
      <div class="col-lg-7"><span class="kicker rv">Collaborations</span>
        <h2 class="h-section rv d1">Ce que nous avons <em>déjà accompli ensemble</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Institutions publiques, agences de coopération, entreprises, territoires, culture et médias : {len(CLIENTS)} organisations nous ont confié leur communication, en Côte d'Ivoire et dans plusieurs pays d'Afrique.</p></div>
    </div>
    <div class="filters mb-4 rv" data-filter-group="#clientGrid" role="group" aria-label="Filtrer les références par secteur">{filters}</div>
    <div><ul class="client-grid" id="clientGrid">{tiles}</ul><p class="empty-state">Aucune référence dans ce secteur.</p></div>
  </div>
</section>

<section class="section figures on-dark trame-dark" aria-label="Références en chiffres">
  <div class="container position-relative">
    <div class="row g-4">
      <div class="col-6 col-lg-3 rv"><div class="fig"><div class="fig-n"><span class="count" data-to="{len(CLIENTS)}">0</span></div><div class="fig-l">organisations accompagnées</div></div></div>
      <div class="col-6 col-lg-3 rv d1"><div class="fig"><div class="fig-n">{len(PAYS)}+</div><div class="fig-l">pays d'Afrique : {", ".join(PAYS)}</div></div></div>
      <div class="col-6 col-lg-3 rv d2"><div class="fig"><div class="fig-n">{counts["public"]}</div><div class="fig-l">institutions publiques et administrations</div></div></div>
      <div class="col-6 col-lg-3 rv d3"><div class="fig"><div class="fig-n">{counts["cooperation"]}</div><div class="fig-l">partenaires de la coopération internationale</div></div></div>
    </div>
  </div>
</section>

<section class="section bg-white">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span><h2 class="h-section rv d1">Ce que nous apportons à <em>chaque client</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">{OFFRE_INTRO}</p></div>
    </div>
    {offre_html()}
    <p class="img-note mt-4">Logos reproduits tels qu'ils figurent dans la plaquette commerciale BOMOKO 2025. Les études de cas détaillées seront publiées avec l'accord de chaque client.</p>
  </div>
</section>
''' + end_cta("Votre organisation pourrait être notre prochaine référence.")
PAGES["references"] = page("references", "Références : ils nous ont fait confiance | BOMOKO",
    f"Ministères, douanes, coopération allemande, Expertise France, SNPC, Bureau Veritas, Fondation Amadou Hampâté Bâ : les {len(CLIENTS)} références de BOMOKO.",
    refs, current="references",
    hero=page_hero("Références", 'Ce que nous avons <span class="gold">accompli ensemble</span>.',
                   f"{len(CLIENTS)} organisations publiques et privées, en Côte d'Ivoire, en RD Congo, au Congo et en Guinée.", [(None, "Références")], img0="evenement",
                   more=[("concertation", "Institutions publiques", 'Ministères, douanes, <span class="gold">administrations</span>.', "En Côte d'Ivoire et en RD Congo, nous accompagnons des institutions au cœur de l'action publique."),
                         ("agriculture", "Coopération", 'Aux côtés de la <span class="gold">coopération internationale</span>.', "Coopération allemande, Expertise France, Water and Energy for Food.")]))

# ------------------------------------------------------------------ ÉQUIPE
def partner(role, d=""):
    return f'''<div class="col-md-6 col-lg-4 rv {d}"><article class="partner">
  <div class="ph" role="img" aria-label="Portrait à venir"><i class="bi bi-person" aria-hidden="true"></i></div>
  <div class="body"><h3>[Prénom Nom]</h3><div class="role">{role}</div>
    <p>[Parcours en deux ou trois phrases : expériences, institutions accompagnées, pays.]</p></div>
</article></div>'''

valeur = "".join(f'''<div class="col-md-4 rv d{i}"><div class="card-bk"><div class="ico"><i class="bi bi-{ic}" aria-hidden="true"></i></div><h3>{t}</h3><p>{d}</p></div></div>''' for i, (ic, t, d) in enumerate(VALEUR))
team = f'''
<section class="section" id="valeur">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame">{pimg("art_sculptures", "ratio-45", sizes="(min-width: 992px) 40vw, 100vw")}</figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true">Équipe</span>
      <span class="kicker rv">Notre valeur ajoutée</span>
      <h2 class="h-section rv d1">Pluridisciplinaire, technique, <em>engagée</em>.</h2>
      <p class="sub rv d2">Une équipe multiculturelle, des expériences professionnelles sur différents continents, et une passion commune : écrire des stratégies puissantes, précises et engagées.</p>
    </div>
  </div>
  <div class="row g-4 mt-4">{valeur}</div></div>
</section>

<section class="section bg-white" id="associes">
  <div class="container">
    <span class="kicker rv">L'équipe</span>
    <h2 class="h-section rv d1 mb-2">Les visages de <em>BOMOKO</em></h2>
    <p class="img-note mb-5 rv d2">Portraits et parcours à compléter avec les membres de l'équipe.</p>
    <div class="row g-4">
      {partner("Direction")}{partner("Conseil &amp; stratégie", "d1")}{partner("Contenus &amp; influence", "d2")}
    </div>
  </div>
</section>

<section class="section bg-creme-2" id="recrutement">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-7">
      <span class="kicker rv">Nous rejoindre</span>
      <h2 class="h-section rv d1">Vous partagez notre <em>exigence</em> ?</h2>
      <p class="sub rv d2">Stratèges, rédacteurs, créatifs, spécialistes des médias et du digital : envoyez-nous votre candidature et dites-nous ce que vous apporteriez à nos clients.</p>
    </div>
    <div class="col-lg-5 rv d1"><a class="job" href="mailto:{CONFIG["email_rh"]}?subject=Candidature%20spontan%C3%A9e"><div><h3>Candidature spontanée</h3><div class="meta"><span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Abidjan</span><span><i class="bi bi-envelope me-1" aria-hidden="true"></i>{CONFIG["email_rh"]}</span></div></div><i class="bi bi-arrow-right fs-4" aria-hidden="true"></i></a></div>
  </div></div>
</section>
''' + end_cta("Envie de rencontrer l'équipe ?", "Écrivez-nous : nous vous répondons rapidement.")
PAGES["equipe"] = page("equipe", "L'équipe : multiculturelle et engagée | BOMOKO",
    "Une équipe multiculturelle aux expériences sur plusieurs continents, au service des institutions, entreprises et décideurs africains.",
    team, current="equipe",
    hero=page_hero("Équipe", 'Une équipe <span class="gold">multiculturelle</span>, une passion commune.',
                   "Écrire des stratégies puissantes, précises et engagées.", [(None, "Équipe")], img0="equipe_femmes",
                   more=[("reunion", "Conseil", 'Des expériences sur <span class="gold">plusieurs continents</span>.', "En agences de conseil en communication comme dans le pilotage de projets institutionnels et de développement."),
                         ("cercle", "Sur mesure", 'Des narratifs <span class="gold">adaptés</span> à chaque client.', "Méthodes et ressources ajustées aux enjeux spécifiques de chacun.")]))

# ------------------------------------------------------------------ ANALYSES
grid = ""
for k, p in enumerate(POSTS[1:] + POSTS[:1]):
    grid += f'''<div class="col-md-6 col-lg-4 filter-item rv d{k % 3}" data-cat="{p["cat"]}"><a href="article.html" class="post">
  <div class="thumb ph-img">{img(p["img"], "(min-width: 992px) 33vw, 100vw")}</div>
  <span class="cat">{p["label"]}</span><h3>{p["title"]}</h3><p class="text-muted small mb-2">{p["excerpt"]}</p><time datetime="2026-11">{p["min"]} min de lecture</time></a></div>'''

analyses = f'''
<section class="section">
  <div class="container">
    <a href="article.html" class="featured-post rv mb-5">
      <div class="thumb ph-img">{img(POSTS[0]["img"], "(min-width: 768px) 55vw, 100vw")}</div>
      <div class="body"><span class="mini-tag">À la une · {POSTS[0]["label"]}</span>
        <h2 class="mt-2">{POSTS[0]["title"]}</h2>
        <p class="text-muted">{POSTS[0]["excerpt"]}</p>
        <div class="byline mt-2"><span class="avatar" aria-hidden="true">B</span><span><strong class="text-dark">La rédaction BOMOKO</strong><br>30 novembre 2026 · {POSTS[0]["min"]} min de lecture</span></div></div>
    </a>
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
      <div class="filters" data-filter-group="#postGrid" data-search="#postSearch" role="group" aria-label="Filtrer les analyses">
        <button class="on" data-f="*" aria-pressed="true">Toutes</button><button data-f="politiques" aria-pressed="false">Politiques publiques</button><button data-f="rse" aria-pressed="false">RSE</button><button data-f="crise" aria-pressed="false">Crise</button><button data-f="branding" aria-pressed="false">Personal branding</button><button data-f="agence" aria-pressed="false">Vie de l'agence</button>
      </div>
      <div class="search-box" style="min-width:260px"><i class="bi bi-search"></i><label for="postSearch" class="visually-hidden">Rechercher</label><input id="postSearch" class="form-control" type="search" placeholder="Rechercher une analyse"></div>
    </div>
    <div><div class="row g-4" id="postGrid">{grid}</div><p class="empty-state">Aucune analyse ne correspond à votre recherche.</p></div>
  </div>
</section>
<section class="pb-5"><div class="container"><div class="nl-block rv"><div class="row g-4 align-items-center">
  <div class="col-lg-6"><span class="kicker" style="color:var(--or)">Newsletter</span><h2 class="h3 mt-2">Nos analyses, une fois par mois.</h2><p class="mb-0" style="color:rgba(255,255,255,.75)">Politiques publiques, RSE, crise : l'essentiel pour les décideurs, sans spam.</p></div>
  <div class="col-lg-6"><form class="nl"><label for="nl2" class="visually-hidden">Votre e-mail</label><input id="nl2" type="email" placeholder="Votre e-mail professionnel" required><button class="btn btn-or px-4">S'inscrire</button></form></div>
</div></div></div></section>
'''
PAGES["analyses"] = page("analyses", "Analyses : la communication institutionnelle | BOMOKO",
    "Tribunes et décryptages de BOMOKO sur les politiques publiques, la RSE, la communication de crise et le personal branding en Afrique de l'Ouest.",
    analyses, current="analyses",
    hero=page_hero("Analyses", 'Nos <span class="gold">décryptages</span> et tribunes',
                   "Deux analyses par mois sur la communication des institutions, des entreprises et des décideurs africains.", [(None, "Analyses")], img0="redaction",
                   more=[("interview", "Communication de crise", 'Les 72 premières heures se <span class="gold">préparent</span>.', "Rumeurs, vidéos virales, mises en cause : nos méthodes pour garder la main."),
                         ("agriculture", "RSE", 'Sortir du chèque, <span class="gold">entrer dans la preuve</span>.', "Ce qu'une stratégie RSE crédible doit montrer, mesurer et raconter.")]))

# ------------------------------------------------------------------ ARTICLE
art_ld = '''<script type="application/ld+json">{"@context":"https://schema.org","@type":"Article","headline":"Réformes publiques : on ne communique pas une décision, on la fait comprendre","author":{"@type":"Organization","name":"BOMOKO"},"publisher":{"@type":"Organization","name":"BOMOKO"},"datePublished":"2026-11-30","inLanguage":"fr"}</script>
'''
art_meta = '<div class="hero-meta rv d3"><div class="byline" style="color:rgba(255,255,255,.8)"><span class="avatar" aria-hidden="true">B</span><span><strong class="text-white">La rédaction BOMOKO</strong><br>Abidjan</span></div><div><small>Publié le</small><span>30 novembre 2026</span></div><div><small>Lecture</small><span>7 min</span></div></div>'
article = f'''
<section class="section">
  <div class="container"><div class="row g-5">
    <aside class="col-lg-3 d-none d-lg-block"><div class="side-box">
      <p class="kicker mb-3">Sommaire</p>
      <ul class="toc"><li><a href="#a1">Le malentendu</a></li><li><a href="#a2">Cinq erreurs fréquentes</a></li><li><a href="#a3">Ce qui fonctionne</a></li><li><a href="#a4">En résumé</a></li></ul>
      <p class="kicker mt-4 mb-2">Partager</p>
      <div class="share"><a href="https://www.linkedin.com/sharing/share-offsite/?url=https://bomoko-africa.com/article.html" aria-label="Partager sur LinkedIn"><i class="bi bi-linkedin"></i></a><a href="https://wa.me/?text=https://bomoko-africa.com/article.html" aria-label="Partager sur WhatsApp"><i class="bi bi-whatsapp"></i></a><a href="https://x.com/intent/post?url=https://bomoko-africa.com/article.html" aria-label="Partager sur X"><i class="bi bi-twitter-x"></i></a><button data-copy aria-label="Copier le lien"><i class="bi bi-link-45deg"></i></button></div>
    </div></aside>
    <div class="col-lg-8 offset-lg-1">
      <article class="prose">
        <p style="font-size:1.25rem;color:var(--brun)"><strong>Une réforme peut être juste, nécessaire et techniquement irréprochable, et pourtant échouer. Non parce qu'elle est mauvaise, mais parce qu'elle n'a jamais été comprise par ceux qu'elle concerne.</strong></p>

        <h2 id="a1" class="spy">Le malentendu</h2>
        <p>Dans beaucoup d'administrations, la communication arrive en fin de chaîne. Le texte est rédigé, validé, signé ; on demande alors au service de communication de « faire passer le message ». Le malentendu commence là : on communique une décision, alors qu'il faudrait la faire comprendre.</p>
        <p>Communiquer une décision, c'est annoncer ce qui a été arrêté. La faire comprendre, c'est expliquer pourquoi elle existe, ce qu'elle change concrètement pour chacun, et ce qu'elle apportera. La première démarche produit un communiqué. La seconde produit de l'adhésion, ou au moins un débat sur les bons sujets.</p>
        <figure class="ph-img ratio-169 rounded-4 my-4">{img("concertation", "(min-width: 992px) 60vw, 100vw")}</figure>
        <figcaption>Les réunions publiques restent l'un des formats les plus efficaces pour expliquer une réforme. Photo : Unsplash (provisoire).</figcaption>

        <h2 id="a2" class="spy">Cinq erreurs fréquentes</h2>
        <ul>
          <li><strong>Parler la langue du texte.</strong> Les mots juridiques rassurent ceux qui les écrivent, pas ceux qui les lisent. « Assiette », « exonération », « régime transitoire » doivent être traduits en situations concrètes.</li>
          <li><strong>Arriver après la rumeur.</strong> Sur WhatsApp, une interprétation inquiétante circule plus vite qu'un communiqué officiel. Le silence des premières semaines est toujours rempli par quelqu'un d'autre.</li>
          <li><strong>Ne s'adresser qu'à la capitale.</strong> Conférences de presse et journaux nationaux ne touchent qu'une partie des publics concernés. Les radios de proximité, les leaders communautaires et les langues locales font le reste du chemin.</li>
          <li><strong>Laisser les porte-parole improviser.</strong> Un élu, un agent au guichet ou un chef de service qui répondent différemment à la même question suffisent à installer le doute.</li>
          <li><strong>Ne rien mesurer.</strong> Sans indicateur de départ, impossible de savoir si le message est compris, ni d'ajuster le dispositif en cours de route.</li>
        </ul>
        <blockquote class="pull">Le silence des premières semaines est toujours rempli par quelqu'un d'autre.</blockquote>

        <h2 id="a3" class="spy">Ce qui fonctionne</h2>
        <p><strong>Écouter avant de parler.</strong> Quelques entretiens avec les publics concernés et une veille des conversations en ligne révèlent les vraies inquiétudes, qui sont rarement celles anticipées par l'administration.</p>
        <p><strong>Construire un message central.</strong> Une phrase que chacun peut répéter, déclinée ensuite pour chaque public. Si les porte-parole ne peuvent pas la redire de mémoire, elle est trop compliquée.</p>
        <p><strong>Préparer ceux qui portent la parole.</strong> Un kit simple (questions-réponses, chiffres clés, exemples) et une courte formation alignent les élus, les agents et les relais. C'est souvent l'investissement le plus rentable du dispositif.</p>
        <p><strong>Aller là où sont les publics.</strong> Émissions interactives, réunions de quartier, capsules vidéos courtes sous-titrées : la pédagogie passe par les canaux du quotidien, pas seulement par les canaux officiels.</p>
        <div class="callout"><strong>À retenir :</strong> la communication d'une réforme commence au moment où on la conçoit, pas au moment où on la signe.</div>

        <h2 id="a4" class="spy">En résumé</h2>
        <p>Une réforme comprise n'est pas forcément une réforme aimée. Mais elle est discutée sur ses mérites réels, plutôt que sur des rumeurs. C'est la condition pour qu'elle soit appliquée, et pour que l'institution qui la porte gagne en crédibilité pour les suivantes.</p>
        <p>C'est le cœur de notre expertise <a href="expertise-creation-de-sens.html">Création de sens</a> : transformer des décisions publiques en récits que chacun peut comprendre.</p>
      </article>
      <div class="author-box mt-5 rv"><span class="avatar" aria-hidden="true">B</span><div><strong style="color:var(--brun)">La rédaction BOMOKO</strong><div class="small text-muted mb-2">Agence de communication institutionnelle · Abidjan</div><p class="mb-2">Nos analyses s'appuient sur l'expérience de terrain de nos associés auprès des institutions publiques, des bailleurs et des entreprises.</p><a href="equipe.html" class="link-arrow">Voir l'équipe <i class="bi bi-arrow-right"></i></a></div></div>
    </div>
  </div></div>
</section>
<section class="section bg-creme-2">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4"><h2 class="h3 mb-0">À lire aussi</h2><a href="analyses.html" class="link-arrow">Toutes les analyses <i class="bi bi-arrow-right"></i></a></div>
    <div class="row g-4">{"".join(f'<div class="col-md-4"><a href="article.html" class="post"><div class="thumb ph-img">{img(p["img"], "(min-width: 768px) 33vw, 100vw")}</div><span class="cat">{p["label"]}</span><h3>{p["title"]}</h3><time>{p["min"]} min de lecture</time></a></div>' for p in POSTS[1:4])}</div>
  </div>
</section>
'''
PAGES["article"] = page("article", "Réformes publiques : faire comprendre, pas annoncer | BOMOKO",
    "Cinq erreurs qui font échouer la communication d'une réforme publique, et la méthode pour passer de l'annonce à l'adhésion.",
    article, current="analyses", spy=True, extra_head=art_ld,
    hero=page_hero("Politiques publiques", 'Réformes publiques : on ne communique pas une décision, <span class="gold">on la fait comprendre</span>', "Cinq erreurs fréquentes, et la méthode pour passer de l'annonce à l'adhésion.",
                   [("analyses.html", "Analyses"), (None, "Article")], art_meta, img0="concertation")).replace('<body>\n', '<body>\n<div id="readbar"></div>\n', 1)

# ------------------------------------------------------------------ CONTACT
C = CONFIG
booking = (f'<a class="btn btn-or" href="{C["booking"]}" target="_blank" rel="noopener">Choisir un créneau <i class="bi bi-arrow-right ms-1"></i></a>' if C["booking"]
           else '<button class="btn btn-or" data-bs-toggle="modal" data-bs-target="#contactModal">Proposer un créneau <i class="bi bi-arrow-right ms-1"></i></button>')
kit = (f'''<div class="kit rv d2"><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i><div><strong style="color:var(--brun)">Kit média</strong><p class="small text-muted mb-1">Présentation de l'agence, logos, photos HD, contacts presse.</p><a class="link-arrow" href="{C["kit_media"]}">Télécharger le PDF <i class="bi bi-arrow-right"></i></a></div></div>''' if C["kit_media"] else "")
contact = f'''
<section class="section">
  <div class="container">
    <div class="row g-4 mb-5">
      <div class="col-sm-6 col-lg-3 rv"><a class="contact-tile" href="tel:{C["phone_tel"]}"><i class="bi bi-telephone" aria-hidden="true"></i><div><small>Téléphone</small><strong>{C["phone_display"]}</strong><br><span>Lun – Ven · 8 h – 18 h</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d1"><a class="contact-tile" href="{WA}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i><div><small>WhatsApp</small><strong>Écrivez-nous</strong><br><span>Réponse rapide en journée</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d2"><a class="contact-tile" href="mailto:{C["email"]}"><i class="bi bi-envelope" aria-hidden="true"></i><div><small>E-mail</small><strong>{C["email"]}</strong><br><span>Une réponse personnalisée</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d3"><div class="contact-tile"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><small>Adresse</small><strong>{C["address"]}</strong><br><span>Abidjan, Côte d'Ivoire</span></div></div></div>
    </div>
    <div class="row g-5">
      <div class="col-lg-7 rv"><div class="form-panel"><h2 class="h3 mb-1">Décrivez-nous votre projet</h2><p class="text-muted mb-4">Trois étapes, deux minutes. Toutes les informations restent confidentielles.</p>{qform("p", inline=True)}</div></div>
      <div class="col-lg-5">
        <div class="card-bk card-dark mb-4 rv d1" id="rdv"><div class="ico"><i class="bi bi-calendar-check"></i></div><h3>Réserver un rendez-vous</h3><p class="mb-3">Un échange de 30 minutes en visio ou dans nos bureaux, gratuit et confidentiel.</p>{booking}</div>
        {kit}
        <div class="mt-4 rv d3"><h3 class="h6 kicker">Presse, partenariats, candidatures</h3><p class="mb-0"><a href="mailto:{C["email"]}">{C["email"]}</a></p></div>
      </div>
    </div>
  </div>
</section>
<section class="pb-5"><div class="container"><div class="map-ph real rv">
  <iframe class="map-frame" title="Plan d'accès : Abidjan" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=-4.0330%2C5.3110%2C-4.0030%2C5.3380&amp;layer=mapnik&amp;marker=5.3245%2C-4.0185"></iframe>
  <div class="card-map"><strong style="color:var(--brun)">BOMOKO</strong><br><span class="small text-muted">{C["address"]}, Abidjan</span><br><a class="fw-semibold d-inline-block py-1" href="https://www.openstreetmap.org/?mlat=5.3245&amp;mlon=-4.0185#map=16/5.3245/-4.0185" target="_blank" rel="noopener">Agrandir la carte <i class="bi bi-box-arrow-up-right"></i></a></div>
</div><p class="small text-muted mt-2">Carte OpenStreetMap centrée sur le Plateau : placer le repère sur l'entrée exacte de l'Immeuble Longchamp.</p></div></section>
'''
PAGES["contact"] = page("contact", "Contact – Agence de communication à Abidjan | BOMOKO",
    "Contactez BOMOKO à Abidjan : formulaire, téléphone, WhatsApp, e-mail et prise de rendez-vous.",
    contact, current="contact",
    hero=page_hero("Contact", 'Parlons de <span class="gold">votre projet</span>.',
                   "Immeuble Longchamp, Plateau, Abidjan. Par formulaire, e-mail, WhatsApp ou en rendez-vous.", [(None, "Contact")], img0="telephone",
                   more=[("reunion", "Rendez-vous", 'Un premier échange de <span class="gold">30 minutes</span>.', "Gratuit et confidentiel, en visio ou dans nos bureaux d'Abidjan."),
                         ("abidjan_lagune", "Nous trouver", 'Basés à <span class="gold">Abidjan</span>.', "Au cœur de l'Afrique de l'Ouest, à l'écoute de tout le continent.")]))

# ------------------------------------------------------------------ PAGES LÉGALES
T = lambda s: f'<span class="todo">[{s}]</span>'
legal = f'''<section class="section"><div class="container"><div class="legal prose">
<h2>Éditeur du site</h2><p>BOMOKO, {T("forme juridique")} au capital de {T("montant")} FCFA, immatriculée au RCCM d'Abidjan sous le numéro {T("RCCM")}, compte contribuable {T("NCC")}.<br>Siège social : {CONFIG["address"]}, Abidjan, Côte d'Ivoire.<br>Téléphone : {CONFIG["phone_display"]} · E-mail : {CONFIG["email"]}</p>
<h2>Directeur de la publication</h2><p>{T("Prénom Nom, fonction")}</p>
<h2>Hébergement</h2><p>{T("Nom de l'hébergeur, adresse, téléphone")}</p>
<h2>Propriété intellectuelle</h2><p>L'ensemble des contenus de ce site (textes, logos, visuels, vidéos) est la propriété de BOMOKO ou de ses clients et partenaires, et ne peut être reproduit sans autorisation écrite préalable. Les logos clients sont publiés avec leur accord.</p>
<h2>Crédits</h2><p>Conception et réalisation : BOMOKO. Photographies : {T("crédits")}.</p>
<h2>Responsabilité</h2><p>BOMOKO s'efforce de fournir des informations exactes et à jour, sans pouvoir garantir l'absence d'erreurs. Les liens vers des sites tiers n'engagent pas sa responsabilité.</p>
</div></div></section>'''
PAGES["mentions-legales"] = page("mentions-legales", "Mentions légales | BOMOKO", "Mentions légales du site bomoko-africa.com : éditeur, directeur de la publication, hébergeur, propriété intellectuelle et crédits.", legal,
    hero=page_hero("Informations légales", "Mentions légales", "Informations relatives à l'éditeur et à l'hébergement du site.", [(None, "Mentions légales")], img0="abidjan_tours", compact=True))

privacy = f'''<section class="section"><div class="container"><div class="legal prose">
<div class="callout">Texte de base à faire valider par un juriste, au regard de la loi ivoirienne n° 2013-450 relative à la protection des données à caractère personnel et des exigences de l'ARTCI.</div>
<h2>Responsable du traitement</h2><p>BOMOKO, {CONFIG["address"]}, Abidjan — contact : {CONFIG["email"]}</p>
<h2>Données collectées</h2><ul><li><strong>Formulaire de contact</strong> : nom, structure, e-mail, téléphone, type de structure, budget indicatif, échéance, message.</li><li><strong>Newsletter</strong> : adresse e-mail.</li><li><strong>Mesure d'audience</strong> : données de navigation anonymisées (Google Analytics 4), après votre consentement.</li></ul>
<h2>Finalités</h2><p>Répondre à vos demandes, vous adresser notre newsletter si vous y êtes inscrit·e, et mesurer la fréquentation du site pour l'améliorer.</p>
<h2>Durée de conservation</h2><p>Demandes de contact : 3 ans après le dernier échange. Newsletter : jusqu'à votre désinscription. Mesure d'audience : 13 mois.</p>
<h2>Destinataires</h2><p>Vos données sont destinées à l'équipe BOMOKO et ne sont jamais vendues. Elles peuvent être traitées par nos prestataires techniques ({T("hébergeur, outil d'e-mailing")}).</p>
<h2>Vos droits</h2><p>Vous disposez d'un droit d'accès, de rectification, d'opposition et de suppression de vos données. Pour l'exercer : {CONFIG["email"]}.</p>
<h2>Cookies</h2><p>Les cookies de mesure d'audience ne sont déposés qu'après votre accord. Vous pouvez modifier votre choix à tout moment depuis le bandeau de gestion des cookies.</p>
</div></div></section>'''
PAGES["confidentialite"] = page("confidentialite", "Politique de confidentialité | BOMOKO", "Comment BOMOKO collecte, utilise et protège vos données personnelles : formulaire de contact, newsletter, mesure d'audience et cookies.", privacy,
    hero=page_hero("Informations légales", "Politique de confidentialité", "Formulaire, newsletter et cookies : ce que nous collectons et pourquoi.", [(None, "Politique de confidentialité")], img0="redaction", compact=True))

# ------------------------------------------------------------------ PLAN DU SITE
col = lambda t, items: f'<div class="col-sm-6 col-lg-3 sitemap-col"><h2>{t}</h2><ul>' + "".join(f'<li><a href="{h}">{l}</a></li>' for h, l in items) + "</ul></div>"
sitemap = '<section class="section"><div class="container"><div class="row g-5">' + \
    col("L'agence", [("index.html", "Accueil"), ("agence.html", "L'agence"), ("agence.html#mission", "Mission"), ("agence.html#vision", "Vision"), ("agence.html#valeur", "Valeur ajoutée"), ("agence.html#offre", "Offre"), ("agence.html#presence", "Présence")]) + \
    col("Expertises", [("expertises.html", "Toutes les expertises")] + [(f"expertise-{e['slug']}.html", e["name"]) for e in EXP]) + \
    col("Preuves", [("references.html", "Références"), ("equipe.html", "Équipe"), ("equipe.html#recrutement", "Nous rejoindre"), ("analyses.html", "Analyses"), ("article.html", "Article (modèle)")]) + \
    col("Contact & légal", [("contact.html", "Contact"), ("contact.html#rdv", "Rendez-vous"), ("mentions-legales.html", "Mentions légales"), ("confidentialite.html", "Politique de confidentialité")]) + \
    '</div></div></section>'
PAGES["plan-du-site"] = page("plan-du-site", "Plan du site | BOMOKO", "Plan du site bomoko-africa.com : toutes les pages de l'agence, des expertises, des références, de l'équipe et des analyses.", sitemap,
    hero=page_hero("Navigation", "Plan du site", "Toutes les pages de bomoko-africa.com.", [(None, "Plan du site")], img0="abidjan_toits", compact=True))

# ------------------------------------------------------------------ 404
e404 = '''<section class="e404"><div><div class="code">[404]</div><h1 class="h2 mt-3">Cette page n'existe pas (ou plus).</h1>
<p style="color:rgba(255,255,255,.75)">Le site a été entièrement refondu : certaines adresses ont changé.</p>
<div class="d-flex flex-wrap gap-3 justify-content-center mt-4"><a href="index.html" class="btn btn-or">Retour à l'accueil</a><a href="contact.html" class="btn btn-ghost">Nous contacter</a></div></div></section>'''
PAGES["404"] = page("404", "Page introuvable | BOMOKO", "Cette page n'existe pas.", e404, no_footer=True)
