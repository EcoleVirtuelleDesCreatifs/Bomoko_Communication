@extends('admin.layout')
@section('title', 'Secteurs des références')
@section('actions')<a href="{{ route('admin.secteurs.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouveau secteur</a>@endsection
@section('content')
<p class="text-muted">Les secteurs servent de filtres sur la page Références.</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Ordre</th><th>Nom</th><th>Identifiant</th><th class="text-end">Références</th><th></th></tr></thead><tbody>
@foreach($sectors as $s)
  <tr><td>{{ $s->position }}</td><td class="fw-semibold">{{ $s->name }}</td><td class="small text-muted">{{ $s->slug }}</td><td class="text-end">{{ $s->clients_count }}</td>
  <td class="text-end text-nowrap"><a href="{{ route('admin.secteurs.edit', $s) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.secteurs.destroy', $s)" confirm="Supprimer ce secteur ?" /></td></tr>
@endforeach
</tbody></table></div>
@endsection
