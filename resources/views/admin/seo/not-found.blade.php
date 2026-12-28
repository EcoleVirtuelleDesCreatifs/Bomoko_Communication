@extends('admin.layout')
@section('title', 'Erreurs 404')
@section('content')
<p class="text-muted">Adresses demandées qui n'existent pas sur le site (anciens liens, fautes de frappe, liens cassés). Redirigez celles qui reçoivent des visites vers la bonne page pour conserver leur référencement.</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Adresse</th><th class="text-end">Visites</th><th>Provenance</th><th>Dernière</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
@forelse($logs as $l)
  <tr><td><code>{{ $l->path }}</code></td><td class="text-end fw-bold">{{ $l->hits }}</td><td class="small text-muted">{{ \Illuminate\Support\Str::limit($l->referrer, 50) ?: '—' }}</td><td class="small text-muted">{{ $l->updated_at->diffForHumans() }}</td>
  <td class="text-end text-nowrap">@if(auth()->user()->isAdmin())<a href="{{ route('admin.redirections.create', ['depuis' => $l->path]) }}" class="btn btn-sm btn-or"><i class="bi bi-signpost-split me-1"></i>Rediriger</a>@endif <x-admin.delete :action="route('admin.seo.404.destroy', $l)" confirm="Retirer cette entrée ?" /></td></tr>
@empty <tr><td colspan="5" class="empty"><i class="bi bi-emoji-smile"></i>Aucune erreur 404 enregistrée.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
