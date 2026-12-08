@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Références – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Références</li></ol></nav></div></div>
  <div id="hs6" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1550305080-4e029753abcf?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1550305080-4e029753abcf?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1550305080-4e029753abcf?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1550305080-4e029753abcf?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Public d'un événement" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Références</span>
    <h1 class="anim a2">Ce que nous avons <span class="gold">accompli ensemble</span>.</h1>
    <p class="lead anim a3">{{ $clients->count() }} organisations publiques et privées, en Côte d'Ivoire, en RD Congo, au Congo et en Guinée.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Groupe réuni autour d'une table" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Institutions publiques</span>
    <h2 class="hs-title anim a2">Ministères, douanes, <span class="gold">administrations</span>.</h2>
    <p class="lead anim a3">En Côte d'Ivoire et en RD Congo, nous accompagnons des institutions au cœur de l'action publique.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1509099342178-e323b1717dba?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1509099342178-e323b1717dba?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1509099342178-e323b1717dba?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1509099342178-e323b1717dba?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Agricultrice au travail dans un champ" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Coopération</span>
    <h2 class="hs-title anim a2">Aux côtés de la <span class="gold">coopération internationale</span>.</h2>
    <p class="lead anim a3">Coopération allemande, Expertise France, Water and Energy for Food.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Références</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Institutions publiques</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Coopération</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-4">
      <div class="col-lg-7"><span class="kicker rv">Collaborations</span>
        <h2 class="h-section rv d1">Ce que nous avons <em>déjà accompli ensemble</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Institutions publiques, agences de coopération, entreprises, territoires, culture et médias : {{ $clients->count() }} organisations nous ont confié leur communication, en Côte d'Ivoire et dans plusieurs pays d'Afrique.</p></div>
    </div>
    <div class="filters mb-4 rv" data-filter-group="#clientGrid" role="group" aria-label="Filtrer les références par secteur"><button class="on" data-f="*" aria-pressed="true">Toutes <span>{{ $clients->count() }}</span></button>@foreach($sectors as $sec)@if($sec->clients_count)<button data-f="{{ $sec->slug }}" aria-pressed="false">{{ $sec->name }} <span>{{ $sec->clients_count }}</span></button>@endif @endforeach</div>
    <div><ul class="client-grid" id="clientGrid">@foreach($clients as $c)<li class="filter-item" data-cat="{{ $c->sector?->slug }}"><figure class="client-tile">
  @if($c->website)<a href="{{ $c->website }}" target="_blank" rel="noopener nofollow">@endif<img @if($c->logo_width) width="{{ $c->logo_width }}" height="{{ $c->logo_height }}" @endif src="{{ $c->logoUrl() }}" alt="{{ $c->name }}" loading="lazy" decoding="async">@if($c->website)</a>@endif
  <figcaption><strong>{{ $c->name }}</strong><span>{{ $c->sector?->name }}{{ $c->country ? ' · ' . $c->country : '' }}</span></figcaption></figure></li>@endforeach</ul><p class="empty-state">Aucune référence dans ce secteur.</p></div>
  </div>
</section>

<section class="section figures on-dark trame-dark" aria-label="Références en chiffres">
  <div class="container position-relative">
    <div class="row g-4">
      <div class="col-6 col-lg-3 rv"><div class="fig"><div class="fig-n"><span class="count" data-to="{{ $clients->count() }}">0</span></div><div class="fig-l">organisations accompagnées</div></div></div>
      <div class="col-6 col-lg-3 rv d1"><div class="fig"><div class="fig-n">{{ $countries->count() }}+</div><div class="fig-l">pays d'Afrique : {{ $countries->implode(', ') }}</div></div></div>
      <div class="col-6 col-lg-3 rv d2"><div class="fig"><div class="fig-n">{{ $sectors->firstWhere('slug', 'public')?->clients_count ?? 0 }}</div><div class="fig-l">institutions publiques et administrations</div></div></div>
      <div class="col-6 col-lg-3 rv d3"><div class="fig"><div class="fig-n">{{ $sectors->firstWhere('slug', 'cooperation')?->clients_count ?? 0 }}</div><div class="fig-l">partenaires de la coopération internationale</div></div></div>
    </div>
  </div>
</section>

<section class="section bg-white">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span><h2 class="h-section rv d1">Ce que nous apportons à <em>chaque client</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Ponctuelle ou continue, notre offre d'accompagnement est adaptable et modulable selon vos objectifs, vos besoins, au moment opportun.</p></div>
    </div>
    <div class="row g-4"><div class="col-lg-4 rv d0"><div class="offer-col">
  <div class="ico"><i class="bi bi-person-check" aria-hidden="true"></i></div><h3>Accompagnement personnalisé</h3><ul class="offer-list"><li><strong>Détermination du profil client</strong> : audits internes et externes d'image et de réputation</li><li><strong>Analyse situationnelle</strong></li><li><strong>Veille média</strong></li><li><strong>Stratégie de communication et plan d'actions</strong> : définition et mise en place</li><li><strong>Coaching</strong> : communication de crise et personal branding</li></ul></div></div><div class="col-lg-4 rv d1"><div class="offer-col dark">
  <div class="ico"><i class="bi bi-pen" aria-hidden="true"></i></div><h3>Impact éditorial</h3><ul class="offer-list"><li><strong>Stratégie à court, moyen et long terme</strong> : notes stratégiques, plan de développement, media training</li><li><strong>Tribunes et plaidoyers</strong></li><li><strong>Communiqués et dossiers de presse</strong></li><li><strong>Supports institutionnels</strong> : rapports annuels, rapports RSE, brochures, guides, études</li><li><strong>Contenus tout support</strong> : à caractère promotionnel, informatif ou didactique</li><li><strong>Storytelling</strong> : inspirer les publics ambassadeurs pour mieux faire comprendre l'ADN et les objectifs de nos clients</li></ul></div></div><div class="col-lg-4 rv d2"><div class="offer-col">
  <div class="ico"><i class="bi bi-broadcast" aria-hidden="true"></i></div><h3>Influence & relations publiques</h3><ul class="offer-list"><li><strong>Diffusion et analyse d'impact des messages</strong> : campagnes médias et mobilisation de relais presse</li><li><strong>Animation des réseaux sociaux</strong></li><li><strong>Relation influenceurs et leaders d'opinion</strong></li><li><strong>Revue de presse et analyse de la performance</strong></li><li><strong>Plans de communication</strong> : coordination et déploiement, internes et externes, média et hors média</li></ul></div></div></div>
    <p class="img-note mt-4">Logos reproduits tels qu'ils figurent dans la plaquette commerciale BOMOKO 2025. Les études de cas détaillées seront publiées avec l'accord de chaque client.</p>
  </div>
</section>
<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Votre organisation pourrait être notre prochaine référence.</h2><p class="text-muted mb-0 mt-2">Ponctuel ou continu, un accompagnement adapté à vos objectifs.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
@endsection
