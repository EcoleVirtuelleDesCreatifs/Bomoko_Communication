@php $u = auth()->user(); $tab = fn (string $route, string $label, ?string $match = null) => '<li class="nav-item"><a class="nav-link' . (request()->routeIs(...explode('|', $match ?? $route)) ? ' active" aria-current="page' : '') . '" href="' . route($route) . '">' . e($label) . '</a></li>'; @endphp
<ul class="nav nav-tabs radar-tabs mb-3">
  {!! $tab('admin.veille.dashboard', 'Synthèse') !!}
  {!! $tab('admin.veille.index', 'Radar', 'admin.veille.index|admin.veille.show|admin.veille.create') !!}
  {!! $tab('admin.veille.bids', 'Candidatures') !!}
  {!! $tab('admin.veille.countries', 'Pays') !!}
  {!! $tab('admin.veille.buyers', 'Acheteurs') !!}
  {!! $tab('admin.veille.assets.index', 'Référentiel', 'admin.veille.assets.*') !!}
  @if($u->radar('decide')){!! $tab('admin.veille.catalogue', 'Catalogue', 'admin.veille.catalogue|admin.veille.services.*') !!}@endif
  @if($u->isAdmin())
  {!! $tab('admin.veille.sources.index', 'Sources', 'admin.veille.sources.*') !!}
  {!! $tab('admin.veille.settings', 'Réglages') !!}
  @endif
</ul>
