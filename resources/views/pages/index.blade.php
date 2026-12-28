@extends('layouts.site')

@section('hero')
<header class="hs full home">
  
  <div id="hs14" class="carousel slide carousel-fade">
    <div class="carousel-inner"><div class="carousel-item active">
  <div class="hs-media"><picture><source media="(max-width: 767px)" srcset="{{ asset('assets/img/visuels/cover-accueil-agence-mobile.webp') }}"><img src="{{ asset('assets/img/visuels/cover-accueil-agence-1672.webp') }}" srcset="{{ asset('assets/img/visuels/cover-accueil-agence-1200.webp') }} 1200w, {{ asset('assets/img/visuels/cover-accueil-agence-1672.webp') }} 1672w" sizes="max(100vw, 178vh)" style="object-position:75% 50%" alt="Portrait de femme de profil, la lagune et les tours d'Abidjan en surimpression" fetchpriority="high" decoding="sync"></picture></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Agence de communication · Abidjan</span>
    <h1 class="anim a2">Structurer votre image. <span class="gold">Promouvoir votre vision.</span></h1>
    <p class="lead anim a3">Agence multiculturelle à vocation panafricaine, BOMOKO conçoit des stratégies de communication à forte dimension éditoriale pour rayonner en Afrique francophone et au-delà.</p>
    <div class="d-flex flex-wrap gap-3 mt-4 anim a4"><button class="btn btn-or" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button><a href="{{ route('references') }}" class="btn btn-ghost">Nos références</a></div>
    
  </div></div>
</div></div>
  </div>
</header>
@endsection

@section('content')

<section class="section bg-white trame-light" id="enjeux">
  <div class="container position-relative">
    <div class="mb-4 mb-lg-5"><span class="kicker rv">Vos enjeux</span>
      <h2 class="h-section rv d1 mb-0">Trois expertises, <em>une seule équipe</em>.</h2></div>
    <div class="row g-3 g-lg-4">
      <div class="col-lg-4 rv d0"><a href="{{ route('expertises.show', 'creation-de-sens') }}" class="exp-card p-0 home-card">
        <div class="ph-img ratio-1610"><img width="1586" height="992" src="{{ asset('assets/img/visuels/pilier-identite-1000.webp') }}" srcset="{{ asset('assets/img/visuels/pilier-identite-600.webp') }} 600w, {{ asset('assets/img/visuels/pilier-identite-1000.webp') }} 1000w" sizes="(min-width: 992px) 33vw, 130px" alt="Deux professionnels échangent autour d'une maquette d'architecture, vue sur la lagune" loading="lazy" decoding="async"></div>
        <div class="p-4 pt-3"><span class="exp-num">[ 01 · Identité ]</span><h3 class="mt-2">Création de sens</h3><p>Relier vos réformes, vos partenariats et vos engagements à des valeurs et à des preuves.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div>
      <div class="col-lg-4 rv d1"><a href="{{ route('expertises.show', 'communication-a-impact') }}" class="exp-card p-0 home-card">
        <div class="ph-img ratio-1610"><img width="1586" height="992" src="{{ asset('assets/img/visuels/pilier-image-1000.webp') }}" srcset="{{ asset('assets/img/visuels/pilier-image-600.webp') }} 600w, {{ asset('assets/img/visuels/pilier-image-1000.webp') }} 1000w" sizes="(min-width: 992px) 33vw, 130px" alt="Oratrice à la tribune face à un public attentif" loading="lazy" decoding="async"></div>
        <div class="p-4 pt-3"><span class="exp-num">[ 02 · Image ]</span><h3 class="mt-2">Communication à impact</h3><p>Installer une image qui inspire confiance, y compris en période de changement ou de crise.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div>
      <div class="col-lg-4 rv d2"><a href="{{ route('expertises.show', 'production-de-contenu') }}" class="exp-card p-0 home-card">
        <div class="ph-img ratio-1610"><img width="1586" height="992" src="{{ asset('assets/img/visuels/pilier-influence-1000.webp') }}" srcset="{{ asset('assets/img/visuels/pilier-influence-600.webp') }} 600w, {{ asset('assets/img/visuels/pilier-influence-1000.webp') }} 1000w" sizes="(min-width: 992px) 33vw, 130px" alt="Animateur souriant au micro dans un studio de podcast" loading="lazy" decoding="async"></div>
        <div class="p-4 pt-3"><span class="exp-num">[ 03 · Influence ]</span><h3 class="mt-2">Production de contenu</h3><p>Démontrer et convaincre, sur tous les supports, médias et hors médias.</p><span class="link-arrow">Découvrir <i class="bi bi-arrow-right"></i></span></div></a></div>
    </div>
  </div>
