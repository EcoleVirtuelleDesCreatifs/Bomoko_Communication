@extends('admin.layout')
@section('title', "Radar BOMOKO : appels d'offres")
@section('actions')<a href="{{ route('admin.veille.export', request()->query()) }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Exporter (CSV)</a>
@if(auth()->user()->isAdmin())
@php $n = $kpis['fresh'] ?: $counts['pertinentes']; $to = implode(', ', \App\Support\Veille\Config::emails()); @endphp
<form method="post" action="{{ route('admin.veille.send') }}" class="d-inline" data-confirm="{{ $kpis['fresh'] ? "Envoyer {$n} nouvelle(s) offre(s) à {$to} ?" : "Ces offres ont déjà été envoyées. Renvoyer les {$n} offre(s) pertinente(s) à {$to} ?" }}">@csrf @if(!$kpis['fresh'])<input type="hidden" name="toutes" value="1">@endif
<button class="btn btn-sm btn-or" @disabled(!$n)><i class="bi bi-send me-1"></i>Envoyer les offres{{ $n ? " ({$n})" : '' }}</button></form>
<button type="button" class="btn btn-sm btn-brun" id="veilleRun" data-url="{{ route('admin.veille.step') }}"><i class="bi bi-arrow-repeat me-1"></i>Chercher maintenant</button>@endif
@endsection
@section('content')
@php use App\Support\Veille\{Config, Runner, Countries}; $isAdmin = auth()->user()->isAdmin(); @endphp
@include('admin.veille._tabs')
@php $blink = Config::get('blink') === '1' ? ' blink' : ''; $every = (int) Config::get('every'); @endphp
<div class="veille-live mb-3{{ $running ? ' busy' : '' }}{{ Config::enabled() ? '' : ' off' }}" id="veilleLive"@if($isAdmin && Config::enabled()) data-auto="{{ route('admin.veille.step') }}"@endif>
  <span class="dot{{ $blink }}" aria-hidden="true"></span>
  <span id="veilleState">{{ !Config::enabled() ? 'Radar en pause' : ($running ? 'Recherche en cours…' : 'Radar actif') }}</span>
  <span class="small text-muted" id="veilleLast">@if($last)Dernière recherche {{ $last->finished_at->locale('fr')->diffForHumans() }}@endif @if(Config::enabled()) · {{ mb_strtolower(Config::EVERY[$every] ?? Config::EVERY[24]) }}@endif</span>
  <a href="{{ route('admin.veille.index', ['tri' => 'recent']) }}" class="btn btn-sm btn-or ms-auto d-none{{ $blink }}" id="veilleNew"></a>
</div>
<div class="card-a mb-3 d-none" id="veilleProgress" role="status">
  <div class="d-flex justify-content-between small mb-2"><span id="veilleText">Préparation…</span><span id="veilleCount"></span></div>
  <div class="veille-bar"><span id="veilleFill"></span></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $counts['pertinentes'] }}</div><div class="l">offre(s) pertinente(s) ouvertes</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $kpis['week'] }}</div><div class="l">trouvée(s) ces 7 derniers jours</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $kpis['soon'] }}</div><div class="l">à rendre d'ici 7 jours</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n" style="font-size:1.1rem;line-height:1.6">{{ Config::enabled() ? Runner::next()->locale('fr')->isoFormat('ddd D MMM, H [h]') : 'En pause' }}</div><div class="l">prochain envoi par e-mail @if($isAdmin) · <a href="{{ route('admin.veille.settings') }}">régler</a>@endif</div></div></div>
</div>
@if($isAdmin)
<div class="card-a mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
  <span><strong>{{ $kpis['fresh'] ? $kpis['fresh'] . ' offre(s) pas encore envoyée(s)' : ($counts['pertinentes'] ? 'Toutes les offres ont été envoyées' : 'Aucune offre à envoyer') }}</strong>. Destinataires : {{ implode(', ', Config::emails()) }}. <a href="{{ route('admin.veille.settings') }}#f-emails" class="small">Modifier les adresses</a></span>
  @if($kpis['fresh'] && $counts['pertinentes'] > $kpis['fresh'])<form method="post" action="{{ route('admin.veille.send') }}" data-confirm="Envoyer les {{ $counts['pertinentes'] }} offres pertinentes, déjà envoyées comprises, à {{ implode(', ', Config::emails()) }} ?">@csrf<input type="hidden" name="toutes" value="1"><button class="btn btn-sm btn-light"><i class="bi bi-send me-1"></i>Tout renvoyer ({{ $counts['pertinentes'] }})</button></form>@endif
</div>
@endif
<div class="d-flex flex-wrap gap-2 mb-3">
  @foreach(\App\Http\Controllers\Admin\TenderController::VIEWS as $k => $l)<a href="{{ route('admin.veille.index', ['vue' => $k]) }}" class="btn btn-sm {{ $view === $k ? 'btn-brun' : 'btn-light' }}"@if($view === $k) aria-current="true"@endif>{{ $l }} <span class="opacity-75">{{ $counts[$k] }}</span></a>@endforeach
