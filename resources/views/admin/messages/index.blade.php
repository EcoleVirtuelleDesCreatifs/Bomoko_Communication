@extends('admin.layout')
@section('title', 'Demandes de contact')
@section('actions')<a href="{{ route('admin.messages.export') }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Exporter (CSV)</a>
@if($lastId && auth()->user()->isAdmin())<form method="post" action="{{ route('admin.messages.clear') }}" class="d-inline" data-confirm="Supprimer définitivement les {{ $counts->sum() }} demande(s), tous statuts confondus ? Cette action est irréversible.">@csrf @method('DELETE')<input type="hidden" name="last_id" value="{{ $lastId }}"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Tout supprimer</button></form>@endif
@endsection
@section('content')
@php $hasBudget = $messages->contains(fn ($m) => filled($m->budget)); $S = \App\Models\ContactMessage::STATUSES; @endphp
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.messages.index') }}" class="btn btn-sm {{ !request('statut') ? 'btn-brun' : 'btn-light' }}">Toutes</a>
  @foreach($S as $k => $l)<a href="?statut={{ $k }}" class="btn btn-sm {{ request('statut') === $k ? 'btn-brun' : 'btn-light' }}">{{ $l }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
  <form class="ms-auto"><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Rechercher…" aria-label="Rechercher une demande"></form>
</div>
<div class="table-a"><div class="table-responsive"><table class="table table-hover">
  <thead><tr><th>Date</th><th>Contact</th><th>Profil</th><th>Besoin</th>@if($hasBudget)<th>Budget</th>@endif<th>Statut</th></tr></thead>
  <tbody>
  @forelse($messages as $m)
    <tr class="{{ $m->status === 'new' ? 'fw-semibold' : '' }}">
      <td class="small text-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
      <td><a class="row-link" href="{{ route('admin.messages.show', $m) }}">{{ $m->name }}</a><div class="small text-muted fw-normal">{{ $m->email }}</div></td>
      <td class="small">{{ $m->organization }}<div class="text-muted fw-normal">{{ $m->structureLabel() }}</div></td>
      <td class="small fw-normal">{{ $m->meeting_at ? 'Rendez-vous · ' . $m->meeting_at->format('d/m/Y H:i') : $m->expertise }}<div class="text-muted">{{ \Illuminate\Support\Str::limit($m->message, 70) }}</div></td>
      @if($hasBudget)<td class="small text-nowrap fw-normal">{{ $m->budget }}</td>@endif
      <td><span class="st st-{{ $m->status }}">{{ $m->statusLabel() }}</span></td>
    </tr>
  @empty <tr><td colspan="6" class="empty"><i class="bi bi-inbox"></i>Aucune demande.</td></tr>
  @endforelse
  </tbody></table></div></div>
<div class="mt-3">{{ $messages->links() }}</div>
<p class="small text-muted mt-2">Une demande est supprimée automatiquement {{ \App\Models\ContactMessage::RETENTION_YEARS }} ans après sa dernière modification (statut ou note), comme l'annonce la politique de confidentialité.</p>
@endsection
