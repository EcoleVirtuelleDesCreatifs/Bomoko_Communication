@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="L'agence – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">L'agence</li></ol></nav></div></div>
  <div id="hs1" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Immeubles d'affaires en plein jour" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">L'agence</span>
    <h1 class="anim a2">Une agence multiculturelle à vocation <span class="gold">panafricaine</span>.</h1>
    <p class="lead anim a3">Basée à Abidjan, BOMOKO construit des stratégies de communication à forte dimension éditoriale pour rayonner en Afrique francophone et au-delà.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1573164574397-dd250bc8a598?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1573164574397-dd250bc8a598?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1573164574397-dd250bc8a598?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1573164574397-dd250bc8a598?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Trois professionnelles en réunion" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Multiculturelle</span>
    <h2 class="hs-title anim a2">Une équipe forgée sur <span class="gold">plusieurs continents</span>.</h2>
    <p class="lead anim a3">Conseil en communication, projets institutionnels et de développement : des parcours complémentaires au service de vos enjeux.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1552709586-d1aefe5d04b4?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1552709586-d1aefe5d04b4?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1552709586-d1aefe5d04b4?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1552709586-d1aefe5d04b4?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Rue animée d'une ville d'Afrique de l'Ouest" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Notre vision</span>
    <h2 class="hs-title anim a2">Il ne s'agit plus de déclarer, mais de <span class='gold'>démontrer</span>.</h2>
    <p class="lead anim a3">Une communication inclusive, pédagogique et démonstrative, pour proposer et convaincre.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">L'agence</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Multiculturelle</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Notre vision</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<nav class="subnav" aria-label="Sur cette page"><div class="container">
  <a href="#mission">Mission</a><a href="#vision">Vision</a><a href="#valeur">Valeur ajoutée</a><a href="#offre">Offre</a><a href="#presence">Présence</a><a href="#marque">Notre marque</a>
</div></nav>

<section class="section" id="mission">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame"><div class="ph-img ratio-45"><img width="558" height="899" src="{{ asset('assets/img/visuels/oeuvre-portrait.webp') }}" alt="Œuvre : portrait coloré aux lunettes, visuel de la plaquette BOMOKO" loading="lazy" decoding="async"></div></figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true">Mission</span>
      <span class="kicker rv">Notre mission</span>
      <h2 class="h-section rv d1">Structurer votre image de marque, <em>promouvoir votre vision</em>.</h2>
      <div class="prose rv d2"><p>BOMOKO, agence multiculturelle à vocation panafricaine basée à Abidjan, est présente à vos côtés pour structurer votre image de marque et promouvoir votre vision par des outils de communication modernes et inclusifs, gage d'une performance et d'un écho durable.</p><p>Nous construisons des stratégies de communication à forte dimension éditoriale, grâce à une connaissance profonde des besoins de nos clients, pour tous ceux qui souhaitent rayonner en Afrique francophone et au-delà.</p>
      <p>Bomoko signifie « l'unité ». C'est notre méthode autant que notre nom : relier institutions, entreprises et citoyens autour de messages que chacun peut comprendre et faire siens.</p></div>
    </div>
  </div></div>
</section>

<section class="section figures on-dark trame-dark" id="vision">
  <div class="container position-relative"><div class="row g-4 g-lg-5">
    <div class="col-lg-4">
      <span class="kicker rv">Notre vision</span>
      <h2 class="h-section text-white rv d1">Accompagner un <em>changement de paradigme</em></h2>
      <p class="rv d2" style="color:rgba(255,255,255,.8)">En plus de dix ans d'expériences professionnelles variées sur le continent, nous avons assisté au renforcement des exigences, des attentes et des savoir-faire dans les secteurs public et privé. Les stratégies de communication doivent accompagner ce changement de paradigme.</p>
      <figure class="art-frame mt-4 d-none d-lg-block rv d3"><div class="ph-img ratio-45"><img width="297" height="479" src="{{ asset('assets/img/visuels/oeuvre-jaune.webp') }}" alt="Œuvre sur fond jaune, visuel de la plaquette BOMOKO" loading="lazy" decoding="async"></div></figure>
    </div>
    <div class="col-lg-8"><ol class="vision-list"><li class="rv d0"><span class="vnum">01</span><div><h3>Du sens et de la transparence</h3><p>Consommateurs, citoyens et société civile cherchent des références qui correspondent à leurs valeurs. La responsabilité sociale, environnementale et décisionnelle n'est plus un simple levier de communication : c'est la base d'un ancrage durable.</p></div></li><li class="rv d1"><span class="vnum">02</span><div><h3>Créer du lien</h3><p>À l'ère de l'interaction, communiquer dépasse les produits et services. Il faut converser avec ses publics et faire corps avec les sujets qui les intéressent, dans un climat de confiance.</p></div></li><li class="rv d2"><span class="vnum">03</span><div><h3>Démontrer plutôt que déclarer</h3><p>Au-delà d'une approche normative ou descriptive, la communication doit devenir inclusive, pédagogique et démonstrative. Il ne s'agit plus de déclarer, mais de démontrer et de proposer pour convaincre.</p></div></li><li class="rv d3"><span class="vnum">04</span><div><h3>Du sur-mesure</h3><p>L'identité et l'image d'une personne physique ou morale exigent une approche taillée sur mesure, qui prend en compte toutes les parties prenantes, leur dimension technique et la culture des contextes concernés.</p></div></li><li class="rv d3"><span class="vnum">05</span><div><h3>Des outils modernes</h3><p>Les outils organisationnels et technologiques de communication et de participation sont un puissant levier, dans un environnement exigeant où le temps d'attention est restreint.</p></div></li></ol></div>
  </div></div>
