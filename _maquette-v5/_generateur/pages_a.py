"""Accueil, L'agence, Expertises et pages détail."""
from layout import *

PAGES = {}

# L'accueil est généré dans pages_c.py

# ------------------------------------------------------------------ L'AGENCE
# Carte à points de l'Afrique — siège à Abidjan + pays des références de la plaquette (RDC, Congo, Guinée)
AFRICA = [
 "......xxxxxxx.........", ".....xxxxxxxxxxx......", "....xxxxxxxxxxxxx.....", "...xxxxxxxxxxxxxxx....",
 "..xxxxxxxxxxxxxxxxx...", "..xxxxxxxxxxxxxxxxxx..", ".xxxxxxxxxxxxxxxxxxx..", ".xxxxxxxxxxxxxxxxxxxx.",
 "..xxxxxxxxxxxxxxxxxxxx", "...xxHxxxxxxxxxxxxxxx.", "....xxxxxxxxxxxxxxxx..", ".........xxxxxxxxxx...",
 ".........xxxxxxxxxx...", "..........xxxxxxxxx...", "..........xxxxxxxx.x..", "...........xxxxxxx.x..",
 "...........xxxxxx..x..", "...........xxxxxx.....", "...........xxxxx......", "............xxxx......",
 "............xxx.......", ".............x........"]
ON = {(9, 2), (9, 3), (11, 10), (11, 12), (12, 12), (12, 13), (13, 12)}
dots = ""
for r, row in enumerate(AFRICA):
    for c, ch in enumerate(row):
        if ch == "H": dots += '<i class="hq" title="Abidjan"></i>'
        elif ch == "x": dots += '<i class="on"></i>' if (r, c) in ON else "<i></i>"
        else: dots += '<i class="x"></i>'

from content import MISSION, MISSION_2, VISION_INTRO, VISION, VALEUR, OFFRE, OFFRE_INTRO, CLIENTS, PAYS


def offre_html(cols="col-lg-4"):
    out = ""
    for i, (ic, title, items) in enumerate(OFFRE):
        li = "".join(f'<li><strong>{t}</strong>{" : " + d if d else ""}</li>' for t, d in items)
        out += f'''<div class="{cols} rv d{i}"><div class="offer-col{" dark" if i == 1 else ""}">
  <div class="ico"><i class="bi bi-{ic}" aria-hidden="true"></i></div><h3>{title}</h3><ul class="offer-list">{li}</ul></div></div>'''
    return f'<div class="row g-4">{out}</div>'


def logo_strip(n=12, title="Ils nous ont fait confiance"):
    items = "".join(f'<li><img src="assets/img/clients/{f}.webp" alt="{name}" loading="lazy" decoding="async"></li>' for _, f, name, _ in CLIENTS[:n])
    return f'''<section class="section-sm bg-white"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><h2 class="h4 mb-0">{title}</h2><a class="link-arrow" href="references.html">Nos {len(CLIENTS)} références <i class="bi bi-arrow-right"></i></a></div>
  <ul class="client-row">{items}</ul></div></section>'''


# ------------------------------------------------------------------ L'AGENCE
vision_items = "".join(f'''<li class="rv d{min(i, 3)}"><span class="vnum">0{i + 1}</span><div><h3>{t}</h3><p>{d}</p></div></li>''' for i, (t, d) in enumerate(VISION))
valeur = "".join(f'''<div class="col-md-4 rv d{i}"><div class="card-bk"><div class="ico"><i class="bi bi-{ic}" aria-hidden="true"></i></div><h3>{t}</h3><p>{d}</p></div></div>''' for i, (ic, t, d) in enumerate(VALEUR))

