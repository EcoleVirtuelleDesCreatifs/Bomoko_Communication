@extends('admin.layout')
@section('title', 'Références clients')
@section('actions')<a href="{{ route('admin.secteurs.index') }}" class="btn btn-sm btn-light">Secteurs</a><a href="{{ route('admin.clients.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Ajouter une référence</a>@endsection
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <p class="text-muted mb-0">Liste interne : par discrétion, les noms et les logos ne sont pas publiés. Le site affiche seulement les nombres réglés dans <a href="{{ route('admin.secteurs.index') }}">Secteurs</a>.@if(!request('secteur')) Glissez une ligne pour la déplacer.@endif</p>
  <form><select name="secteur" aria-label="Filtrer par secteur" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Tous les secteurs</option>@foreach($sectors as $s)<option value="{{ $s->id }}" @selected(request('secteur') == $s->id)>{{ $s->name }}</option>@endforeach</select></form>
</div>
<div class="table-a"><div class="table-responsive"><table class="table table-hover">
  <thead><tr><th><span class="visually-hidden">Déplacer</span></th><th>Logo</th><th>Nom</th><th>Secteur</th><th>Pays</th><th>Active</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
  <tbody @if(!request('secteur')) data-sortable="{{ route('admin.clients.reorder') }}"@endif>
  @forelse($clients as $c)
    <tr data-id="{{ $c->id }}"><td>@if(!request('secteur'))<i class="bi bi-grip-vertical drag" aria-hidden="true"></i>@endif</td><td>@if($c->logo)<img src="{{ $c->logoUrl() }}" class="logo-s" alt="" loading="lazy">@endif</td><td class="fw-semibold">{{ $c->name }}</td><td class="small">{{ $c->sector?->name }}</td><td class="small">{{ $c->country }}</td>
      <td>{!! $c->is_active ? '<i class="bi bi-check-lg text-success" role="img" aria-label="Oui"></i>' : '<span class="st st-draft">Masquée</span>' !!}</td>
      <td class="text-end text-nowrap"><a href="{{ route('admin.clients.edit', $c) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.clients.destroy', $c)" confirm="Supprimer cette référence ?" /></td></tr>
  @empty <tr><td colspan="7" class="empty"><i class="bi bi-award"></i>Aucune référence.</td></tr>
  @endforelse
  </tbody></table></div></div>
@endsection