</section>

<section class="section" id="valeur">
  <div class="container">
    <div class="row align-items-end g-3 mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre valeur ajoutée</span>
        <h2 class="h-section rv d1">Pluridisciplinaire, technique, <em>engagée</em>.</h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Trois raisons de confier votre communication à BOMOKO.</p></div>
    </div>
    <div class="row g-4"><div class="col-md-4 rv d0"><div class="card-bk"><div class="ico"><i class="bi bi-globe2" aria-hidden="true"></i></div><h3>Une équipe multiculturelle</h3><p>Des expériences professionnelles sur différents continents, en agences de conseil en communication comme dans la mise en œuvre et le pilotage de projets institutionnels et de développement, dans le public et le privé.</p></div></div><div class="col-md-4 rv d1"><div class="card-bk"><div class="ico"><i class="bi bi-compass" aria-hidden="true"></i></div><h3>Un fort leadership</h3><p>Une passion commune : écrire des stratégies puissantes, précises et engagées.</p></div></div><div class="col-md-4 rv d2"><div class="card-bk"><div class="ico"><i class="bi bi-sliders" aria-hidden="true"></i></div><h3>Des narratifs adaptés</h3><p>Une détermination à adapter les narratifs, les méthodes et les ressources aux enjeux spécifiques de chacun de nos clients.</p></div></div></div>
  </div>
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

<section class="section" id="presence">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5">
      <span class="kicker rv">Présence</span>
      <h2 class="h-section rv d1">Depuis Abidjan, <em>en Afrique francophone et au-delà</em></h2>
      <p class="sub rv d2">Notre siège est situé {{ setting('address') }}, à Abidjan. Nos références couvrent notamment la Côte d'Ivoire, la République démocratique du Congo, le Congo et la Guinée, ainsi que des partenaires de la coopération internationale.</p>
      <div class="country-list rv d3"><span class="hq">Côte d'Ivoire · Siège</span><span>RD Congo</span><span>Congo</span><span>Guinée</span></div>
    </div>
    <div class="col-lg-7 rv d1"><div class="presence"><div class="dots-map" role="img" aria-label="Carte de l'Afrique : siège à Abidjan, références en RD Congo, au Congo et en Guinée"><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="on"></i><i></i><i class="hq" title="Abidjan"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i class="on"></i><i></i><i class="on"></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i class="on"></i><i class="on"></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i class="on"></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i><i class="x"></i></div></div></div>
  </div></div>
</section>

<section class="section bg-white" id="marque">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-6 rv"><div class="brand-panel trame-dark"><img src="{{ asset('assets/img/logo/bomoko-logo-blanc.svg') }}" alt="Logo BOMOKO" width="320" height="66"></div></div>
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
<section class="section-sm bg-white"><div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><h2 class="h4 mb-0">Ils nous ont fait confiance</h2><a class="link-arrow" href="{{ route('references') }}">Nos {{ $clientCount }} références <i class="bi bi-arrow-right"></i></a></div>
  <ul class="client-row">@foreach($homeClients->take(12) as $c)<li><img @if($c->logo_width) width="{{ $c->logo_width }}" height="{{ $c->logo_height }}" @endif src="{{ $c->logoUrl() }}" alt="{{ $c->name }}" loading="lazy" decoding="async"></li>@endforeach</ul></div></section><section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Envie de travailler avec une équipe qui connaît vos réalités ?</h2><p class="text-muted mb-0 mt-2">Ponctuel ou continu, un accompagnement adapté à vos objectifs.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
@endsection
