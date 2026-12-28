<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Tableau de bord') · BOMOKO</title>
<link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}" rel="stylesheet">
@stack('head')
</head>
<body class="adm">
@php
  $newMessages = \App\Models\ContactMessage::where('status', 'new')->count();
  $menu = [
    ['Pilotage', [
      ['admin.dashboard', 'speedometer2', 'Tableau de bord', ['admin.dashboard']],
      ['admin.stats', 'graph-up-arrow', 'Statistiques', ['admin.stats']],
    ]],
    ['Contenus', [
      ['admin.articles.index', 'journal-text', 'Analyses', ['admin.articles.*']],
      ['admin.categories.index', 'tags', 'Rubriques', ['admin.categories.*']],
      ['admin.translations.index', 'translate', 'Version anglaise', ['admin.translations.*']],
      ['admin.clients.index', 'award', 'Références', ['admin.clients.*']],
      ['admin.secteurs.index', 'diagram-3', 'Secteurs', ['admin.secteurs.*']],
      ['admin.equipe.index', 'people', 'Équipe', ['admin.equipe.*']],
    ]],
    ['Relation client', [
      ['admin.messages.index', 'inbox', 'Demandes', ['admin.messages.*'], $newMessages],
      ['admin.newsletter.index', 'envelope-paper', 'Newsletter', ['admin.newsletter.*']],
    ]],
    ['Référencement', [
      ['admin.seo.index', 'search', 'SEO des pages', ['admin.seo.index', 'admin.seo.edit']],
      ['admin.seo.audit', 'clipboard2-check', 'Audit SEO', ['admin.seo.audit']],
      ['admin.seo.404', 'exclamation-octagon', 'Erreurs 404', ['admin.seo.404']],
    ]],
  ];
  if (auth()->user()->isAdmin()) {
    $menu[3][1][] = ['admin.redirections.index', 'signpost-split', 'Redirections', ['admin.redirections.*']];
    $menu[] = ['Administration', [
      ['admin.settings.edit', 'gear', 'Paramètres', ['admin.settings.*']],
      ['admin.utilisateurs.index', 'person-gear', 'Utilisateurs', ['admin.utilisateurs.*']],
    ]];
  }
@endphp
<aside class="adm-side" id="admSide">
  <a class="adm-brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('assets/img/logo/bomoko-logo-blanc.svg') }}" alt="BOMOKO" width="130" height="27"><span>Tableau de bord</span></a>
  <nav>
    @foreach($menu as [$group, $items])
      <div class="adm-group">{{ $group }}</div>
      @foreach($items as $it)
        <a href="{{ route($it[0]) }}" class="{{ request()->routeIs(...$it[3]) ? 'on' : '' }}"><i class="bi bi-{{ $it[1] }}"></i><span>{{ $it[2] }}</span>@if(!empty($it[4]))<b class="badge-n">{{ $it[4] }}</b>@endif</a>
      @endforeach
    @endforeach
  </nav>
  <a class="adm-site" href="{{ route('home') }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
</aside>
<div class="adm-main">
  <header class="adm-top">
    <button class="btn btn-sm btn-light d-lg-none" type="button" onclick="document.body.classList.toggle('side-open')" aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
    <h1 class="adm-title">@yield('title', 'Tableau de bord')</h1>
    <div class="ms-auto d-flex align-items-center gap-2">
      @yield('actions')
      <div class="dropdown">
        <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i><span class="d-none d-md-inline">{{ auth()->user()->name }}</span></button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text small text-muted">{{ \App\Models\User::ROLES[auth()->user()->role] ?? '' }}</span></li>
          <li><a class="dropdown-item" href="{{ route('admin.profile') }}"><i class="bi bi-person me-2"></i>Mon profil</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><form method="post" action="{{ route('admin.logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button></form></li>
        </ul>
      </div>
    </div>
  </header>
  <div class="adm-content">
    @if(session('status'))<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>{{ session('status') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>Le formulaire contient {{ $errors->count() }} erreur(s) : {{ $errors->first() }}</div>@endif
    @yield('content')
  </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/admin/admin.js') }}?v={{ filemtime(public_path('assets/admin/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
