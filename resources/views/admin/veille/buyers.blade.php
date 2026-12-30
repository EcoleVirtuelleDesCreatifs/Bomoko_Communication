@extends('admin.layout')
@section('title', 'Radar BOMOKO : émetteurs')
@section('actions')<a href="{{ route('admin.veille.buyers.export', request()->query()) }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Exporter (CSV)</a>@endsection
@section('content')
@php use App\Support\Veille\Issuer; @endphp
@include('admin.veille._tabs')
<p class="text-muted">Ministères, collectivités et organismes repérés dans les avis. L'annuaire s'enrichit à chaque recherche ; un émetteur y reste même quand ses avis sont clos.</p>
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.veille.buyers') }}" class="btn btn-sm {{ request('nature') ? 'btn-light' : 'btn-brun' }}">Tous <span class="opacity-75">{{ $counts->sum() }}</span></a>
  @foreach(Issuer::KINDS as $k => $l)<a href="{{ route('admin.veille.buyers', ['nature' => $k]) }}" class="btn btn-sm {{ request('nature') === $k ? 'btn-brun' : 'btn-light' }}"@if(request('nature') === $k) aria-current="true"@endif>{{ $l }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
</div>
<form class="row g-2 mb-3"><input type="hidden" name="nature" value="{{ request('nature') }}">
  <div class="col-md-6"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Rechercher un émetteur…" aria-label="Rechercher un émetteur"></div>
  <div class="col-8 col-md-4"><select name="pays" class="form-select" aria-label="Pays"><option value="">Tous les pays</option>@foreach($countries as $c => $n)<option value="{{ $c }}" @selected(request('pays') === $c)>{{ $n }}</option>@endforeach</select></div>
  <div class="col-4 col-md-2"><button class="btn btn-light w-100">Filtrer</button></div>
</form>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Émetteur</th><th>Pays</th><th>Nature</th><th class="text-end">Avis repérés</th><th>Dernier avis</th></tr></thead><tbody>
@forelse($buyers as $b)
  <tr><td style="min-width:240px"><a href="{{ route('admin.veille.index', ['vue' => 'toutes', 'acheteur' => $b->name]) }}">{{ $b->name }}</a></td><td class="small">{{ $b->countryName() }}</td><td class="small">{{ Issuer::KINDS[$b->kind] ?? '' }}</td><td class="text-end">{{ $b->notices }}</td><td class="small text-nowrap">{{ $b->last_notice_at?->format('d/m/Y') }}</td></tr>
@empty
  <tr><td colspan="5" class="text-muted">Aucun émetteur ici. L'annuaire se remplit dès la première recherche.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-3">{{ $buyers->links() }}</div>
@endsection