</section>

<section class="section figures on-dark trame-dark" aria-label="Chiffres clés">
  <div class="container position-relative">
    <span class="kicker rv">En chiffres</span>
    <div class="row g-4 mt-2">
      <div class="col-6 col-lg-3 rv"><div class="fig"><div class="fig-n"><span class="count" data-to="10">10</span>+</div><div class="fig-l">ans d'expériences professionnelles sur le continent</div></div></div>
      <div class="col-6 col-lg-3 rv d1"><div class="fig"><div class="fig-n"><span class="count" data-to="{{ $clientCount }}">{{ $clientCount }}</span></div><div class="fig-l">références publiques et privées</div></div></div>
      <div class="col-6 col-lg-3 rv d2"><div class="fig"><div class="fig-n">4+</div><div class="fig-l">pays : Côte d'Ivoire, RD Congo, Congo, Guinée</div></div></div>
      <div class="col-6 col-lg-3 rv d3"><div class="fig"><div class="fig-n"><span class="count" data-to="20">20</span></div><div class="fig-l">savoir-faire, du plaidoyer au country branding</div></div></div>
    </div>
    <a href="{{ route('references') }}" class="btn btn-or mt-4 mt-lg-5 rv">Voir nos références <i class="bi bi-arrow-right ms-1"></i></a>
  </div>
</section>

<section class="section" id="agence">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-4 rv d-none d-lg-block"><figure class="art-frame"><div class="ph-img ratio-45"><img width="988" height="1592" src="{{ asset('assets/img/visuels/mission-oeuvre-988.webp') }}" srcset="{{ asset('assets/img/visuels/mission-oeuvre-600.webp') }} 600w, {{ asset('assets/img/visuels/mission-oeuvre-760.webp') }} 760w, {{ asset('assets/img/visuels/mission-oeuvre-988.webp') }} 988w" sizes="33vw" alt="Œuvre : portrait coloré aux lunettes" loading="lazy" decoding="async"></div></figure></div>
    <div class="col-lg-8">
      <span class="kicker rv">L'agence</span>
      <blockquote class="manifesto-quote rv d1 mt-3">Il ne s'agit plus simplement de déclarer, mais de démontrer et de proposer pour convaincre.</blockquote>
      <p class="sub rv d2" style="max-width:none">Agence multiculturelle basée à Abidjan, BOMOKO structure votre image de marque et porte votre vision, grâce à une connaissance profonde des besoins de ses clients.</p>
      <div class="d-flex flex-wrap gap-4 rv d3"><a href="{{ route('agence') }}" class="link-arrow">Découvrir l'agence <i class="bi bi-arrow-right"></i></a><a href="{{ route('equipe') }}" class="link-arrow">Rencontrer l'équipe <i class="bi bi-arrow-right"></i></a></div>
    </div>
  </div></div>
</section>

<section class="section bg-creme-2" id="analyses">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div><span class="kicker rv">Analyses</span><h2 class="h-section rv d1 mb-0">Nos <em>décryptages</em> et tribunes</h2></div>
      <a href="{{ route('analyses.index') }}" class="link-arrow rv d2">Toutes les analyses <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">@foreach($latest as $a)<div class="col-md-4 rv d{{ $loop->index }}{{ $loop->index > 1 ? ' d-none d-md-block' : '' }}">@include('partials.post-card', ['a' => $a, 'sizes' => '(min-width: 768px) 33vw, 100vw'])</div>@endforeach</div>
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
