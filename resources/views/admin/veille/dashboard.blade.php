@extends('admin.layout')
@section('title', 'Radar BOMOKO : synthèse')
@section('actions')@can('radar.sort')<a href="{{ route('admin.veille.create') }}" class="btn btn-sm btn-light"><i class="bi bi-plus-lg me-1"></i>Ajouter un marché</a>@endcan @endsection
@section('content')
@php $go = fn ($t) => route('admin.veille.show', $t); $cut = fn ($s, $n = 110) => \Illuminate\Support\Str::limit($s, $n); @endphp
@include('admin.veille._tabs')
@if($stalled)<div class="card-a radar-warn mb-3" role="alert"><strong>Le radar ne tourne plus depuis le {{ $last->finished_at->format('d/m/Y à H:i') }}.</strong><p class="mb-0">La tâche planifiée est sans doute arrêtée. Vérifiez-la dans le Manager Infomaniak : Outils avancés, Planificateur de tâches.</p></div>@endif
@include('admin.veille._ready')
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.veille.index') }}"><div class="n">{{ $new }}</div><div class="l">marchés pour BOMOKO trouvés en 7 jours</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.veille.index', ['vue' => 'verifier']) }}"><div class="n">{{ $verify }}</div><div class="l">avis à vérifier</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.veille.bids') }}"><div class="n">{{ $decisions->count() }}</div><div class="l">décisions GO / NO GO en attente</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.veille.index', ['vue' => 'futures']) }}"><div class="n">{{ $future }}</div><div class="l">futures opportunités possibles</div></a></div>
</div>
<div class="row g-3">
  <div class="col-lg-7"><section class="card-a h-100"><h2><i class="bi bi-lightning"></i>À regarder en premier</h2>
    @forelse($priority as $t)<div class="radar-row"><span class="score score-success">{{ $t->score }}</span><div><a href="{{ $go($t) }}">{{ $cut($t->title) }}</a><div class="small text-muted">{{ $t->countryName() }} · {{ $t->source->name }}</div></div><span class="small text-nowrap">{{ $t->deadline_at?->format('d/m/Y') ?? 'Date à vérifier' }}</span></div>@empty<p class="small text-muted mb-0">Aucune nouvelle offre prioritaire à examiner.</p>@endforelse</section></div>
  <div class="col-lg-5"><section class="card-a h-100"><h2><i class="bi bi-hourglass-split"></i>Prochaines échéances</h2>
    @forelse($deadlines as $t)<div class="radar-row two"><div><a href="{{ $go($t) }}">{{ $cut($t->title, 80) }}</a><div class="small text-muted">{{ \App\Models\TenderBid::STAGES[$t->bid->stage ?? 'analyse'] }}</div></div><span class="small text-nowrap {{ $t->daysLeft() <= 7 ? 'text-danger fw-semibold' : '' }}">{{ $t->deadlineLabel() }}</span></div>@empty<p class="small text-muted mb-0">Aucune offre retenue avec une date limite.</p>@endforelse</section></div>
  <div class="col-lg-5"><section class="card-a h-100"><h2><i class="bi bi-check2-square"></i>Mes tâches</h2>
    @forelse($tasks as $k)<div class="radar-row two"><div><a href="{{ $go($k->tender) }}#taches">{{ $k->title }}</a><div class="small text-muted">{{ $cut($k->tender->title, 80) }}</div></div><span class="small text-nowrap {{ $k->due_at?->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $k->due_at?->format('d/m/Y') }}</span></div>@empty<p class="small text-muted mb-0">Aucune tâche à votre nom.</p>@endforelse
    @if($assets->isNotEmpty())<h3 class="h6 mt-3">Pièces qui expirent</h3>@foreach($assets as $a)<div class="radar-row two"><span>{{ $a->title }}</span><span class="small text-danger text-nowrap">{{ $a->expires_at->format('d/m/Y') }}</span></div>@endforeach @endif</section></div>
  <div class="col-lg-7"><section class="card-a h-100"><h2><i class="bi bi-broadcast-pin"></i>État de l'écoute</h2>
    <p class="mb-2"><strong>{{ $sources['ok'] }}</strong> sources lues correctement sur {{ $sources['auto'] }} automatiques. {{ $sources['manual'] }} autres se consultent à la main.</p>
    <p class="small text-muted">@if($last)Dernière recherche terminée {{ $last->finished_at->diffForHumans() }}.@else Aucune recherche terminée pour l'instant.@endif Le radar ne garantit pas l'exhaustivité : certains avis ne paraissent que sur papier ou derrière un compte.</p>
    @foreach($sources['bad'] as $s)<div class="radar-row two"><div>{{ $s->name }}<div class="small text-muted">{{ $s->last_message }}</div></div><span class="st st-{{ $s->state()[1] }}">{{ $s->state()[0] }}</span></div>@endforeach</section></div>
  <div class="col-12"><section class="card-a"><h2><i class="bi bi-trophy"></i>Résultats commerciaux</h2>
    <dl class="radar-facts mb-0"><div><dt>Retenues en 30 jours</dt><dd>{{ $results['kept'] }}</dd></div><div><dt>Taux de GO</dt><dd>{{ $results['decided'] ? round($results['go'] / $results['decided'] * 100) . ' %' : 'Pas de décision' }}<div class="small text-muted">{{ $results['go'] }} sur {{ $results['decided'] }} décisions</div></dd></div><div><dt>Dossiers soumis</dt><dd>{{ $results['sent'] }}</dd></div>
      <div><dt>Taux de réussite</dt><dd>{{ $results['known'] ? round($results['won'] / $results['known'] * 100) . ' %' : 'Aucun résultat connu' }}<div class="small text-muted">{{ $results['won'] }} sur {{ $results['known'] }} résultats connus</div></dd></div>
      @can('radar.money')<div><dt>Contrats obtenus</dt><dd>{{ number_format($results['value'], 0, ',', ' ') }} FCFA</dd></div><div><dt>Coût des candidatures</dt><dd>{{ number_format($results['cost'], 0, ',', ' ') }} FCFA<div class="small text-muted">Estimations internes</div></dd></div>@endcan</dl></section></div>
</div>
@endsection
