@extends('layouts.site')

@section('hero')
<header class="hs full" aria-roledescription="carrousel" aria-label="Présentation de BOMOKO">
  
  <div id="hs14" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 4">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="La ville vue depuis la lagune" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Agence de communication · Abidjan</span>
    <h1 class="anim a2">Structurer votre image. <span class="gold">Promouvoir votre vision.</span></h1>
    <p class="lead anim a3">Agence multiculturelle à vocation panafricaine, BOMOKO conçoit des stratégies de communication à forte dimension éditoriale pour rayonner en Afrique francophone et au-delà.</p>
    <div class="d-flex flex-wrap gap-3 mt-4 anim a4"><button class="btn btn-or" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button><a href="{{ route('references') }}" class="btn btn-ghost">Nos références</a></div>
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 4">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Groupe réuni autour d'une table" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Identité · Création de sens</span>
    <h2 class="hs-title anim a2">Donner du <span class="gold">sens</span> à vos engagements.</h2>
    <p class="lead anim a3">Réformes des institutions publiques, politiques publiques, PPP, RSE, mécénat, patrimoine : nous relions vos décisions à des valeurs et à des preuves.</p>
    <div class="d-flex flex-wrap gap-3 mt-4 anim a4"><a href="{{ route('expertises.show', 'creation-de-sens') }}" class="btn btn-or">Création de sens <i class="bi bi-arrow-right ms-1"></i></a></div>
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 4">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Microphone prêt pour une prise de parole" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Image · Communication à impact</span>
    <h2 class="hs-title anim a2">Une image qui inspire <span class="gold">confiance</span>.</h2>
    <p class="lead anim a3">Branding personnel, institutionnel et country branding, gestion du changement, communication de crise, relations publiques.</p>
    <div class="d-flex flex-wrap gap-3 mt-4 anim a4"><a href="{{ route('expertises.show', 'communication-a-impact') }}" class="btn btn-or">Communication à impact <i class="bi bi-arrow-right ms-1"></i></a></div>
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="4 sur 4">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Tournage vidéo en studio" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Influence · Production de contenu</span>
    <h2 class="hs-title anim a2">Démontrer et proposer pour <span class="gold">convaincre</span>.</h2>
    <p class="lead anim a3">Storytelling, plaidoyers, contenus pédagogiques, influence digitale, campagnes médias et hors médias.</p>
    <div class="d-flex flex-wrap gap-3 mt-4 anim a4"><a href="{{ route('expertises.show', 'production-de-contenu') }}" class="btn btn-or">Production de contenu <i class="bi bi-arrow-right ms-1"></i></a></div>
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 04</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">L'agence</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Identité</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Image</span></button><button type="button" aria-label="Aller à la diapositive 4"><span class="track"><span class="fill"></span></span><span class="lbl">Influence</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div><a href="#main" class="hs-scroll">Découvrir ↓</a>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="trust" aria-label="Ils nous ont fait confiance">
  <div class="container d-flex flex-column flex-md-row align-items-md-center gap-3 gap-md-5">
    <span class="trust-label">Ils nous ont fait confiance</span>
    <div class="logos flex-grow-1"><ul class="logos-track">@foreach($homeClients as $c)<li><img @if($c->logo_width) width="{{ $c->logo_width }}" height="{{ $c->logo_height }}" @endif src="{{ $c->logoUrl() }}" alt="{{ $c->name }}" loading="lazy" decoding="async"></li>@endforeach</ul></div>
  </div>
</section>

<section class="section" id="mission">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-7 order-lg-2">
      <span class="ghost-word" aria-hidden="true">Mission</span>
      <span class="kicker rv">Notre mission</span>
      <h2 class="h-section rv d1">Une communication moderne et inclusive, <em>gage d'un écho durable</em>.</h2>
      <p class="sub rv d2" style="max-width:none">BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan, est présente à vos côtés pour structurer votre image de marque et promouvoir votre vision par des outils de communication modernes et inclusifs, gage d'une performance et d'un écho durable.</p>
      <p class="rv d2">Nous construisons des stratégies de communication à forte dimension éditoriale, grâce à une connaissance profonde des besoins de nos clients, pour tous ceux qui souhaitent rayonner en Afrique francophone et au-delà.</p>
      <a href="{{ route('agence') }}" class="link-arrow rv d3">Découvrir l'agence <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="col-lg-5 rv"><figure class="art-frame"><div class="ph-img ratio-45"><img width="558" height="899" src="{{ asset('assets/img/visuels/oeuvre-portrait.webp') }}" alt="Œuvre : portrait coloré aux lunettes, visuel de la plaquette BOMOKO" loading="lazy" decoding="async"></div></figure></div>
  </div></div>
</section>