</div>
<form class="row g-2 mb-3"><input type="hidden" name="vue" value="{{ $view }}">
  <div class="col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Rechercher un mot, un acheteur…" aria-label="Rechercher"></div>
  <div class="col-6 col-md-2"><select name="pays" class="form-select" aria-label="Pays"><option value="">Tous les pays</option>@foreach($countries as $c => $n)<option value="{{ $c }}" @selected(request('pays') === $c)>{{ $n }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><select name="source" class="form-select" aria-label="Source"><option value="">Toutes les sources</option>@foreach($sources as $s)<option value="{{ $s->id }}" @selected(request('source') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><select name="tri" class="form-select" aria-label="Trier"><option value="">Par pertinence</option><option value="limite" @selected(request('tri') === 'limite')>Par date limite</option><option value="recent" @selected(request('tri') === 'recent')>Dernières trouvées</option><option value="publication" @selected(request('tri') === 'publication')>Par publication</option></select></div>
  <div class="col-6 col-md-2"><button class="btn btn-light w-100"><i class="bi bi-funnel me-1"></i>Filtrer</button></div>
</form>
@forelse($tenders as $t)
@php $d = $t->daysLeft(); $isNew = $t->status === 'new' && $t->created_at->gt($since); @endphp
<article class="card-a tender mb-2" id="offre-{{ $t->id }}">
  <span class="score score-{{ $t->score >= Config::HIGH ? 'success' : ($t->score >= Config::minScore() ? 'warning' : 'none') }}" title="Note de pertinence sur 100">{{ $t->score }}</span>
  <div class="tender-main">
    <div class="small text-muted">@if($isNew)<span class="new-tag{{ $blink }}">Nouveau</span> @endif<strong class="tender-country">{{ $t->countryName() }}</strong>@if($t->buyer) · {{ $t->buyer }}@endif</div>
    <h2><a href="{{ $t->url }}" target="_blank" rel="noopener noreferrer">{{ $t->title }}</a></h2>
    <div class="small text-muted">{{ $t->source->name }}@if($t->category) · {{ $t->category }}@endif @if($t->reference) · réf. {{ $t->reference }}@endif</div>
    <div class="tender-pub{{ $t->published_at ? '' : ' unknown' }}"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $t->publishedLabel() }}</div>
    @if($t->matched)<details class="small mt-1"><summary>Pourquoi cette note ?</summary><div class="text-muted">{{ implode(', ', $t->matched) }}</div></details>@endif
  </div>
  <div class="tender-side">
    <div class="deadline{{ $d !== null && $d <= 7 ? ' near' : '' }}">@if($t->deadline_at)<span>Date limite</span><strong>{{ $t->deadline_at->format('d/m/Y') }}</strong>@endif<span>{{ $t->deadlineLabel() }}</span></div>
    <form method="post" action="{{ route('admin.veille.update', $t) }}" data-tender="{{ $view }}">@csrf @method('PUT')
      @if($t->status !== 'kept')<button name="status" value="kept" class="btn btn-sm btn-light" aria-label="Retenir : {{ \Illuminate\Support\Str::limit($t->title, 60) }}"><i class="bi bi-star me-1"></i>Retenir</button>@else<button name="status" value="new" class="btn btn-sm btn-or"><i class="bi bi-star-fill me-1"></i>Retenue</button>@endif
      @if($t->status !== 'dismissed')<button name="status" value="dismissed" class="btn btn-sm btn-light" aria-label="Écarter : {{ \Illuminate\Support\Str::limit($t->title, 60) }}"><i class="bi bi-x-lg me-1"></i>Écarter</button>@else<button name="status" value="new" class="btn btn-sm btn-light">Remettre</button>@endif
    </form>
  </div>
</article>
@empty
<div class="card-a empty"><i class="bi bi-binoculars"></i>@if(!$last)La veille n'a pas encore été lancée.@if($isAdmin) La première recherche démarre toute seule : comptez quelques minutes.@endif @else Aucune offre ici avec ces filtres.@endif</div>
@endforelse
<div class="mt-3">{{ $tenders->links() }}</div>
@if($manual->isNotEmpty())
<div class="card-a mt-4"><h2><i class="bi bi-hand-index"></i>À consulter vous-même</h2>
  <p class="small text-muted">Ces sites officiels bloquent les programmes, demandent un compte ou ne répondaient pas : la veille ne les lit pas.</p>
  <ul class="small mb-0">@foreach($manual as $s)<li class="mb-1"><a href="{{ $s->url }}" target="_blank" rel="noopener noreferrer">{{ $s->name }}</a>@if($s->note) : {{ $s->note }}@endif</li>@endforeach</ul></div>
@endif
@if($runs->isNotEmpty())
<details class="card-a mt-3"><summary class="fw-semibold">Derniers passages</summary>
  <div class="table-responsive mt-3"><table class="table table-sm small mb-0"><thead><tr><th>Date</th><th>Départ</th><th class="text-end">Avis lus</th><th class="text-end">Nouveaux</th><th class="text-end">Erreurs</th><th>E-mail</th></tr></thead><tbody>
  @foreach($runs as $r)<tr><td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td><td>{{ ['auto' => 'Envoi hebdomadaire', 'search' => 'Automatique'][$r->trigger] ?? 'À la main' }}</td><td class="text-end">{{ $r->found }}</td><td class="text-end">{{ $r->created }}</td><td class="text-end">{{ $r->failed }}</td><td>{{ $r->message ?? '—' }}</td></tr>@endforeach
  </tbody></table></div></details>
@endif
@endsection
