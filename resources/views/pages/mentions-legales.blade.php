@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Informations légales – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Mentions légales</li></ol></nav></div></div>
  <div id="hs11" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="{{ asset('assets/img/photos/1599474462637-eeedfe72b12f-1400.webp') }}" srcset="{{ asset('assets/img/photos/1599474462637-eeedfe72b12f-800.webp') }} 800w, {{ asset('assets/img/photos/1599474462637-eeedfe72b12f-1400.webp') }} 1400w, {{ asset('assets/img/photos/1599474462637-eeedfe72b12f-2000.webp') }} 2000w" sizes="100vw" alt="Immeubles d'affaires en plein jour" fetchpriority="high" decoding="sync"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Informations légales</span>
    <h1 class="anim a2">Mentions légales</h1>
    <p class="lead anim a3">Informations relatives à l'éditeur et à l'hébergement du site.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
@php
    $editeur = array_filter([
        'Dénomination' => setting('site_name', 'BOMOKO'),
        'Forme juridique' => setting('legal_form'),
        'Capital social' => setting('capital') ? setting('capital') . (preg_match('/[a-z]\s*$/i', setting('capital')) ? '' : ' FCFA') : null,
        'RCCM' => setting('rccm'),
        'Identifiant unique (IDU)' => setting('idu'),
        'Compte contribuable (NCC)' => setting('ncc'),
        'Siège social' => setting('legal_address'),
        'Bureaux' => setting('address') . ', ' . setting('city'),
        'Téléphone' => has_phone() ? setting('phone_display') : null,
        'E-mail' => setting('email'),
        'Directeur de la publication' => setting('publication_director'),
    ]);
@endphp
<section class="section"><div class="container"><div class="legal prose">
<h2>Éditeur du site</h2>
<dl class="legal-id">@foreach($editeur as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
@if(setting('host_info'))<h2>Hébergeur</h2><p>{{ setting('host_info') }}</p>@endif
<h2>Propriété intellectuelle</h2><p>L'ensemble des contenus de ce site (textes, logos, visuels, vidéos) est la propriété de BOMOKO ou de ses clients et partenaires, et ne peut être reproduit sans autorisation écrite préalable. Par discrétion, les noms et logos de nos clients ne sont pas publiés sur ce site.</p>
<h2>Crédits</h2><p>Conception et réalisation : BOMOKO. Photographies : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a> et auteurs crédités dans chaque article.</p>
<h2>Responsabilité</h2><p>BOMOKO s'efforce de fournir des informations exactes et à jour, sans pouvoir garantir l'absence d'erreurs. Les liens vers des sites tiers n'engagent pas sa responsabilité.</p>
</div></div></section>
@endsection