agence = f'''
<nav class="subnav" aria-label="Sur cette page"><div class="container">
  <a href="#mission">Mission</a><a href="#vision">Vision</a><a href="#valeur">Valeur ajoutée</a><a href="#offre">Offre</a><a href="#presence">Présence</a><a href="#marque">Notre marque</a>
</div></nav>

<section class="section" id="mission">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame">{pimg("art_portrait", "ratio-45", sizes="(min-width: 992px) 40vw, 100vw")}</figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true">Mission</span>
      <span class="kicker rv">Notre mission</span>
      <h2 class="h-section rv d1">Structurer votre image de marque, <em>promouvoir votre vision</em>.</h2>
      <div class="prose rv d2"><p>{MISSION}</p><p>{MISSION_2}</p>
      <p>Bomoko signifie « l'unité ». C'est notre méthode autant que notre nom : relier institutions, entreprises et citoyens autour de messages que chacun peut comprendre et faire siens.</p></div>
    </div>
  </div></div>
</section>

<section class="section figures on-dark trame-dark" id="vision">
  <div class="container position-relative"><div class="row g-4 g-lg-5">
    <div class="col-lg-4">
      <span class="kicker rv">Notre vision</span>
      <h2 class="h-section text-white rv d1">Accompagner un <em>changement de paradigme</em></h2>
      <p class="rv d2" style="color:rgba(255,255,255,.8)">{VISION_INTRO}</p>
      <figure class="art-frame mt-4 d-none d-lg-block rv d3">{pimg("art_jaune", "ratio-45", sizes="30vw")}</figure>
    </div>
    <div class="col-lg-8"><ol class="vision-list">{vision_items}</ol></div>
  </div></div>
</section>

<section class="section" id="valeur">
  <div class="container">
    <div class="row align-items-end g-3 mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre valeur ajoutée</span>
        <h2 class="h-section rv d1">Pluridisciplinaire, technique, <em>engagée</em>.</h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Trois raisons de confier votre communication à BOMOKO.</p></div>
    </div>
    <div class="row g-4">{valeur}</div>
  </div>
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

<section class="section" id="presence">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5">
      <span class="kicker rv">Présence</span>
      <h2 class="h-section rv d1">Depuis Abidjan, <em>en Afrique francophone et au-delà</em></h2>
      <p class="sub rv d2">Notre siège est à l'Immeuble Longchamp, au Plateau. Nos références couvrent notamment la Côte d'Ivoire, la République démocratique du Congo, le Congo et la Guinée, ainsi que des partenaires de la coopération internationale.</p>
      <div class="country-list rv d3"><span class="hq">Côte d'Ivoire · Siège</span>{"".join(f"<span>{p}</span>" for p in PAYS[1:])}</div>
    </div>
    <div class="col-lg-7 rv d1"><div class="presence"><div class="dots-map" role="img" aria-label="Carte de l'Afrique : siège à Abidjan, références en RD Congo, au Congo et en Guinée">{dots}</div></div></div>
  </div></div>
</section>

<section class="section bg-white" id="marque">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-6 rv"><div class="brand-panel trame-dark"><img src="assets/img/logo/bomoko-logo-blanc.svg" alt="Logo BOMOKO" width="320" height="66"></div></div>
    <div class="col-lg-6">
      <span class="kicker rv">Notre marque</span>
      <h2 class="h-section rv d1">Des crochets pour <em>mettre en exergue</em></h2>
      <div class="prose rv d2">
        <p>Les crochets de notre logo symbolisent la mise en valeur de nos clients. Les trois O se lisent de gauche à droite comme une prestation : le premier, vide, représente la problématique ; le deuxième, marqué d'un point central, le fait de la cibler ; le troisième, plein, la solution.</p>
        <p>Le marron évoque la terre, la fiabilité et la durabilité ; le doré, la valeur et le prestige. Notre trame graphique associe l'ADN, celui des idées stratégiques de nos clients, et le cauri, référence africaine.</p>
      </div>
    </div>
  </div></div>
</section>
''' + logo_strip() + end_cta("Envie de travailler avec une équipe qui connaît vos réalités ?")
PAGES["agence"] = page("agence", "L'agence : mission, vision et offre | BOMOKO",
    "BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan : notre mission, notre vision, notre valeur ajoutée et notre offre.",
    agence, current="agence", spy=True,
    hero=page_hero("L'agence", 'Une agence multiculturelle à vocation <span class="gold">panafricaine</span>.',
                   "Basée à Abidjan, BOMOKO construit des stratégies de communication à forte dimension éditoriale pour rayonner en Afrique francophone et au-delà.",
                   [(None, "L'agence")], img0="abidjan_tours",
                   more=[("equipe_femmes", "Multiculturelle", 'Une équipe forgée sur <span class="gold">plusieurs continents</span>.', "Conseil en communication, projets institutionnels et de développement : des parcours complémentaires au service de vos enjeux."),
                         ("abidjan_rue", "Notre vision", "Il ne s'agit plus de déclarer, mais de <span class='gold'>démontrer</span>.", "Une communication inclusive, pédagogique et démonstrative, pour proposer et convaincre.")]))

