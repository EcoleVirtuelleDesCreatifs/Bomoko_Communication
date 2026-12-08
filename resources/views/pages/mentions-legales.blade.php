@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Informations légales – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Mentions légales</li></ol></nav></div></div>
  <div id="hs11" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1599474462637-eeedfe72b12f?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Immeubles d'affaires en plein jour" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Informations légales</span>
    <h1 class="anim a2">Mentions légales</h1>
    <p class="lead anim a3">Informations relatives à l'éditeur et à l'hébergement du site.</p>
    
    
  </div></div>
</div></div>
  </div>
  
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')
@php $T = fn ($k, $label) => setting($k) ? e(setting($k)) : '<span class="todo">[' . $label . ']</span>'; @endphp
<section class="section"><div class="container"><div class="legal prose">
<h2>Éditeur du site</h2><p>BOMOKO, {!! $T('legal_form', 'forme juridique') !!} au capital de {!! $T('capital', 'montant') !!} FCFA, immatriculée au RCCM d'Abidjan sous le numéro {!! $T('rccm', 'RCCM') !!}, compte contribuable {!! $T('ncc', 'NCC') !!}.<br>Siège social : {{ setting('address') }}, Abidjan, Côte d'Ivoire.<br>Téléphone : {{ setting('phone_display') }} · E-mail : {{ setting('email') }}</p>
<h2>Directeur de la publication</h2><p>{!! $T('publication_director', 'Prénom Nom, fonction') !!}</p>
<h2>Hébergement</h2><p>{!! $T('host_info', "Nom de l'hébergeur, adresse, téléphone") !!}</p>
<h2>Propriété intellectuelle</h2><p>L'ensemble des contenus de ce site (textes, logos, visuels, vidéos) est la propriété de BOMOKO ou de ses clients et partenaires, et ne peut être reproduit sans autorisation écrite préalable. Les logos clients sont publiés avec leur accord.</p>
<h2>Crédits</h2><p>Conception et réalisation : BOMOKO. Photographies d'illustration : Unsplash.</p>
<h2>Responsabilité</h2><p>BOMOKO s'efforce de fournir des informations exactes et à jour, sans pouvoir garantir l'absence d'erreurs. Les liens vers des sites tiers n'engagent pas sa responsabilité.</p>
</div></div></section>
@endsection
