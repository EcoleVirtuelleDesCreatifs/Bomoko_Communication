@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Navigation – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Plan du site</li></ol></nav></div></div>
  <div id="hs13" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="{{ asset('assets/img/photos/1718766304636-cb9309953a55-1400.webp') }}" srcset="{{ asset('assets/img/photos/1718766304636-cb9309953a55-800.webp') }} 800w, {{ asset('assets/img/photos/1718766304636-cb9309953a55-1400.webp') }} 1400w, {{ asset('assets/img/photos/1718766304636-cb9309953a55-2000.webp') }} 2000w" sizes="100vw" alt="Vue d'une ville africaine depuis un toit" fetchpriority="high" decoding="sync"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Navigation</span>
    <h1 class="anim a2">Plan du site</h1>
    <p class="lead anim a3">Toutes les pages de bomoko-africa.com.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
<section class="section"><div class="container"><div class="row g-4 g-lg-5"><div class="col-sm-6 col-lg-3 sitemap-col"><h2>L'agence</h2><ul><li><a href="{{ route('home') }}">Accueil</a></li><li><a href="{{ route('agence') }}">L'agence</a></li><li><a href="{{ route('agence') }}#mission">Mission</a></li><li><a href="{{ route('agence') }}#vision">Vision</a></li><li><a href="{{ route('agence') }}#presence">Présence</a></li></ul></div><div class="col-sm-6 col-lg-3 sitemap-col"><h2>Expertises</h2><ul><li><a href="{{ route('expertises') }}">Toutes les expertises</a></li><li><a href="{{ route('expertises') }}#offre">Notre offre</a></li><li><a href="{{ route('expertises.show', 'creation-de-sens') }}">Création de sens</a></li><li><a href="{{ route('expertises.show', 'communication-a-impact') }}">Communication à impact</a></li><li><a href="{{ route('expertises.show', 'production-de-contenu') }}">Production de contenu</a></li></ul></div><div class="col-sm-6 col-lg-3 sitemap-col"><h2>Preuves</h2><ul><li><a href="{{ route('references') }}">Références</a></li><li><a href="{{ route('equipe') }}">Équipe</a></li><li><a href="{{ route('equipe') }}#valeur">Valeur ajoutée</a></li><li><a href="{{ route('equipe') }}#recrutement">Nous rejoindre</a></li><li><a href="{{ route('analyses.index') }}">Analyses</a></li></ul></div><div class="col-sm-6 col-lg-3 sitemap-col"><h2>Contact & légal</h2><ul><li><a href="{{ route('contact') }}">Contact</a></li><li><a href="{{ route('contact') }}#rdv">Rendez-vous</a></li><li><a href="{{ route('mentions-legales') }}">Mentions légales</a></li><li><a href="{{ route('confidentialite') }}">Politique de confidentialité</a></li></ul></div></div>
<div class="row g-4 g-lg-5 mt-2"><div class="col-12 sitemap-col"><h2>Analyses</h2><ul class="row list-unstyled">@foreach($sitemapArticles as $a)<li class="col-md-6"><a href="{{ $a->url() }}">{{ $a->title }}</a></li>@endforeach @foreach($sitemapCategories as $c)<li class="col-md-6"><a href="{{ route('analyses.category', $c) }}">Rubrique : {{ $c->name }}</a></li>@endforeach</ul></div></div>
</div></section>
@endsection
