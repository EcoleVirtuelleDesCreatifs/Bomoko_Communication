@extends('admin.layout')
@section('title', 'Rubriques des analyses')
@section('actions')<a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvelle rubrique</a>@endsection
@section('content')
<p class="text-muted">Chaque rubrique a sa propre page indexable (<code>/analyses/rubrique/…</code>), avec son titre et sa description SEO.</p>
<div class="table-a"><table class="table table-hover">
  <thead><tr><th>Ordre</th><th>Nom</th><th>Adresse</th><th class="text-end">Analyses</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
  <tbody>
  @forelse($categories as $c)
    <tr><td>{{ $c->position }}</td><td class="fw-semibold">{{ $c->name }}</td><td class="small"><a href="{{ route('analyses.category', $c) }}" target="_blank" rel="noopener">/analyses/rubrique/{{ $c->slug }}</a></td><td class="text-end">{{ $c->articles_count }}</td>
      <td class="text-end text-nowrap"><a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.categories.destroy', $c)" confirm="Supprimer cette rubrique ? Les analyses seront conservées sans rubrique." /></td></tr>
  @empty <tr><td colspan="5" class="empty">Aucune rubrique.</td></tr>
  @endforelse
  </tbody></table></div>
@endsection
