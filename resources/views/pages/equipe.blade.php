@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Équipe – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Équipe</li></ol></nav></div></div>
  <div id="hs7" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><picture><source media="(max-width: 767px)" srcset="{{ asset('assets/img/visuels/cover-equipe-multiculturelle-mobile.webp') }}"><img src="{{ asset('assets/img/visuels/cover-equipe-multiculturelle-1881.webp') }}" srcset="{{ asset('assets/img/visuels/cover-equipe-multiculturelle-1200.webp') }} 1200w, {{ asset('assets/img/visuels/cover-equipe-multiculturelle-1881.webp') }} 1881w" sizes="max(100vw, 1400px)" style="object-position:75% 50%" alt="Trois collègues complices marchent en discutant dans une cour arborée" fetchpriority="high" decoding="sync"></picture></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Équipe</span>
    <h1 class="anim a2">Une équipe <span class="gold">multiculturelle</span>, une passion commune.</h1>
    <p class="lead anim a3">Écrire des stratégies puissantes, précises et engagées.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><picture><source media="(max-width: 767px)" srcset="{{ asset('assets/img/visuels/cover-equipe-continents-mobile.webp') }}"><img src="{{ asset('assets/img/visuels/cover-equipe-continents-1881.webp') }}" srcset="{{ asset('assets/img/visuels/cover-equipe-continents-1200.webp') }} 1200w, {{ asset('assets/img/visuels/cover-equipe-continents-1881.webp') }} 1881w" sizes="max(100vw, 1400px)" style="object-position:100% 50%" alt="Consultante en visioconférence avec deux interlocuteurs, face à la lagune d'Abidjan" loading="lazy" decoding="async"></picture></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Conseil</span>
    <h2 class="hs-title anim a2">Des expériences sur <span class="gold">plusieurs continents</span>.</h2>
    <p class="lead anim a3">En agences de conseil en communication comme dans le pilotage de projets institutionnels et de développement.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><picture><source media="(max-width: 767px)" srcset="{{ asset('assets/img/visuels/cover-equipe-sur-mesure-mobile.webp') }}"><img src="{{ asset('assets/img/visuels/cover-equipe-sur-mesure-1881.webp') }}" srcset="{{ asset('assets/img/visuels/cover-equipe-sur-mesure-1200.webp') }} 1200w, {{ asset('assets/img/visuels/cover-equipe-sur-mesure-1881.webp') }} 1881w" sizes="max(100vw, 1400px)" style="object-position:75% 50%" alt="Créatrice présentant un vêtement tissé à un homme qui prend des notes" loading="lazy" decoding="async"></picture></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Sur mesure</span>
    <h2 class="hs-title anim a2">Des narratifs <span class="gold">adaptés</span> à chaque client.</h2>
    <p class="lead anim a3">Méthodes et ressources ajustées aux enjeux spécifiques de chacun.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button"><span class="visually-hidden">Diapositive 1 :</span><span class="track"><span class="fill"></span></span><span class="lbl">Équipe</span></button><button type="button"><span class="visually-hidden">Diapositive 2 :</span><span class="track"><span class="fill"></span></span><span class="lbl">Conseil</span></button><button type="button"><span class="visually-hidden">Diapositive 3 :</span><span class="track"><span class="fill"></span></span><span class="lbl">Sur mesure</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
</header>
@endsection

@section('content')

