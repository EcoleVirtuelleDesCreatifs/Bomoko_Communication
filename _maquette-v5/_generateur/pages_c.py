"""Accueil — textes repris de la plaquette commerciale BOMOKO 2025."""
import json
from layout import *
from content import POSTS, CLIENTS, PAYS, MISSION, MISSION_2, VISION, OFFRE_INTRO
from pages_b import PAGES, EXP, NB_SERVICES, offre_html

CTA = '<button class="btn btn-or" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>'
hero = hero_slider([
 dict(img="abidjan_lagune", kicker="Agence de communication · Abidjan", label="L'agence",
      title='Structurer votre image. <span class="gold">Promouvoir votre vision.</span>',
      lead="Agence multiculturelle à vocation panafricaine, BOMOKO conçoit des stratégies de communication à forte dimension éditoriale pour rayonner en Afrique francophone et au-delà.",
      buttons=CTA + '<a href="references.html" class="btn btn-ghost">Nos références</a>'),
 dict(img="concertation", kicker="Identité · Création de sens", label="Identité",
      title='Donner du <span class="gold">sens</span> à vos engagements.',
      lead="Réformes des institutions publiques, politiques publiques, PPP, RSE, mécénat, patrimoine : nous relions vos décisions à des valeurs et à des preuves.",
      buttons='<a href="expertise-creation-de-sens.html" class="btn btn-or">Création de sens <i class="bi bi-arrow-right ms-1"></i></a>'),
 dict(img="pupitre", kicker="Image · Communication à impact", label="Image",
      title='Une image qui inspire <span class="gold">confiance</span>.',
      lead="Branding personnel, institutionnel et country branding, gestion du changement, communication de crise, relations publiques.",
      buttons='<a href="expertise-communication-a-impact.html" class="btn btn-or">Communication à impact <i class="bi bi-arrow-right ms-1"></i></a>'),
 dict(img="tournage", kicker="Influence · Production de contenu", label="Influence",
      title='Démontrer et proposer pour <span class="gold">convaincre</span>.',
      lead="Storytelling, plaidoyers, contenus pédagogiques, influence digitale, campagnes médias et hors médias.",
      buttons='<a href="expertise-production-de-contenu.html" class="btn btn-or">Production de contenu <i class="bi bi-arrow-right ms-1"></i></a>'),
], "full", label="Présentation de BOMOKO")

marquee = "".join(f'<li{" aria-hidden=\"true\"" if k >= len(CLIENTS) else ""}><img src="assets/img/clients/{f}.webp" alt="{"" if k >= len(CLIENTS) else name}" loading="lazy" decoding="async"></li>'
                  for k, (_, f, name, _) in enumerate(CLIENTS + CLIENTS))

pillars = "".join(f'''<div class="col-md-6 col-lg-4 rv d{i}"><a href="expertise-{e["slug"]}.html" class="exp-card p-0">
  {pimg(e["img"], "ratio-1610", sizes="(min-width: 992px) 33vw, 100vw")}
  <div class="p-4 pt-3"><span class="exp-num">[ {e["n"]} · {e["pilier"]} ]</span><h3 class="mt-2">{e["name"]}</h3>
  <ul class="exp-list">{"".join(f"<li>{s[1]}</li>" for s in e["services"])}</ul>
  <span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div>''' for i, e in enumerate(EXP))

vision_short = "".join(f'<li><i class="bi bi-check2" aria-hidden="true"></i><div><strong>{t}.</strong> {d.split(". ")[0]}.</div></li>' for t, d in VISION[:3])

client_grid = "".join(f'<li><img src="assets/img/clients/{f}.webp" alt="{name}" loading="lazy" decoding="async"></li>' for _, f, name, _ in CLIENTS[:12])

posts = "".join(f'''<div class="col-md-4 rv d{i}"><a href="article.html" class="post">
  <div class="thumb ph-img">{img(p["img"], "(min-width: 768px) 33vw, 100vw")}</div>
  <span class="cat">{p["label"]}</span><h3>{p["title"]}</h3><time datetime="2026-11">{p["min"]} min de lecture</time></a></div>''' for i, p in enumerate(POSTS[:3]))