# ------------------------------------------------------------------ EXPERTISES (données — plaquette p.3)
EXP = [
 dict(slug="creation-de-sens", n="01", pilier="Identité", icon="fingerprint", img="concertation", img2="communaute", img3="mains", name="Création de sens",
  hook="Donner du sens à vos engagements et à vos décisions.",
  intro="Une réforme, une politique publique, un partenariat public-privé ou une politique RSE n'ont de valeur que s'ils sont compris et portés par leurs publics. Nous construisons l'identité de vos engagements : le récit qui les relie à des valeurs, des preuves et des bénéfices concrets.",
  services=[
   ("heart", "Politique de mécénat", "Définir une politique de mécénat cohérente avec votre identité et la valoriser sans tomber dans l'autopromotion.", "doctrine de mécénat, critères de sélection, bilan d'impact"),
   ("arrow-repeat", "Réforme des institutions publiques", "Expliquer le pourquoi avant le comment : construire le récit d'une réforme et préparer ceux qui la portent.", "plateforme de messages, plan de communication, kit porte-parole"),
   ("megaphone", "Promotion de politiques publiques", "Rendre une politique publique visible et appropriable par les publics qu'elle concerne, dans les capitales comme dans les territoires.", "campagnes, contenus pédagogiques, relais locaux"),
   ("diagram-3", "Partenariats public-privé (PPP)", "Aligner les messages de partenaires aux intérêts différents et rendre compte de la valeur créée pour la collectivité.", "charte éditoriale commune, gouvernance des prises de parole"),
   ("tree", "Responsabilité sociétale (RSE)", "Faire de votre démarche RSE la base d'un ancrage durable, avec des preuves plutôt que des promesses.", "stratégie RSE, rapport RSE, communication interne"),
   ("gem", "Valorisation du patrimoine matériel et immatériel", "Révéler la valeur d'un patrimoine et en faire un atout d'attractivité et de fierté.", "récit patrimonial, expositions, contenus éditoriaux")],
  publics="Ministères, agences publiques, collectivités, directions RSE, fondations",
  s2=("Identité", 'Des engagements qui ont du <span class="gold">sens</span>.', "Mécénat, RSE, patrimoine : des engagements reliés à vos valeurs et à des preuves."),
  s3=("Politiques publiques", 'Des réformes <span class="gold">comprises</span>, donc portées.', "Nous traduisons les décisions publiques en récits que chacun peut s'approprier.")),
 dict(slug="communication-a-impact", n="02", pilier="Image", icon="megaphone", img="pupitre", img2="dirigeant_ville", img3="interview", name="Communication à impact",
  hook="Une image qui inspire confiance, dans les moments qui comptent.",
  intro="Développer une activité, installer la réputation d'un dirigeant, d'une institution ou d'un pays, conduire le changement, traverser une crise : ces moments se préparent. Nous concevons et coordonnons des dispositifs qui transforment durablement l'image perçue.",
  services=[
   ("graph-up-arrow", "Business development", "Accompagner le développement de votre activité par une communication qui ouvre les bonnes portes.", "positionnement, argumentaires, supports de présentation"),
   ("person-badge", "Branding personnel", "Construire une prise de parole crédible et cohérente pour un dirigeant ou une personnalité publique.", "positionnement, media training, ligne éditoriale"),
   ("bank2", "Branding institutionnel", "Clarifier l'identité et l'image d'une institution auprès de ses publics et de ses partenaires.", "plateforme de marque, architecture des messages"),
   ("flag", "Country branding", "Affirmer l'image d'un pays ou d'un territoire auprès des investisseurs, des partenaires et des visiteurs.", "plateforme de marque territoriale, campagnes d'attractivité"),
   ("arrow-left-right", "Gestion du changement", "Faire comprendre et accepter une transformation, en interne comme en externe.", "plan de conduite du changement, outils de dialogue"),
   ("people", "Employee advocacy", "Faire de vos collaborateurs les premiers ambassadeurs de votre organisation.", "programme ambassadeurs, formation, contenus partageables"),
   ("shield-exclamation", "Communication de crise", "Anticiper, réagir dans les premières heures et reconstruire la confiance.", "cellule de crise, scénarios, messages, veille"),
   ("newspaper", "Relations publiques", "Entretenir des relations de confiance avec les médias, les leaders d'opinion et les parties prenantes.", "relations presse, événements, rencontres")],
  publics="Dirigeants, personnalités publiques, institutions, gouvernements, entreprises",
  s2=("Image", 'Une parole <span class="gold">attendue</span>, pas subie.', "Branding personnel, institutionnel et country branding : nous préparons chaque prise de parole."),
  s3=("Crise", 'Les premières heures <span class="gold">décident</span> de tout.', "Cellule de crise, scénarios, messages prêts : la réactivité s'organise avant d'être nécessaire.")),
 dict(slug="production-de-contenu", n="03", pilier="Influence", icon="pen", img="tournage", img2="redaction", img3="camera", name="Production de contenu",
  hook="Des contenus qui démontrent, inspirent et engagent.",
  intro="Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre. Nous écrivons, concevons et diffusons des contenus inclusifs, pédagogiques et démonstratifs, sur tous les supports, média et hors média.",
  services=[
   ("book", "Storytelling et plaidoyers", "Construire un récit fort et des argumentaires qui convainquent décideurs, bailleurs et opinion publique.", "récit de marque, notes de plaidoyer, tribunes, discours"),
   ("mortarboard", "Contenus didactiques et pédagogiques", "Rendre accessibles des sujets complexes : réformes, procédures, programmes techniques.", "guides, fiches pratiques, vidéos explicatives"),
   ("house-heart", "Maison des valeurs", "Formaliser la mission, la vision et les valeurs qui guident votre organisation.", "plateforme de marque, ateliers de co-construction"),
   ("palette", "Image de marque", "Une identité visuelle et éditoriale cohérente, de la charte graphique au ton de voix.", "charte graphique, charte éditoriale, supports"),
   ("phone", "Influence digitale", "Une présence sur les réseaux sociaux qui informe et engage, avec les bons relais et les bons formats.", "ligne éditoriale, animation, relation influenceurs, reporting"),
   ("broadcast", "Campagnes médias et hors médias", "Concevoir et coordonner des campagnes qui touchent vos publics là où ils sont.", "plan médias, création, coordination, bilan")],
  publics="Institutions, bailleurs et ONG, entreprises, dirigeants",
  s2=("Influence", 'Démontrer et proposer pour <span class="gold">convaincre</span>.', "Storytelling, plaidoyers, contenus pédagogiques : une écriture claire pour des sujets complexes."),
  s3=("Médias et hors médias", 'Être présent là où sont <span class="gold">vos publics</span>.', "Influence digitale, campagnes médias et hors médias, coordonnées de bout en bout.")),
]
NB_SERVICES = sum(len(e["services"]) for e in EXP)

