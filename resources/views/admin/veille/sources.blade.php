@extends('admin.layout')
@section('title', 'Radar BOMOKO : sources')
@section('actions')<a href="{{ route('admin.veille.sources.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Ajouter un site</a>@endsection
@section('content')
@include('admin.veille._tabs')
<p class="text-muted">Sites officiels lus à chaque passage. Ajoutez un portail en collant l'adresse de sa liste d'avis : les intitulés et les dates sont repérés automatiquement. Le site d'un ministère qui publie ses propres avis s'ajoute de la même façon.</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Site</th><th>Pays</th><th>Dernière lecture</th><th class="text-end">Avis ouverts</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
@foreach($sources as $s)
  <tr class="{{ $s->is_active ? '' : 'opacity-50' }}">
    <td style="min-width:240px"><strong>{{ $s->name }}</strong><div class="small text-muted">{{ \App\Models\TenderSource::TYPES[$s->type] ?? $s->type }} · {{ $s->kind === 'news' ? 'Actualités · ' : '' }}{{ $s->priority === 1 ? 'Stratégique · ' : '' }}<a href="{{ $s->site() }}" target="_blank" rel="noopener noreferrer">{{ parse_url($s->url, PHP_URL_HOST) }}</a></div></td>
    <td class="small">{{ $s->country ? \App\Support\Veille\Countries::name($s->country) : 'Plusieurs' }}</td>
    <td class="small">@if($s->type === 'manual')<span class="st st-draft">À la main</span><div class="text-muted">{{ $s->note }}</div>
      @elseif(!$s->last_run_at)<span class="st st-draft">Pas encore lue</span>
      @else<span class="st st-{{ $s->state()[1] }}">{{ $s->state()[0] }}</span> <span class="text-muted">{{ $s->last_run_at->diffForHumans() }}</span>@if($s->last_message)<div class="text-muted">{{ $s->last_message }}@if($s->fails >= 3) {{ $s->fails }} échecs de suite : nouvel essai une fois par {{ $s->fails >= 10 ? 'semaine' : 'jour' }}.@endif</div>@endif @if($s->checks->isNotEmpty())<details><summary>Dernières lectures</summary>@foreach($s->checks as $c)<div class="text-muted">{{ $c->created_at->format('d/m H:i') }} : {{ \App\Models\TenderSource::STATES[$c->status][0] ?? $c->status }}, {{ $c->found }} avis, {{ number_format($c->ms / 1000, 1, ',') }} s{{ $c->full ? '' : ' (lecture courte)' }}</div>@endforeach</details>@endif @if($s->found_url)<div class="text-muted">Page trouvée par le radar : <a href="{{ $s->found_url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($s->found_url, 60) }}</a></div>@endif @endif</td>
    <td class="text-end">{{ $s->type === 'manual' ? '—' : $s->last_count }}</td>
    <td class="text-end text-nowrap">
      <form method="post" action="{{ route('admin.veille.sources.toggle', $s) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="{{ $s->is_active ? 'Mettre en pause' : 'Reprendre' }}" aria-label="{{ $s->is_active ? 'Mettre en pause' : 'Reprendre' }} : {{ $s->name }}"><i class="bi bi-{{ $s->is_active ? 'pause' : 'play' }}"></i></button></form>
      <a href="{{ route('admin.veille.sources.edit', $s) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier : {{ $s->name }}"><i class="bi bi-pencil"></i></a>
      <x-admin.delete :action="route('admin.veille.sources.destroy', $s)" confirm="Supprimer cette source et ses {{ $s->tenders_count }} avis ?" /></td>
  </tr>
@endforeach
</tbody></table></div>
@endsection