body = f'''
<section class="trust" aria-label="Ils nous ont fait confiance">
  <div class="container d-flex flex-column flex-md-row align-items-md-center gap-3 gap-md-5">
    <span class="trust-label">Ils nous ont fait confiance</span>
    <div class="logos flex-grow-1"><ul class="logos-track">{marquee}</ul></div>
  </div>
</section>

<section class="section" id="mission">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-7 order-lg-2">
      <span class="ghost-word" aria-hidden="true">Mission</span>
      <span class="kicker rv">Notre mission</span>
      <h2 class="h-section rv d1">Une communication moderne et inclusive, <em>gage d'un écho durable</em>.</h2>
      <p class="sub rv d2" style="max-width:none">{MISSION}</p>
      <p class="rv d2">{MISSION_2}</p>
      <a href="agence.html" class="link-arrow rv d3">Découvrir l'agence <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="col-lg-5 rv"><figure class="art-frame">{pimg("art_portrait", "ratio-45", sizes="(min-width: 992px) 40vw, 100vw")}</figure></div>
  </div></div>
</section>

<section class="section bg-white trame-light" id="enjeux">
  <div class="container position-relative">
    <div class="row align-items-end mb-5 g-3">
      <div class="col-lg-7"><span class="kicker rv">Vos enjeux</span>
        <h2 class="h-section rv d1">Trois piliers au cœur de <em>stratégies africaines</em>.</h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Identité, image, influence : de la création de sens à la production de contenu, une seule équipe pilote votre communication.</p></div>
    </div>
    <div class="row g-4">{pillars}</div>
  </div>
</section>

<section class="section figures on-dark trame-dark" aria-label="Chiffres clés">
  <div class="container position-relative">
    <span class="kicker rv">En chiffres</span>
    <div class="row g-4 mt-2">
      <div class="col-6 col-lg-3 rv"><div class="fig"><div class="fig-n"><span class="count" data-to="10">0</span>+</div><div class="fig-l">ans d'expériences professionnelles sur le continent</div></div></div>
      <div class="col-6 col-lg-3 rv d1"><div class="fig"><div class="fig-n"><span class="count" data-to="{len(CLIENTS)}">0</span></div><div class="fig-l">références publiques et privées</div></div></div>
      <div class="col-6 col-lg-3 rv d2"><div class="fig"><div class="fig-n">{len(PAYS)}+</div><div class="fig-l">pays : {", ".join(PAYS)}</div></div></div>
      <div class="col-6 col-lg-3 rv d3"><div class="fig"><div class="fig-n"><span class="count" data-to="{NB_SERVICES}">0</span></div><div class="fig-l">savoir-faire, du plaidoyer au country branding</div></div></div>
    </div>
  </div>
</section>

<section class="section" id="vision">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame">{pimg("art_jaune", "ratio-45", sizes="(min-width: 992px) 40vw, 100vw")}</figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true">Vision</span>
      <span class="kicker rv">Notre vision</span>
      <blockquote class="manifesto-quote rv d1 mt-3">Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre.</blockquote>
      <ul class="check-list rv d2">{vision_short}</ul>
      <a href="agence.html#vision" class="link-arrow rv d3">Lire notre vision <i class="bi bi-arrow-right"></i></a>
    </div>
  </div></div>
</section>

<section class="section bg-white" id="offre">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span>
        <h2 class="h-section rv d1">Un accompagnement <em>ponctuel ou continu</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">{OFFRE_INTRO}</p></div>
    </div>
    {offre_html()}
  </div>
</section>

<section class="section" id="references">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div><span class="kicker rv">Collaborations</span><h2 class="h-section rv d1 mb-0">Ce que nous avons <em>accompli ensemble</em></h2></div>
      <a href="references.html" class="link-arrow rv d2">Les {len(CLIENTS)} références <i class="bi bi-arrow-right"></i></a>
    </div>
    <ul class="client-row big rv">{client_grid}</ul>
  </div>
</section>

<section class="section bg-creme-2" id="analyses">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div><span class="kicker rv">Analyses</span><h2 class="h-section rv d1 mb-0">Nos <em>décryptages</em> et tribunes</h2></div>
      <a href="analyses.html" class="link-arrow rv d2">Toutes les analyses <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">{posts}</div>
  </div>
</section>

<section class="cta-gold">
  <div class="container position-relative text-center">
    <h2 class="rv">Rayonnez en Afrique francophone et au-delà.</h2>
    <p class="fs-5 mb-4 rv d1">Parlons de votre image, de votre vision et de vos objectifs.</p>
    <div class="d-flex flex-wrap justify-content-center gap-3 cta-actions rv d2">
      <button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
      <a class="btn btn-wa" href="mailto:{CONFIG["email"]}"><i class="bi bi-envelope me-1" aria-hidden="true"></i> {CONFIG["email"]}</a>
    </div>
  </div>
</section>
'''
org = {"@context": "https://schema.org", "@type": ["Organization", "LocalBusiness"], "name": "BOMOKO",
       "url": SITE, "logo": f"{SITE}/assets/img/logo/bomoko-logo.svg", "image": f"{SITE}/assets/img/og-bomoko.jpg",
       "description": "Agence de communication multiculturelle à vocation panafricaine basée à Abidjan.",
       "address": {"@type": "PostalAddress", "streetAddress": CONFIG["address"], "addressLocality": "Abidjan", "addressCountry": "CI"},
       "email": CONFIG["email"], "areaServed": ["Côte d'Ivoire", "Afrique francophone"]}
ld = f'<script type="application/ld+json">{json.dumps(org, ensure_ascii=False)}</script>\n'
PAGES["index"] = page("index", "BOMOKO, agence de communication à Abidjan",
    "BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan : création de sens, communication à impact et production de contenu.",
    body, hero=hero, extra_head=ld)
