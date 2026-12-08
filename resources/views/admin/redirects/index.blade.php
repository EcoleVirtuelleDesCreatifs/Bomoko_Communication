@extends('admin.layout')
@section('title', 'Redirections')
@section('actions')<a href="{{ route('admin.redirections.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvelle redirection</a>@endsection
@section('content')
<p class="text-muted">Indispensable lors de la mise en ligne : redirigez les adresses de l'ancien site bomoko-africa.com vers les nouvelles pages (301 = définitive, transmet le référencement). Les anciennes adresses <code>.html</code> de la maquette sont déjà redirigées automatiquement.</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Ancienne adresse</th><th>Nouvelle adresse</th><th>Type</th><th class="text-end">Utilisations</th><th>Active</th><th></th></tr></thead><tbody>
@forelse($redirects as $r)
  <tr><td><code>{{ $r->from_path }}</code></td><td class="small"><a href="{{ url($r->to_url) }}" target="_blank">{{ $r->to_url }}</a></td><td>{{ $r->status_code }}</td><td class="text-end">{{ $r->hits }}</td><td>{!! $r->is_active ? '<i class="bi bi-check-lg text-success"></i>' : '—' !!}</td>
  <td class="text-end text-nowrap"><a href="{{ route('admin.redirections.edit', $r) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.redirections.destroy', $r)" confirm="Supprimer cette redirection ?" /></td></tr>
@empty <tr><td colspan="6" class="empty"><i class="bi bi-signpost-split"></i>Aucune redirection personnalisée.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-3">{{ $redirects->links() }}</div>
@endsection