<section class="section" id="valeur">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-5 rv"><figure class="art-frame"><div class="ph-img ratio-45"><img width="1122" height="1402" src="{{ asset('assets/img/visuels/equipe-reunion-1122.webp') }}" srcset="{{ asset('assets/img/visuels/equipe-reunion-600.webp') }} 600w, {{ asset('assets/img/visuels/equipe-reunion-1122.webp') }} 1122w" sizes="(min-width: 992px) 40vw, 100vw" alt="Quatre collègues échangent autour d'une table de travail" loading="lazy" decoding="async"></div></figure></div>
    <div class="col-lg-7">
      <span class="ghost-word" aria-hidden="true" data-w="Équipe"></span>
      <span class="kicker rv">Notre valeur ajoutée</span>
      <h2 class="h-section rv d1">Pluridisciplinaire, technique, <em>engagée</em>.</h2>
      <p class="sub rv d2">Une équipe multiculturelle, des expériences professionnelles sur différents continents, et une passion commune : écrire des stratégies puissantes, précises et engagées.</p>
    </div>
  </div>
  <div class="row g-4 mt-4"><div class="col-md-4 rv d0"><div class="card-bk"><div class="ico"><i class="bi bi-globe2" aria-hidden="true"></i></div><h3>Une équipe multiculturelle</h3><p>Des expériences professionnelles sur différents continents, en agences de conseil en communication comme dans la mise en œuvre et le pilotage de projets institutionnels et de développement, dans le public et le privé.</p></div></div><div class="col-md-4 rv d1"><div class="card-bk"><div class="ico"><i class="bi bi-compass" aria-hidden="true"></i></div><h3>Un fort leadership</h3><p>Une passion commune : écrire des stratégies puissantes, précises et engagées.</p></div></div><div class="col-md-4 rv d2"><div class="card-bk"><div class="ico"><i class="bi bi-sliders" aria-hidden="true"></i></div><h3>Des narratifs adaptés</h3><p>Une détermination à adapter les narratifs, les méthodes et les ressources aux enjeux spécifiques de chacun de nos clients.</p></div></div></div></div>
</section>

@php $members = $members->reject(fn ($m) => str_starts_with($m->name, '[')); @endphp
@if($members->isNotEmpty())
<section class="section bg-white" id="associes">
  <div class="container">
    <span class="kicker rv">L'équipe</span>
    <h2 class="h-section rv d1 mb-2">Les visages de <em>BOMOKO</em></h2>
    <p class="sub mb-5 rv d2">Des profils complémentaires, réunis par une même exigence.</p>
    <div class="row g-4">
      @foreach($members as $m)
      <div class="col-md-6 col-lg-4 rv d{{ $loop->index % 3 }}"><article class="partner">
        <div class="ph"@unless($m->photo) aria-hidden="true"@endunless>@if($m->photo)<img src="{{ media_url($m->photo, 600) }}" alt="Portrait de {{ $m->name }}" loading="lazy" decoding="async">@else<i class="bi bi-person" aria-hidden="true"></i>@endif</div>
        <div class="body"><h3>{{ $m->name }}</h3><div class="role">{{ $m->role }}</div>
          @if($m->bio && !str_starts_with($m->bio, '['))<p>{{ $m->bio }}</p>@endif
          @if($m->linkedin || $m->email)<div class="d-flex gap-3 mt-2">@if($m->linkedin)<a href="{{ $m->linkedin }}" target="_blank" rel="noopener" aria-label="{{ $m->name }} sur LinkedIn"><i class="bi bi-linkedin"></i></a>@endif @if($m->email)<a href="mailto:{{ $m->email }}" aria-label="Écrire à {{ $m->name }}"><i class="bi bi-envelope"></i></a>@endif</div>@endif
        </div>
      </article></div>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="section bg-creme-2" id="recrutement">
  <div class="container"><div class="row g-4 g-lg-5 align-items-center">
    <div class="col-lg-7">
      <span class="kicker rv">Nous rejoindre</span>
      <h2 class="h-section rv d1">Vous partagez notre <em>exigence</em> ?</h2>
      <p class="sub rv d2">Stratèges, rédacteurs, créatifs, spécialistes des médias et du digital : envoyez-nous votre candidature et dites-nous ce que vous apporteriez à nos clients.</p>
    </div>
    <div class="col-lg-5 rv d1"><a class="job" href="mailto:{{ setting('email_rh') }}?subject=Candidature%20spontan%C3%A9e"><div><h3>Candidature spontanée</h3><div class="meta"><span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Abidjan</span><span><i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ setting('email') }}</span></div></div><i class="bi bi-arrow-right fs-4" aria-hidden="true"></i></a></div>
  </div></div>
</section>
<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>Envie de rencontrer l'équipe ?</h2><p class="text-muted mb-0 mt-2">Écrivez-nous : nous vous répondons rapidement.</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  @if(has_whatsapp())<a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>@endif</div>
</div></div></section>
@endsection
