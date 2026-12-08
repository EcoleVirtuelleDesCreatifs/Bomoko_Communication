@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Expertises – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Expertises</li></ol></nav></div></div>
  <div id="hs2" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1776039325163-f45315a484f3?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1776039325163-f45315a484f3?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1776039325163-f45315a484f3?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1776039325163-f45315a484f3?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Table ronde avec des intervenants" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Expertises</span>
    <h1 class="anim a2">Trois piliers au cœur de <span class="gold">stratégies africaines</span>.</h1>
    <p class="lead anim a3">Identité, image, influence : de la création de sens à la production de contenu, nous couvrons toute la chaîne de la communication.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Microphone prêt pour une prise de parole" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Image</span>
    <h2 class="hs-title anim a2">Une image qui inspire <span class="gold">confiance</span>.</h2>
    <p class="lead anim a3">Branding personnel, institutionnel et country branding, gestion du changement, communication de crise.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Tournage vidéo en studio" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Influence</span>
    <h2 class="hs-title anim a2">Des contenus qui <span class="gold">démontrent</span>.</h2>
    <p class="lead anim a3">Storytelling, plaidoyers, contenus pédagogiques, influence digitale, campagnes médias et hors médias.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Expertises</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Image</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Influence</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section pb-3"><div class="container">
  <div class="pillars rv"><a href="{{ route('expertises.show', 'creation-de-sens') }}"><i class="bi bi-fingerprint" aria-hidden="true"></i><strong>Identité</strong><span>Création de sens</span></a><a href="{{ route('expertises.show', 'communication-a-impact') }}"><i class="bi bi-megaphone" aria-hidden="true"></i><strong>Image</strong><span>Communication à impact</span></a><a href="{{ route('expertises.show', 'production-de-contenu') }}"><i class="bi bi-pen" aria-hidden="true"></i><strong>Influence</strong><span>Production de contenu</span></a></div>
  <div class="exp-row"><div class="row g-4 g-lg-5 align-items-center">
  <div class="col-lg-5 rv"><div class="ph-img ratio-43 tint"><img src="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1644174547761-de211415598e?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 50vw, 100vw" alt="Groupe réuni autour d'une table" loading="lazy" decoding="async"></div></div>
  <div class="col-lg-7 rv d1">
    <span class="pilier"><span class="big-n" aria-hidden="true">01</span>Identité</span>
    <h2 class="h3 mt-2">Création de sens</h2>
    <p class="sub">Une réforme, une politique publique, un partenariat public-privé ou une politique RSE n'ont de valeur que s'ils sont compris et portés par leurs publics. Nous construisons l'identité de vos engagements : le récit qui les relie à des valeurs, des preuves et des bénéfices concrets.</p>
    <div class="tag-list"><span>Politique de mécénat</span><span>Réforme des institutions publiques</span><span>Promotion de politiques publiques</span><span>Partenariats public-privé (PPP)</span><span>Responsabilité sociétale (RSE)</span><span>Valorisation du patrimoine matériel et immatériel</span></div>
    <a class="btn btn-brun" href="{{ route('expertises.show', 'creation-de-sens') }}">Découvrir l'expertise <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</div></div><div class="exp-row"><div class="row g-4 g-lg-5 align-items-center">
  <div class="col-lg-5 order-lg-2 rv"><div class="ph-img ratio-43 tint"><img src="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1554446422-d05db23719d2?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 50vw, 100vw" alt="Microphone prêt pour une prise de parole" loading="lazy" decoding="async"></div></div>
  <div class="col-lg-7 rv d1">
    <span class="pilier"><span class="big-n" aria-hidden="true">02</span>Image</span>
    <h2 class="h3 mt-2">Communication à impact</h2>
    <p class="sub">Développer une activité, installer la réputation d'un dirigeant, d'une institution ou d'un pays, conduire le changement, traverser une crise : ces moments se préparent. Nous concevons et coordonnons des dispositifs qui transforment durablement l'image perçue.</p>
    <div class="tag-list"><span>Business development</span><span>Branding personnel</span><span>Branding institutionnel</span><span>Country branding</span><span>Gestion du changement</span><span>Employee advocacy</span><span>Communication de crise</span><span>Relations publiques</span></div>
    <a class="btn btn-brun" href="{{ route('expertises.show', 'communication-a-impact') }}">Découvrir l'expertise <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</div></div><div class="exp-row"><div class="row g-4 g-lg-5 align-items-center">
  <div class="col-lg-5 rv"><div class="ph-img ratio-43 tint"><img src="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1000&q=70" srcset="https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=600&q=70 600w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1000&q=70 1000w, https://images.unsplash.com/photo-1625690303837-654c9666d2d0?auto=format&fit=crop&w=1600&q=70 1600w" sizes="(min-width: 992px) 50vw, 100vw" alt="Tournage vidéo en studio" loading="lazy" decoding="async"></div></div>
  <div class="col-lg-7 rv d1">
    <span class="pilier"><span class="big-n" aria-hidden="true">03</span>Influence</span>
    <h2 class="h3 mt-2">Production de contenu</h2>
    <p class="sub">Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre. Nous écrivons, concevons et diffusons des contenus inclusifs, pédagogiques et démonstratifs, sur tous les supports, média et hors média.</p>
    <div class="tag-list"><span>Storytelling et plaidoyers</span><span>Contenus didactiques et pédagogiques</span><span>Maison des valeurs</span><span>Image de marque</span><span>Influence digitale</span><span>Campagnes médias et hors médias</span></div>
    <a class="btn btn-brun" href="{{ route('expertises.show', 'production-de-contenu') }}">Découvrir l'expertise <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</div></div>