<section class="section bg-white trame-light" id="enjeux">
  <div class="container position-relative">
    <div class="row align-items-end mb-5 g-3">
      <div class="col-lg-7"><span class="kicker rv">Vos enjeux</span>
        <h2 class="h-section rv d1">Trois piliers au cœur de <em>stratégies africaines</em>.</h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Identité, image, influence : de la création de sens à la production de contenu, une seule équipe pilote votre communication.</p></div>
    </div>
    <div class="row g-4"><div class="col-md-6 col-lg-4 rv d0"><a href="{{ route('expertises.show', 'creation-de-sens') }}" class="exp-card p-0">
  <div class="ph-img ratio-1610"><img src="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 33vw, 100vw" alt="Groupe réuni autour d'une table" loading="lazy" decoding="async"></div>
  <div class="p-4 pt-3"><span class="exp-num">[ 01 · Identité ]</span><h3 class="mt-2">Création de sens</h3>
  <ul class="exp-list"><li>Politique de mécénat</li><li>Réforme des institutions publiques</li><li>Promotion de politiques publiques</li><li>Partenariats public-privé (PPP)</li><li>Responsabilité sociétale (RSE)</li><li>Valorisation du patrimoine matériel et immatériel</li></ul>
  <span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div><div class="col-md-6 col-lg-4 rv d1"><a href="{{ route('expertises.show', 'communication-a-impact') }}" class="exp-card p-0">
  <div class="ph-img ratio-1610"><img src="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 33vw, 100vw" alt="Microphone prêt pour une prise de parole" loading="lazy" decoding="async"></div>
  <div class="p-4 pt-3"><span class="exp-num">[ 02 · Image ]</span><h3 class="mt-2">Communication à impact</h3>
  <ul class="exp-list"><li>Business development</li><li>Branding personnel</li><li>Branding institutionnel</li><li>Country branding</li><li>Gestion du changement</li><li>Employee advocacy</li><li>Communication de crise</li><li>Relations publiques</li></ul>
  <span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div><div class="col-md-6 col-lg-4 rv d2"><a href="{{ route('expertises.show', 'production-de-contenu') }}" class="exp-card p-0">
  <div class="ph-img ratio-1610"><img src="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 33vw, 100vw" alt="Tournage vidéo en studio" loading="lazy" decoding="async"></div>
  <div class="p-4 pt-3"><span class="exp-num">[ 03 · Influence ]</span><h3 class="mt-2">Production de contenu</h3>
  <ul class="exp-list"><li>Storytelling et plaidoyers</li><li>Contenus didactiques et pédagogiques</li><li>Maison des valeurs</li><li>Image de marque</li><li>Influence digitale</li><li>Campagnes médias et hors médias</li></ul>
  <span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div></div>
  </div>
</section>

<section class="section figures on-dark trame-dark" aria-label="Chiffres clés">
  <div class="container position-relative">
    <span class="kicker rv">En chiffres</span>
    <div class="row g-4 mt-2">
      <div class="col-6 col-lg-3 rv"><div class="fig"><div class="fig-n"><span class="count" data-to="10">0</span>+</div><div class="fig-l">ans d'expériences professionnelles sur le continent</div></div></div>
      <div class="col-6 col-lg-3 rv d1"><div class="fig"><div class="fig-n"><span class="count" data-to="{{ $clientCount }}">0</span></div><div class="fig-l">références publiques et privées</div></div></div>
      <div class="col-6 col-lg-3 rv d2"><div class="fig"><div class="fig-n">4+</div><div class="fig-l">pays : Côte d'Ivoire, RD Congo, Congo, Guinée</div></div></div>
      <div class="col-6 col-lg-3 rv d3"><div class="fig"><div class="fig-n"><span class="count" data-to="20">0</span></div><div class="fig-l">savoir-faire, du plaidoyer au country branding</div></div></div>
    </div>
  </div>
</section>

<section class="section" id="vision">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame"><div class="ph-img ratio-45"><img width="297" height="479" src="{{ asset('assets/img/visuels/oeuvre-jaune.webp') }}" alt="Œuvre sur fond jaune, visuel de la plaquette BOMOKO" loading="lazy" decoding="async"></div></figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true">Vision</span>
      <span class="kicker rv">Notre vision</span>
      <blockquote class="manifesto-quote rv d1 mt-3">Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre.</blockquote>
      <ul class="check-list rv d2"><li><i class="bi bi-check2" aria-hidden="true"></i><div><strong>Du sens et de la transparence.</strong> Consommateurs, citoyens et société civile cherchent des références qui correspondent à leurs valeurs.</div></li><li><i class="bi bi-check2" aria-hidden="true"></i><div><strong>Créer du lien.</strong> À l'ère de l'interaction, communiquer dépasse les produits et services.</div></li><li><i class="bi bi-check2" aria-hidden="true"></i><div><strong>Démontrer plutôt que déclarer.</strong> Au-delà d'une approche normative ou descriptive, la communication doit devenir inclusive, pédagogique et démonstrative.</div></li></ul>
      <a href="{{ route('agence') }}#vision" class="link-arrow rv d3">Lire notre vision <i class="bi bi-arrow-right"></i></a>
    </div>
  </div></div>
