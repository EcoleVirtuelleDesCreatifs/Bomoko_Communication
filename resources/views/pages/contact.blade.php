@extends('layouts.site')

@section('hero')
<header class="hs page" aria-roledescription="carrousel" aria-label="Contact – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Contact</li></ol></nav></div></div>
  <div id="hs10" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1758876202167-f81c995c3fdc?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1758876202167-f81c995c3fdc?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1758876202167-f81c995c3fdc?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1758876202167-f81c995c3fdc?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Jeune femme au téléphone à son bureau" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Contact</span>
    <h1 class="anim a2">Parlons de <span class="gold">votre projet</span>.</h1>
    <p class="lead anim a3">{{ setting('address') }}, Abidjan. Par formulaire, e-mail, WhatsApp ou en rendez-vous.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="2 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1573164574572-cb89e39749b4?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1573164574572-cb89e39749b4?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1573164574572-cb89e39749b4?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1573164574572-cb89e39749b4?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Réunion de travail autour d'une table" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Rendez-vous</span>
    <h2 class="hs-title anim a2">Un premier échange de <span class="gold">30 minutes</span>.</h2>
    <p class="lead anim a3">Gratuit et confidentiel, en visio ou dans nos bureaux d'Abidjan.</p>
    
    
  </div></div>
</div><div class="carousel-item" role="group" aria-roledescription="diapositive" aria-label="3 sur 3">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1648770664367-54d43741edf1?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="La ville vue depuis la lagune" loading="lazy" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Nous trouver</span>
    <h2 class="hs-title anim a2">Basés à <span class="gold">Abidjan</span>.</h2>
    <p class="lead anim a3">Au cœur de l'Afrique de l'Ouest, à l'écoute de tout le continent.</p>
    
    
  </div></div>
</div></div>
  </div>
  <div class="hs-controls"><div class="container">
  <span class="hs-count" aria-hidden="true"><b>01</b> / 03</span>
  <div class="hs-bars"><button type="button" aria-label="Aller à la diapositive 1"><span class="track"><span class="fill"></span></span><span class="lbl">Contact</span></button><button type="button" aria-label="Aller à la diapositive 2"><span class="track"><span class="fill"></span></span><span class="lbl">Rendez-vous</span></button><button type="button" aria-label="Aller à la diapositive 3"><span class="track"><span class="fill"></span></span><span class="lbl">Nous trouver</span></button></div>
  <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
</div></div>
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')

<section class="section">
  <div class="container">
    <div class="row g-4 mb-5">
      <div class="col-sm-6 col-lg-3 rv"><a class="contact-tile" href="tel:{{ setting('phone_tel') }}"><i class="bi bi-telephone" aria-hidden="true"></i><div><small>Téléphone</small><strong>{{ setting('phone_display') }}</strong><br><span>{{ setting('opening_hours') }}</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d1"><a class="contact-tile" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i><div><small>WhatsApp</small><strong>Écrivez-nous</strong><br><span>Réponse rapide en journée</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d2"><a class="contact-tile" href="mailto:{{ setting('email') }}"><i class="bi bi-envelope" aria-hidden="true"></i><div><small>E-mail</small><strong>{{ setting('email') }}</strong><br><span>Une réponse personnalisée</span></div></a></div>
      <div class="col-sm-6 col-lg-3 rv d3"><div class="contact-tile"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><small>Adresse</small><strong>{{ setting('address') }}</strong><br><span>{{ setting('city') }}</span></div></div></div>
    </div>
    <div class="row g-4 g-lg-5">
      <div class="col-lg-7 rv"><div class="form-panel"><h2 class="h3 mb-1">Décrivez-nous votre projet</h2><p class="text-muted mb-4">Trois étapes, deux minutes. Toutes les informations restent confidentielles.</p>
        @include('partials.qform', ['prefix' => 'p', 'inline' => true])
      </div></div>
      <div class="col-lg-5">
        <div class="card-bk card-dark mb-4 rv d1" id="rdv"><div class="ico"><i class="bi bi-calendar-check"></i></div><h3>Réserver un rendez-vous</h3><p class="mb-3">Un échange de 30 minutes en visio ou dans nos bureaux, gratuit et confidentiel.</p>
          @if(setting('booking_url'))<a class="btn btn-or" href="{{ setting('booking_url') }}" target="_blank" rel="noopener">Choisir un créneau <i class="bi bi-arrow-right ms-1"></i></a>
          @else<button class="btn btn-or" data-bs-toggle="modal" data-bs-target="#contactModal">Proposer un créneau <i class="bi bi-arrow-right ms-1"></i></button>@endif
        </div>
        @if(setting('kit_media'))
        <div class="kit rv d2"><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i><div><strong style="color:var(--brun)">Kit média</strong><p class="small text-muted mb-1">Présentation de l'agence, logos, photos HD, contacts presse.</p><a class="link-arrow" href="{{ media_url(setting('kit_media')) }}">Télécharger le PDF <i class="bi bi-arrow-right"></i></a></div></div>
        @endif
        <div class="mt-4 rv d3"><h3 class="h6 kicker">Presse, partenariats, candidatures</h3><p class="mb-0"><a href="mailto:{{ setting('email_presse') }}">{{ setting('email_presse') }}</a></p></div>
      </div>
    </div>
  </div>
</section>
@php $lat = (float) setting('geo_lat', 5.3245); $lng = (float) setting('geo_lng', -4.0185); @endphp
<section class="pb-5"><div class="container"><div class="map-ph real rv">
  <iframe class="map-frame" title="Plan d'accès : Abidjan" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox={{ $lng - 0.015 }}%2C{{ $lat - 0.0135 }}%2C{{ $lng + 0.015 }}%2C{{ $lat + 0.0135 }}&amp;layer=mapnik&amp;marker={{ $lat }}%2C{{ $lng }}"></iframe>
  <div class="card-map"><strong style="color:var(--brun)">BOMOKO</strong><br><span class="small text-muted">{{ setting('address') }}, Abidjan</span><br><a class="fw-semibold d-inline-block py-1" href="https://www.openstreetmap.org/?mlat={{ $lat }}&amp;mlon={{ $lng }}#map=17/{{ $lat }}/{{ $lng }}" target="_blank" rel="noopener">Agrandir la carte <i class="bi bi-box-arrow-up-right"></i></a></div>
</div></div></section>
@endsection
