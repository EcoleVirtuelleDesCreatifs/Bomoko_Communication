@extends('admin.layout')
@section('title', 'Références clients')
@section('actions')<a href="{{ route('admin.secteurs.index') }}" class="btn btn-sm btn-light">Secteurs</a><a href="{{ route('admin.clients.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Ajouter une référence</a>@endsection
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <p class="text-muted mb-0">Glissez-déposez les lignes pour changer l'ordre d'affichage sur le site.</p>
  <form><select name="secteur" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Tous les secteurs</option>@foreach($sectors as $s)<option value="{{ $s->id }}" @selected(request('secteur') == $s->id)>{{ $s->name }}</option>@endforeach</select></form>
</div>
<div class="table-a"><div class="table-responsive"><table class="table table-hover">
  <thead><tr><th></th><th>Logo</th><th>Nom</th><th>Secteur</th><th>Pays</th><th>Accueil</th><th>Visible</th><th></th></tr></thead>
  <tbody data-sortable="{{ request('secteur') ? '' : route('admin.clients.reorder') }}">
  @forelse($clients as $c)
    <tr data-id="{{ $c->id }}"><td><i class="bi bi-grip-vertical drag"></i></td><td><img src="{{ $c->logoUrl() }}" class="logo-s" alt=""></td><td class="fw-semibold">{{ $c->name }}</td><td class="small">{{ $c->sector?->name }}</td><td class="small">{{ $c->country }}</td>
      <td>{!! $c->on_home ? '<i class="bi bi-check-lg text-success"></i>' : '<span class="text-muted">—</span>' !!}</td><td>{!! $c->is_active ? '<i class="bi bi-check-lg text-success"></i>' : '<span class="st st-draft">Masquée</span>' !!}</td>
      <td class="text-end text-nowrap"><a href="{{ route('admin.clients.edit', $c) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.clients.destroy', $c)" confirm="Supprimer cette référence ?" /></td></tr>
  @empty <tr><td colspan="8" class="empty"><i class="bi bi-award"></i>Aucune référence.</td></tr>
  @endforelse
  </tbody></table></div></div>
@endsection
