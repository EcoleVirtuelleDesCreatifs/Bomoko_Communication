@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Pilier 02 · Image – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li><a href="{{ route('expertises') }}">Expertises</a></li><li aria-current="page">Communication à impact</li></ol></nav></div></div>
  <div id="hs4" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Microphone prêt pour une prise de parole" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Pilier 02 · Image</span>
    <h1 class="anim a2"><span class="gold">Communication à impact</span></h1>
    <p class="lead anim a3">Une image qui inspire confiance, dans les moments qui comptent.</p>
    
    <div class="anim a4"><div class="hs-meta"><div><small>Pilier</small><span>Image</span></div><div><small>Pour qui</small><span>Dirigeants, personnalités publiques, institutions, gouvernements, entreprises</span></div><div><small>Format</small><span>Ponctuel ou continu</span></div></div></div>
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1521443331827-88ee11ea2706?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1521443331827-88ee11ea2706?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1521443331827-88ee11ea2706?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1521443331827-88ee11ea2706?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Homme d'affaires marchant en ville" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Image</span>
    <h2 class="hs-title anim a2">Une parole <span class="gold">attendue</span>, pas subie.</h2>
    <p class="lead anim a3">Branding personnel, institutionnel et country branding : nous préparons chaque prise de parole.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1573164574230-db1d5e960238?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1573164574230-db1d5e960238?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1573164574230-db1d5e960238?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1573164574230-db1d5e960238?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Veille sur smartphone et ordinateur" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Crise</span>
    <h2 class="hs-title anim a2">Les premières heures <span class="gold">décident</span> de tout.</h2>
    <p class="lead anim a3">Cellule de crise, scénarios, messages prêts : la réactivité s'organise avant d'être nécessaire.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Pilier 02 · Image</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Image</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Crise</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section">
  <div class="container"><div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <p class="sub rv" style="max-width:none;font-size:1.25rem;color:var(--encre)">Développer une activité, installer la réputation d'un dirigeant, d'une institution ou d'un pays, conduire le changement, traverser une crise : ces moments se préparent. Nous concevons et coordonnons des dispositifs qui transforment durablement l'image perçue.</p>
      <h2 class="h-section rv mt-5">Ce que nous <em>faisons</em></h2>
      <div class="rv"><div class="svc spy" id="s0"><div class="ico"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></div><div>
      <h3>Business development</h3><p>Accompagner le développement de votre activité par une communication qui ouvre les bonnes portes.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : positionnement, argumentaires, supports de présentation</span></div></div><div class="svc spy" id="s1"><div class="ico"><i class="bi bi-person-badge" aria-hidden="true"></i></div><div>
      <h3>Branding personnel</h3><p>Construire une prise de parole crédible et cohérente pour un dirigeant ou une personnalité publique.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : positionnement, media training, ligne éditoriale</span></div></div><div class="svc spy" id="s2"><div class="ico"><i class="bi bi-bank2" aria-hidden="true"></i></div><div>
      <h3>Branding institutionnel</h3><p>Clarifier l'identité et l'image d'une institution auprès de ses publics et de ses partenaires.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plateforme de marque, architecture des messages</span></div></div><div class="svc spy" id="s3"><div class="ico"><i class="bi bi-flag" aria-hidden="true"></i></div><div>
      <h3>Country branding</h3><p>Affirmer l'image d'un pays ou d'un territoire auprès des investisseurs, des partenaires et des visiteurs.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plateforme de marque territoriale, campagnes d'attractivité</span></div></div><div class="svc spy" id="s4"><div class="ico"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></div><div>
      <h3>Gestion du changement</h3><p>Faire comprendre et accepter une transformation, en interne comme en externe.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plan de conduite du changement, outils de dialogue</span></div></div><div class="svc spy" id="s5"><div class="ico"><i class="bi bi-people" aria-hidden="true"></i></div><div>
      <h3>Employee advocacy</h3><p>Faire de vos collaborateurs les premiers ambassadeurs de votre organisation.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : programme ambassadeurs, formation, contenus partageables</span></div></div><div class="svc spy" id="s6"><div class="ico"><i class="bi bi-shield-exclamation" aria-hidden="true"></i></div><div>
      <h3>Communication de crise</h3><p>Anticiper, réagir dans les premières heures et reconstruire la confiance.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : cellule de crise, scénarios, messages, veille</span></div></div><div class="svc spy" id="s7"><div class="ico"><i class="bi bi-newspaper" aria-hidden="true"></i></div><div>
      <h3>Relations publiques</h3><p>Entretenir des relations de confiance avec les médias, les leaders d'opinion et les parties prenantes.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : relations presse, événements, rencontres</span></div></div></div>
    </div>
    <aside class="col-lg-4"><div class="side-box">
      <p class="kicker mb-3">Sur cette page</p>
      <ul class="side-nav"><li><a href="#s0">Business development</a></li><li><a href="#s1">Branding personnel</a></li><li><a href="#s2">Branding institutionnel</a></li><li><a href="#s3">Country branding</a></li><li><a href="#s4">Gestion du changement</a></li><li><a href="#s5">Employee advocacy</a></li><li><a href="#s6">Communication de crise</a></li><li><a href="#s7">Relations publiques</a></li></ul>
      <div class="side-cta"><h2 class="h5 text-white">Un projet en communication à impact ?</h2><p>Parlons de vos objectifs : nous vous proposons un accompagnement ponctuel ou continu.</p>
        <button class="btn btn-or w-100" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons-en</button></div>
    </div></aside>
  </div></div>
