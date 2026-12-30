<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link{{ request()->routeIs('admin.veille.index') ? ' active' : '' }}" href="{{ route('admin.veille.index') }}">Offres</a></li>
  <li class="nav-item"><a class="nav-link{{ request()->routeIs('admin.veille.countries') ? ' active' : '' }}" href="{{ route('admin.veille.countries') }}">Pays</a></li>
  <li class="nav-item"><a class="nav-link{{ request()->routeIs('admin.veille.buyers') ? ' active' : '' }}" href="{{ route('admin.veille.buyers') }}">Émetteurs</a></li>
  @if(auth()->user()->isAdmin())
  <li class="nav-item"><a class="nav-link{{ request()->routeIs('admin.veille.sources.*') ? ' active' : '' }}" href="{{ route('admin.veille.sources.index') }}">Sources</a></li>
  <li class="nav-item"><a class="nav-link{{ request()->routeIs('admin.veille.settings') ? ' active' : '' }}" href="{{ route('admin.veille.settings') }}">Réglages</a></li>
  @endif
</ul>