# ------------------------------------------------------------------ EXPERTISES (vue d'ensemble)
rows = ""
for i, e in enumerate(EXP):
    tags = "".join(f"<span>{s[1]}</span>" for s in e["services"])
    order = " order-lg-2" if i % 2 else ""
    rows += f'''<div class="exp-row"><div class="row g-4 g-lg-5 align-items-center">
  <div class="col-lg-5{order} rv">{pimg(e["img"], "ratio-43", tint=True)}</div>
  <div class="col-lg-7 rv d1">
    <span class="pilier"><span class="big-n" aria-hidden="true">{e["n"]}</span>{e["pilier"]}</span>
    <h2 class="h3 mt-2">{e["name"]}</h2>
    <p class="sub">{e["intro"]}</p>
    <div class="tag-list">{tags}</div>
    <a class="btn btn-brun" href="expertise-{e["slug"]}.html">Découvrir l'expertise <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</div></div>'''

exp_over = f'''
<section class="section pb-3"><div class="container">
  <div class="pillars rv">{"".join(f'<a href="expertise-{e["slug"]}.html"><i class="bi bi-{e["icon"]}" aria-hidden="true"></i><strong>{e["pilier"]}</strong><span>{e["name"]}</span></a>' for e in EXP)}</div>
  {rows}
</div></section>

<section class="section bg-white" id="offre">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span>
        <h2 class="h-section rv d1">Comment nous <em>vous accompagnons</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">{OFFRE_INTRO}</p></div>
    </div>
    {offre_html()}
  </div>
</section>

<section class="section">
  <div class="container">
    <span class="kicker rv">Pour qui</span>
    <h2 class="h-section rv d1 mb-5">Des publics <em>exigeants</em>, des enjeux différents</h2>
    <div class="row g-4">
      <div class="col-md-6 col-lg-3 rv"><div class="card-bk"><div class="ico"><i class="bi bi-bank2" aria-hidden="true"></i></div><h3>Institutions publiques</h3><p>Ministères, administrations, agences : réformes, politiques publiques, communication de crise.</p></div></div>
      <div class="col-md-6 col-lg-3 rv d1"><div class="card-bk"><div class="ico"><i class="bi bi-globe-europe-africa" aria-hidden="true"></i></div><h3>Coopération &amp; développement</h3><p>Agences de coopération, programmes, ONG : plaidoyer, visibilité des projets, rapports.</p></div></div>
      <div class="col-md-6 col-lg-3 rv d2"><div class="card-bk"><div class="ico"><i class="bi bi-buildings" aria-hidden="true"></i></div><h3>Entreprises</h3><p>Directions générales, communication et RSE : image de marque, RSE, relations publiques.</p></div></div>
      <div class="col-md-6 col-lg-3 rv d3"><div class="card-bk"><div class="ico"><i class="bi bi-person-badge" aria-hidden="true"></i></div><h3>Décideurs &amp; territoires</h3><p>Dirigeants, personnalités, pays et territoires : branding personnel et country branding.</p></div></div>
    </div>
  </div>
</section>

<section class="section bg-white">
  <div class="container"><div class="row g-4 g-lg-5">
    <div class="col-lg-4"><span class="kicker rv">Questions fréquentes</span><h2 class="h-section rv d1">Avant de nous <em>contacter</em></h2></div>
    <div class="col-lg-8"><div class="accordion faq rv d1" id="faqExp">
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f1">Intervenez-vous hors de Côte d'Ivoire ?</button></h3><div id="f1" class="accordion-collapse collapse" data-bs-parent="#faqExp"><div class="accordion-body">Oui. Notre siège est à Abidjan et nos références couvrent notamment la RD Congo, le Congo et la Guinée. Notre vocation est panafricaine : nous accompagnons ceux qui veulent rayonner en Afrique francophone et au-delà.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f2">Votre accompagnement est-il ponctuel ou permanent ?</button></h3><div id="f2" class="accordion-collapse collapse" data-bs-parent="#faqExp"><div class="accordion-body">Les deux. Notre offre est adaptable et modulable selon vos objectifs, vos besoins et le moment : une mission précise (audit, campagne, crise) ou un accompagnement continu.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f3">Par quoi commence une collaboration ?</button></h3><div id="f3" class="accordion-collapse collapse" data-bs-parent="#faqExp"><div class="accordion-body">Par la détermination de votre profil : audits internes et externes d'image et de réputation, analyse situationnelle et veille média. La stratégie et le plan d'actions en découlent.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f4">Travaillez-vous avec les organisations internationales ?</button></h3><div id="f4" class="accordion-collapse collapse" data-bs-parent="#faqExp"><div class="accordion-body">Oui. Nos références comptent notamment la Coopération allemande, Expertise France et le programme Water and Energy for Food.</div></div></div>
    </div></div>
  </div></div>
</section>
''' + end_cta()
PAGES["expertises"] = page("expertises", "Nos expertises : identité, image, influence | BOMOKO",
    "Création de sens, communication à impact, production de contenu : les trois piliers de BOMOKO pour institutions, entreprises et décideurs.",
    exp_over, current="expertises",
    hero=page_hero("Expertises", 'Trois piliers au cœur de <span class="gold">stratégies africaines</span>.',
                   "Identité, image, influence : de la création de sens à la production de contenu, nous couvrons toute la chaîne de la communication.",
                   [(None, "Expertises")], img0="panel",
                   more=[("pupitre", "Image", 'Une image qui inspire <span class="gold">confiance</span>.', "Branding personnel, institutionnel et country branding, gestion du changement, communication de crise."),
                         ("tournage", "Influence", 'Des contenus qui <span class="gold">démontrent</span>.', "Storytelling, plaidoyers, contenus pédagogiques, influence digitale, campagnes médias et hors médias.")]))

