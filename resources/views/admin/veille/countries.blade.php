@extends('admin.layout')
@section('title', 'Radar BOMOKO : pays')
@section('actions')<a href="{{ route('admin.veille.directory') }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Annuaire (CSV)</a>@endsection
@section('content')
@php $read = $countries->filter(fn ($n, $c) => ($byCountry[$c] ?? collect())->contains(fn ($s) => $s->kind === 'notice' && in_array($s->last_status, ['ok', 'partial', 'odd'], true)))->count(); @endphp
@include('admin.veille._tabs')
<p class="text-muted">{{ $countries->count() }} pays d'Afrique subsaharienne. Un portail national est lu automatiquement dans <strong>{{ $read }}</strong> d'entre eux ; tous sont aussi suivis par les organisations en bas de page.</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Pays</th><th>Portails publics</th><th class="text-end">Marchés ouverts</th><th class="text-end">Actualités</th></tr></thead><tbody>
@foreach($countries as $code => $name)
  <tr class="{{ in_array($code, $followed) ? '' : 'opacity-50' }}" id="pays-{{ $code }}">
    <td><strong>{{ $name }}</strong>@if(!in_array($code, $followed))<div class="small text-muted">Non suivi dans les réglages</div>@endif</td>
    <td class="small" style="min-width:260px">@forelse($byCountry[$code] ?? [] as $s)
      <div class="mb-1"><span class="st st-{{ $s->state()[1] }}">{{ $s->state()[0] }}</span> <a href="{{ $s->site() }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::contains($s->name, ' : ') ? preg_replace_callback('/^\p{Ll}(?=\p{Ll}|\W)/u', fn ($m) => mb_strtoupper($m[0]), \Illuminate\Support\Str::after($s->name, ' : ')) : $s->name }}</a>@if($s->type === 'manual' || in_array($s->last_status, ['error', 'blind', 'restricted', 'odd']))<div class="text-muted">{{ $s->last_message ?: $s->note }}</div>@endif</div>
      @empty<span class="st st-draft">Sans portail</span> <span class="text-muted">{{ $gaps[$code] ?? 'Aucun portail suivi.' }}</span>@endforelse</td>
    <td class="text-end">@if($n = $open[$code] ?? 0)<a href="{{ route('admin.veille.index', ['vue' => 'toutes', 'pays' => $code]) }}" aria-label="{{ $n }} marchés ouverts : {{ $name }}">{{ $n }}</a>@else 0 @endif</td>
    <td class="text-end">@if($n = $news[$code] ?? 0)<a href="{{ route('admin.veille.index', ['vue' => 'actualites', 'pays' => $code]) }}" aria-label="{{ $n }} actualités : {{ $name }}">{{ $n }}</a>@else 0 @endif</td>
  </tr>
@endforeach
</tbody></table></div>
<div class="card-a mt-4"><h2><i class="bi bi-globe2"></i>Organisations et sources communes</h2>
  <ul class="small mb-0">@foreach($shared as $s)<li class="mb-1"><span class="st st-{{ $s->state()[1] }}">{{ $s->state()[0] }}</span> <a href="{{ $s->site() }}" target="_blank" rel="noopener noreferrer">{{ $s->name }}</a>@if($s->type !== 'manual') · {{ $s->last_count }} {{ $s->kind === 'news' ? 'actualité(s)' : 'avis' }}@elseif($s->note) : {{ $s->note }}@endif</li>@endforeach</ul></div>
@endsection