</section>

<section class="section bg-white">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre méthode</span><h2 class="h-section rv d1">Du diagnostic à <em>l'impact</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Ponctuelle ou continue, notre offre d'accompagnement est adaptable et modulable selon vos objectifs, vos besoins, au moment opportun.</p></div>
    </div>
    <div class="row g-4"><div class="col-lg-4 rv d0"><div class="offer-col">
  <div class="ico"><i class="bi bi-person-check" aria-hidden="true"></i></div><h3>Accompagnement personnalisé</h3><ul class="offer-list"><li><strong>Détermination du profil client</strong> : audits internes et externes d'image et de réputation</li><li><strong>Analyse situationnelle</strong></li><li><strong>Veille média</strong></li><li><strong>Stratégie de communication et plan d'actions</strong> : définition et mise en place</li><li><strong>Coaching</strong> : communication de crise et personal branding</li></ul></div></div><div class="col-lg-4 rv d1"><div class="offer-col dark">
  <div class="ico"><i class="bi bi-pen" aria-hidden="true"></i></div><h3>Impact éditorial</h3><ul class="offer-list"><li><strong>Stratégie à court, moyen et long terme</strong> : notes stratégiques, plan de développement, media training</li><li><strong>Tribunes et plaidoyers</strong></li><li><strong>Communiqués et dossiers de presse</strong></li><li><strong>Supports institutionnels</strong> : rapports annuels, rapports RSE, brochures, guides, études</li><li><strong>Contenus tout support</strong> : à caractère promotionnel, informatif ou didactique</li><li><strong>Storytelling</strong> : inspirer les publics ambassadeurs pour mieux faire comprendre l'ADN et les objectifs de nos clients</li></ul></div></div><div class="col-lg-4 rv d2"><div class="offer-col">
  <div class="ico"><i class="bi bi-broadcast" aria-hidden="true"></i></div><h3>Influence & relations publiques</h3><ul class="offer-list"><li><strong>Diffusion et analyse d'impact des messages</strong> : campagnes médias et mobilisation de relais presse</li><li><strong>Animation des réseaux sociaux</strong></li><li><strong>Relation influenceurs et leaders d'opinion</strong></li><li><strong>Revue de presse et analyse de la performance</strong></li><li><strong>Plans de communication</strong> : coordination et déploiement, internes et externes, média et hors média</li></ul></div></div></div>
  </div>
</section>
<section class="section-sm bg-white"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><h2 class="h4 mb-0">Ils nous ont fait confiance</h2><a class="link-arrow" href="{{ route('references') }}">Nos {{ $clientCount }} références <i class="bi bi-arrow-right"></i></a></div>
  <ul class="client-row">@foreach($homeClients->take(10) as $c)<li><img @if($c->logo_width) width="{{ $c->logo_width }}" height="{{ $c->logo_height }}" @endif src="{{ $c->logoUrl() }}" alt="{{ $c->name }}" loading="lazy" decoding="async"></li>@endforeach</ul></div></section>
<section class="section">
  <div class="container">
    <span class="kicker rv">Nos autres piliers</span>
    <div class="row g-4 mt-2"><div class="col-md-6 rv"><a href="{{ route('expertises.show', 'creation-de-sens') }}" class="exp-card">
      <span class="exp-num">[ 01 · Identité ]</span><div class="exp-ico"><i class="bi bi-fingerprint" aria-hidden="true"></i></div>
      <h3>Création de sens</h3><p class="text-muted mb-3">Donner du sens à vos engagements et à vos décisions.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div><div class="col-md-6 rv"><a href="{{ route('expertises.show', 'production-de-contenu') }}" class="exp-card">
      <span class="exp-num">[ 03 · Influence ]</span><div class="exp-ico"><i class="bi bi-pen" aria-hidden="true"></i></div>
      <h3>Production de contenu</h3><p class="text-muted mb-3">Des contenus qui démontrent, inspirent et engagent.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div></div>
  </div>
</section>
<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Un projet, une réforme, une prise de parole à préparer ?</h2><p class="text-muted mb-0 mt-2">Ponctuel ou continu, un accompagnement adapté à vos objectifs.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
@endsection