</section>

<section class="section bg-white" id="offre">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span>
        <h2 class="h-section rv d1">Un accompagnement <em>ponctuel ou continu</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Ponctuelle ou continue, notre offre d'accompagnement est adaptable et modulable selon vos objectifs, vos besoins, au moment opportun.</p></div>
    </div>
    <div class="row g-4"><div class="col-lg-4 rv d0"><div class="offer-col">
  <div class="ico"><i class="bi bi-person-check" aria-hidden="true"></i></div><h3>Accompagnement personnalisé</h3><ul class="offer-list"><li><strong>Détermination du profil client</strong> : audits internes et externes d'image et de réputation</li><li><strong>Analyse situationnelle</strong></li><li><strong>Veille média</strong></li><li><strong>Stratégie de communication et plan d'actions</strong> : définition et mise en place</li><li><strong>Coaching</strong> : communication de crise et personal branding</li></ul></div></div><div class="col-lg-4 rv d1"><div class="offer-col dark">
  <div class="ico"><i class="bi bi-pen" aria-hidden="true"></i></div><h3>Impact éditorial</h3><ul class="offer-list"><li><strong>Stratégie à court, moyen et long terme</strong> : notes stratégiques, plan de développement, media training</li><li><strong>Tribunes et plaidoyers</strong></li><li><strong>Communiqués et dossiers de presse</strong></li><li><strong>Supports institutionnels</strong> : rapports annuels, rapports RSE, brochures, guides, études</li><li><strong>Contenus tout support</strong> : à caractère promotionnel, informatif ou didactique</li><li><strong>Storytelling</strong> : inspirer les publics ambassadeurs pour mieux faire comprendre l'ADN et les objectifs de nos clients</li></ul></div></div><div class="col-lg-4 rv d2"><div class="offer-col">
  <div class="ico"><i class="bi bi-broadcast" aria-hidden="true"></i></div><h3>Influence & relations publiques</h3><ul class="offer-list"><li><strong>Diffusion et analyse d'impact des messages</strong> : campagnes médias et mobilisation de relais presse</li><li><strong>Animation des réseaux sociaux</strong></li><li><strong>Relation influenceurs et leaders d'opinion</strong></li><li><strong>Revue de presse et analyse de la performance</strong></li><li><strong>Plans de communication</strong> : coordination et déploiement, internes et externes, média et hors média</li></ul></div></div></div>
  </div>
</section>

<section class="section" id="references">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div><span class="kicker rv">Collaborations</span><h2 class="h-section rv d1 mb-0">Ce que nous avons <em>accompli ensemble</em></h2></div>
      <a href="{{ route('references') }}" class="link-arrow rv d2">Les {{ $clientCount }} références <i class="bi bi-arrow-right"></i></a>
    </div>
    <ul class="client-row big rv">@foreach($homeClients->take(12) as $c)<li><img @if($c->logo_width) width="{{ $c->logo_width }}" height="{{ $c->logo_height }}" @endif src="{{ $c->logoUrl() }}" alt="{{ $c->name }}" loading="lazy" decoding="async"></li>@endforeach</ul>
  </div>
</section>

<section class="section bg-creme-2" id="analyses">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div><span class="kicker rv">Analyses</span><h2 class="h-section rv d1 mb-0">Nos <em>décryptages</em> et tribunes</h2></div>
      <a href="{{ route('analyses.index') }}" class="link-arrow rv d2">Toutes les analyses <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">@foreach($latest as $a)<div class="col-md-4 rv d{{ $loop->index }}">@include('partials.post-card', ['a' => $a, 'sizes' => '(min-width: 768px) 33vw, 100vw'])</div>@endforeach</div>
  </div>
</section>

<section class="cta-gold">
  <div class="container position-relative text-center">
    <h2 class="rv">Rayonnez en Afrique francophone et au-delà.</h2>
    <p class="fs-5 mb-4 rv d1">Parlons de votre image, de votre vision et de vos objectifs.</p>
    <div class="d-flex flex-wrap justify-content-center gap-3 cta-actions rv d2">
      <button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
      <a class="btn btn-wa" href="mailto:{{ setting('email') }}"><i class="bi bi-envelope me-1" aria-hidden="true"></i> {{ setting('email') }}</a>
    </div>
  </div>
</section>
@endsection
