@php
    $nav = [['agence', "L'agence", ['agence']], ['expertises', 'Expertises', ['expertises', 'expertises.show']],
            ['references', 'Références', ['references']], ['equipe', 'Équipe', ['equipe']],
            ['analyses.index', 'Analyses', ['analyses.index', 'analyses.show', 'analyses.category']]];
@endphp
<a href="#main" class="skip">Aller au contenu</a>
<nav class="navbar navbar-expand-lg nav-bk fixed-top" id="nav" aria-label="Navigation principale">
  <div class="container">
    <a class="logo" href="{{ route('home') }}" title="Retour à l'accueil"><img src="{{ asset('assets/img/logo/bomoko-logo-blanc.svg') }}" alt="BOMOKO" width="160" height="33"></a>
    <div class="d-flex align-items-center gap-2 order-lg-3">
      {{-- Traduction automatique : sur la page traduite, bomoko.js inverse l'état et ramène au français --}}
      <div class="lang notranslate" translate="no" role="group" aria-label="Langue / Language"><a class="on" lang="fr" href="{{ url()->current() }}" data-lang="fr" data-home="{{ url()->current() }}" aria-current="true" aria-label="Français">FR</a><a lang="en" href="{{ english_url() }}" data-lang="en" rel="nofollow" aria-label="English (automatic translation)" title="Automatic translation by Google">EN</a></div>
      <a class="btn btn-or btn-sm px-3 py-2 d-none d-sm-inline-block" href="{{ route('contact') }}">Contact</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><span class="burger" aria-hidden="true"></span></button>
    </div>
    <div class="collapse navbar-collapse order-lg-2" id="menu">
      <ul class="navbar-nav mx-auto">
        @foreach($nav as [$r, $label, $active])
          @php $on = request()->routeIs(...$active); @endphp
          <li class="nav-item"><a class="nav-link{{ $on ? ' current' : '' }}" href="{{ route($r) }}"@if($on) aria-current="page"@endif>{{ $label }}</a></li>
        @endforeach
        <li class="nav-item d-sm-none"><a class="nav-link" href="{{ route('contact') }}">Contact</a></li>
      </ul>
    </div>
  </div>
</nav>