</div></section>

<section class="section bg-white" id="offre">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="kicker rv">Notre offre</span>
        <h2 class="h-section rv d1">Comment nous <em>vous accompagnons</em></h2></div>
      <div class="col-lg-5"><p class="sub rv d2 mb-0">Ponctuelle ou continue, notre offre d'accompagnement est adaptable et modulable selon vos objectifs, vos besoins, au moment opportun.</p></div>
    </div>
    <div class="row g-4"><div class="col-lg-4 rv d0"><div class="offer-col">
  <div class="ico"><i class="bi bi-person-check" aria-hidden="true"></i></div><h3>Accompagnement personnalisé</h3><ul class="offer-list"><li><strong>Détermination du profil client</strong> : audits internes et externes d'image et de réputation</li><li><strong>Analyse situationnelle</strong></li><li><strong>Veille média</strong></li><li><strong>Stratégie de communication et plan d'actions</strong> : définition et mise en place</li><li><strong>Coaching</strong> : communication de crise et personal branding</li></ul></div></div><div class="col-lg-4 rv d1"><div class="offer-col dark">
  <div class="ico"><i class="bi bi-pen" aria-hidden="true"></i></div><h3>Impact éditorial</h3><ul class="offer-list"><li><strong>Stratégie à court, moyen et long terme</strong> : notes stratégiques, plan de développement, media training</li><li><strong>Tribunes et plaidoyers</strong></li><li><strong>Communiqués et dossiers de presse</strong></li><li><strong>Supports institutionnels</strong> : rapports annuels, rapports RSE, brochures, guides, études</li><li><strong>Contenus tout support</strong> : à caractère promotionnel, informatif ou didactique</li><li><strong>Storytelling</strong> : inspirer les publics ambassadeurs pour mieux faire comprendre l'ADN et les objectifs de nos clients</li></ul></div></div><div class="col-lg-4 rv d2"><div class="offer-col">
  <div class="ico"><i class="bi bi-broadcast" aria-hidden="true"></i></div><h3>Influence & relations publiques</h3><ul class="offer-list"><li><strong>Diffusion et analyse d'impact des messages</strong> : campagnes médias et mobilisation de relais presse</li><li><strong>Animation des réseaux sociaux</strong></li><li><strong>Relation influenceurs et leaders d'opinion</strong></li><li><strong>Revue de presse et analyse de la performance</strong></li><li><strong>Plans de communication</strong> : coordination et déploiement, internes et externes, média et hors média</li></ul></div></div></div>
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
<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Un projet, une réforme, une prise de parole à préparer ?</h2><p class="text-muted mb-0 mt-2">Ponctuel ou continu, un accompagnement adapté à vos objectifs.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  <a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a></div>
</div></div></section>
@endsection