# ------------------------------------------------------------------ EXPERTISE (détail)
for i, e in enumerate(EXP):
    svc_html = "".join(f'''<div class="svc spy" id="s{j}"><div class="ico"><i class="bi bi-{ic}" aria-hidden="true"></i></div><div>
      <h3>{t}</h3><p>{d}</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : {lv}</span></div></div>'''
        for j, (ic, t, d, lv) in enumerate(e["services"]))
    side = "".join(f'<li><a href="#s{j}">{s[1]}</a></li>' for j, s in enumerate(e["services"]))
    others = "".join(f'''<div class="col-md-6 rv"><a href="expertise-{o["slug"]}.html" class="exp-card">
      <span class="exp-num">[ {o["n"]} · {o["pilier"]} ]</span><div class="exp-ico"><i class="bi bi-{o["icon"]}" aria-hidden="true"></i></div>
      <h3>{o["name"]}</h3><p class="text-muted mb-3">{o["hook"]}</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div>'''
        for o in EXP if o is not e)
    meta = f'''<div class="hero-meta"><div><small>Pilier</small><span>{e["pilier"]}</span></div><div><small>Pour qui</small><span>{e["publics"]}</span></div><div><small>Format</small><span>Ponctuel ou continu</span></div></div>'''
    body = f'''
<section class="section">
  <div class="container"><div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <p class="sub rv" style="max-width:none;font-size:1.25rem;color:var(--encre)">{e["intro"]}</p>
      <h2 class="h-section rv mt-5">Ce que nous <em>faisons</em></h2>
      <div class="rv">{svc_html}</div>
    </div>
    <aside class="col-lg-4"><div class="side-box">
      <p class="kicker mb-3">Sur cette page</p>
      <ul class="side-nav">{side}</ul>
      <div class="side-cta"><h2 class="h5 text-white">Un projet en {e["name"].lower()} ?</h2><p>Parlons de vos objectifs : nous vous proposons un accompagnement ponctuel ou continu.</p>
        <button class="btn btn-or w-100" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons-en</button></div>
    </div></aside>
  </div></div>
</section>

<section class="section bg-white">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre méthode</span><h2 class="h-section rv d1">Du diagnostic à <em>l'impact</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">{OFFRE_INTRO}</p></div>
    </div>
    {offre_html()}
  </div>
</section>
''' + logo_strip(10) + f'''
<section class="section">
  <div class="container">
    <span class="kicker rv">Nos autres piliers</span>
    <div class="row g-4 mt-2">{others}</div>
  </div>
</section>
''' + end_cta()
    PAGES[f"expertise-{e['slug']}"] = page(f"expertise-{e['slug']}", f"{e['name']} ({e['pilier']}) | BOMOKO, Abidjan",
        f"{e['name']} : {e['hook']} L'accompagnement de BOMOKO, agence de communication à Abidjan.",
        body, current="expertises", spy=True,
        hero=page_hero(f"Pilier {e['n']} · {e['pilier']}", f'<span class="gold">{e["name"]}</span>', e["hook"],
                       [("expertises.html", "Expertises"), (None, e["name"])], meta, img0=e["img"],
                       more=[(e["img2"],) + e["s2"], (e["img3"],) + e["s3"]]))
