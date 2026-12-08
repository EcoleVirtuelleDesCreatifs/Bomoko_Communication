@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Pilier 03 · Influence – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li><a href="{{ route('expertises') }}">Expertises</a></li><li aria-current="page">Production de contenu</li></ol></nav></div></div>
  <div id="hs5" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Tournage vidéo en studio" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Pilier 03 · Influence</span>
    <h1 class="anim a2"><span class="gold">Production de contenu</span></h1>
    <p class="lead anim a3">Des contenus qui démontrent, inspirent et engagent.</p>
    
    <div class="anim a4"><div class="hs-meta"><div><small>Pilier</small><span>Influence</span></div><div><small>Pour qui</small><span>Institutions, bailleurs et ONG, entreprises, dirigeants</span></div><div><small>Format</small><span>Ponctuel ou continu</span></div></div></div>
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Professionnelle rédigeant sur ordinateur" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Influence</span>
    <h2 class="hs-title anim a2">Démontrer et proposer pour <span class="gold">convaincre</span>.</h2>
    <p class="lead anim a3">Storytelling, plaidoyers, contenus pédagogiques : une écriture claire pour des sujets complexes.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1612548403247-aa2873e9422d?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1612548403247-aa2873e9422d?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1612548403247-aa2873e9422d?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1612548403247-aa2873e9422d?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Caméra professionnelle sur trépied" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Médias et hors médias</span>
    <h2 class="hs-title anim a2">Être présent là où sont <span class="gold">vos publics</span>.</h2>
    <p class="lead anim a3">Influence digitale, campagnes médias et hors médias, coordonnées de bout en bout.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Pilier 03 · Influence</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Influence</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Médias et hors médias</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section">
  <div class="container"><div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <p class="sub rv" style="max-width:none;font-size:1.25rem;color:var(--encre)">Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre. Nous écrivons, concevons et diffusons des contenus inclusifs, pédagogiques et démonstratifs, sur tous les supports, média et hors média.</p>
      <h2 class="h-section rv mt-5">Ce que nous <em>faisons</em></h2>
      <div class="rv"><div class="svc spy" id="s0"><div class="ico"><i class="bi bi-book" aria-hidden="true"></i></div><div>
      <h3>Storytelling et plaidoyers</h3><p>Construire un récit fort et des argumentaires qui convainquent décideurs, bailleurs et opinion publique.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : récit de marque, notes de plaidoyer, tribunes, discours</span></div></div><div class="svc spy" id="s1"><div class="ico"><i class="bi bi-mortarboard" aria-hidden="true"></i></div><div>
      <h3>Contenus didactiques et pédagogiques</h3><p>Rendre accessibles des sujets complexes : réformes, procédures, programmes techniques.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : guides, fiches pratiques, vidéos explicatives</span></div></div><div class="svc spy" id="s2"><div class="ico"><i class="bi bi-house-heart" aria-hidden="true"></i></div><div>
      <h3>Maison des valeurs</h3><p>Formaliser la mission, la vision et les valeurs qui guident votre organisation.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plateforme de marque, ateliers de co-construction</span></div></div><div class="svc spy" id="s3"><div class="ico"><i class="bi bi-palette" aria-hidden="true"></i></div><div>
      <h3>Image de marque</h3><p>Une identité visuelle et éditoriale cohérente, de la charte graphique au ton de voix.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : charte graphique, charte éditoriale, supports</span></div></div><div class="svc spy" id="s4"><div class="ico"><i class="bi bi-phone" aria-hidden="true"></i></div><div>
      <h3>Influence digitale</h3><p>Une présence sur les réseaux sociaux qui informe et engage, avec les bons relais et les bons formats.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : ligne éditoriale, animation, relation influenceurs, reporting</span></div></div><div class="svc spy" id="s5"><div class="ico"><i class="bi bi-broadcast" aria-hidden="true"></i></div><div>
      <h3>Campagnes médias et hors médias</h3><p>Concevoir et coordonner des campagnes qui touchent vos publics là où ils sont.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plan médias, création, coordination, bilan</span></div></div></div>
    </div>
    <aside class="col-lg-4"><div class="side-box">
      <p class="kicker mb-3">Sur cette page</p>
      <ul class="side-nav"><li><a href="#s0">Storytelling et plaidoyers</a></li><li><a href="#s1">Contenus didactiques et pédagogiques</a></li><li><a href="#s2">Maison des valeurs</a></li><li><a href="#s3">Image de marque</a></li><li><a href="#s4">Influence digitale</a></li><li><a href="#s5">Campagnes médias et hors médias</a></li></ul>
      <div class="side-cta"><h2 class="h5 text-white">Un projet en production de contenu ?</h2><p>Parlons de vos objectifs : nous vous proposons un accompagnement ponctuel ou continu.</p>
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
      <h3>Création de sens</h3><p class="text-muted mb-3">Donner du sens à vos engagements et à vos décisions.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div><div class="col-md-6 rv"><a href="{{ route('expertises.show', 'communication-a-impact') }}" class="exp-card">
      <span class="exp-num">[ 02 · Image ]</span><div class="exp-ico"><i class="bi bi-megaphone" aria-hidden="true"></i></div>
      <h3>Communication à impact</h3><p class="text-muted mb-3">Une image qui inspire confiance, dans les moments qui comptent.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div></div>
  </div>
</section>
<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Un projet, une réforme, une prise de parole à préparer ?</h2><p class="text-muted mb-0 mt-2">Ponctuel ou continu, un accompagnement adapté à vos objectifs.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
@endsection
