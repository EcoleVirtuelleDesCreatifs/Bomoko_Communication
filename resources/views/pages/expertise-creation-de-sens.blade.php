@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Pilier 01 · Identité – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li><a href="{{ route('expertises') }}">Expertises</a></li><li aria-current="page">Création de sens</li></ol></nav></div></div>
  <div id="hs3" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Groupe réuni autour d'une table" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Pilier 01 · Identité</span>
    <h1 class="anim a2"><span class="gold">Création de sens</span></h1>
    <p class="lead anim a3">Donner du sens à vos engagements et à vos décisions.</p>
    
    <div class="anim a4"><div class="hs-meta"><div><small>Pilier</small><span>Identité</span></div><div><small>Pour qui</small><span>Ministères, agences publiques, collectivités, directions RSE, fondations</span></div><div><small>Format</small><span>Ponctuel ou continu</span></div></div></div>
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1515658323406-25d61c141a6e?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1515658323406-25d61c141a6e?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1515658323406-25d61c141a6e?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1515658323406-25d61c141a6e?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Communauté rassemblée en plein air" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Identité</span>
    <h2 class="hs-title anim a2">Des engagements qui ont du <span class="gold">sens</span>.</h2>
    <p class="lead anim a3">Mécénat, RSE, patrimoine : des engagements reliés à vos valeurs et à des preuves.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1655720359248-eeace8c709c5?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1655720359248-eeace8c709c5?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1655720359248-eeace8c709c5?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1655720359248-eeace8c709c5?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Mains jointes en signe d'unité" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Politiques publiques</span>
    <h2 class="hs-title anim a2">Des réformes <span class="gold">comprises</span>, donc portées.</h2>
    <p class="lead anim a3">Nous traduisons les décisions publiques en récits que chacun peut s'approprier.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Pilier 01 · Identité</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Identité</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Politiques publiques</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section">
  <div class="container"><div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <p class="sub rv" style="max-width:none;font-size:1.25rem;color:var(--encre)">Une réforme, une politique publique, un partenariat public-privé ou une politique RSE n'ont de valeur que s'ils sont compris et portés par leurs publics. Nous construisons l'identité de vos engagements : le récit qui les relie à des valeurs, des preuves et des bénéfices concrets.</p>
      <h2 class="h-section rv mt-5">Ce que nous <em>faisons</em></h2>
      <div class="rv"><div class="svc spy" id="s0"><div class="ico"><i class="bi bi-heart" aria-hidden="true"></i></div><div>
      <h3>Politique de mécénat</h3><p>Définir une politique de mécénat cohérente avec votre identité et la valoriser sans tomber dans l'autopromotion.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : doctrine de mécénat, critères de sélection, bilan d'impact</span></div></div><div class="svc spy" id="s1"><div class="ico"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></div><div>
      <h3>Réforme des institutions publiques</h3><p>Expliquer le pourquoi avant le comment : construire le récit d'une réforme et préparer ceux qui la portent.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : plateforme de messages, plan de communication, kit porte-parole</span></div></div><div class="svc spy" id="s2"><div class="ico"><i class="bi bi-megaphone" aria-hidden="true"></i></div><div>
      <h3>Promotion de politiques publiques</h3><p>Rendre une politique publique visible et appropriable par les publics qu'elle concerne, dans les capitales comme dans les territoires.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : campagnes, contenus pédagogiques, relais locaux</span></div></div><div class="svc spy" id="s3"><div class="ico"><i class="bi bi-diagram-3" aria-hidden="true"></i></div><div>
      <h3>Partenariats public-privé (PPP)</h3><p>Aligner les messages de partenaires aux intérêts différents et rendre compte de la valeur créée pour la collectivité.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : charte éditoriale commune, gouvernance des prises de parole</span></div></div><div class="svc spy" id="s4"><div class="ico"><i class="bi bi-tree" aria-hidden="true"></i></div><div>
      <h3>Responsabilité sociétale (RSE)</h3><p>Faire de votre démarche RSE la base d'un ancrage durable, avec des preuves plutôt que des promesses.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : stratégie RSE, rapport RSE, communication interne</span></div></div><div class="svc spy" id="s5"><div class="ico"><i class="bi bi-gem" aria-hidden="true"></i></div><div>
      <h3>Valorisation du patrimoine matériel et immatériel</h3><p>Révéler la valeur d'un patrimoine et en faire un atout d'attractivité et de fierté.</p><span class="deliv"><i class="bi bi-box2 me-1" aria-hidden="true"></i>Exemples de livrables : récit patrimonial, expositions, contenus éditoriaux</span></div></div></div>
    </div>
    <aside class="col-lg-4"><div class="side-box">
      <p class="kicker mb-3">Sur cette page</p>
      <ul class="side-nav"><li><a href="#s0">Politique de mécénat</a></li><li><a href="#s1">Réforme des institutions publiques</a></li><li><a href="#s2">Promotion de politiques publiques</a></li><li><a href="#s3">Partenariats public-privé (PPP)</a></li><li><a href="#s4">Responsabilité sociétale (RSE)</a></li><li><a href="#s5">Valorisation du patrimoine matériel et immatériel</a></li></ul>
      <div class="side-cta"><h2 class="h5 text-white">Un projet en création de sens ?</h2><p>Parlons de vos objectifs : nous vous proposons un accompagnement ponctuel ou continu.</p>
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
    <div class="row g-4 mt-2"><div class="col-md-6 rv"><a href="{{ route('expertises.show', 'communication-a-impact') }}" class="exp-card">
      <span class="exp-num">[ 02 · Image ]</span><div class="exp-ico"><i class="bi bi-megaphone" aria-hidden="true"></i></div>
      <h3>Communication à impact</h3><p class="text-muted mb-3">Une image qui inspire confiance, dans les moments qui comptent.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></a></div><div class="col-md-6 rv"><a href="{{ route('expertises.show', 'production-de-contenu') }}" class="exp-card">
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
