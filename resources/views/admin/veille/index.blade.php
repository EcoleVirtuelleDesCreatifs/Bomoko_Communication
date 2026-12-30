@extends('admin.layout')
@section('title', 'Radar BOMOKO')
@section('actions')<a href="{{ route('admin.veille.export', request()->query()) }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Exporter (CSV)</a>
@can('radar.sort')<a href="{{ route('admin.veille.create') }}" class="btn btn-sm btn-light"><i class="bi bi-plus-lg me-1"></i>Ajouter un marché</a>@endcan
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
  <span class="small text-muted" id="veilleLast">@if($last)Dernière recherche {{ $last->finished_at->locale('fr')->diffForHumans() }}@endif @if(Config::enabled()) · {{ mb_strtolower(Config::EVERY[$every] ?? Config::EVERY[1]) }}@endif</span>
  <a href="{{ route('admin.veille.index', ['tri' => 'recent']) }}" class="btn btn-sm btn-or ms-auto d-none{{ $blink }}" id="veilleNew"></a>
</div>
<div class="card-a mb-3 d-none" id="veilleProgress" role="status">
  <div class="d-flex justify-content-between small mb-2"><span id="veilleText">Préparation…</span><span id="veilleCount"></span></div>
  <div class="veille-bar"><span id="veilleFill"></span></div>
</div>
@include('admin.veille._ready')
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $counts['pertinentes'] }}</div><div class="l">offre(s) pour BOMOKO, sur {{ $counts['toutes'] }} marchés ouverts</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $kpis['week'] }}</div><div class="l">trouvée(s) ces 7 derniers jours</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n">{{ $kpis['soon'] }}</div><div class="l">à rendre d'ici 7 jours</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi"><div class="n" style="font-size:1.1rem;line-height:1.6">{{ Config::enabled() ? Runner::next()->locale('fr')->isoFormat('ddd D MMM, H [h]') : 'En pause' }}</div><div class="l">récapitulatif par e-mail @if($isAdmin) · <a href="{{ route('admin.veille.settings') }}">régler</a>@endif</div></div></div>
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
@if(is_string(request('acheteur')))<p class="mb-3">Émetteur : <strong>{{ request('acheteur') }}</strong>. <a href="{{ route('admin.veille.index', ['vue' => $view]) }}">Voir tous les marchés</a></p>@endif
@if($views)<div class="d-flex flex-wrap align-items-center gap-2 mb-3 small"><span class="text-muted">Vos vues :</span>@foreach($views as $i => $v)<span class="btn-group btn-group-sm"><a class="btn btn-light" href="{{ route('admin.veille.index', $v['query']) }}">{{ $v['name'] }}</a><button class="btn btn-light" form="vue-{{ $i }}" aria-label="Supprimer la vue {{ $v['name'] }}"><i class="bi bi-x"></i></button></span>@endforeach</div>
@foreach($views as $i => $v)<form method="post" action="{{ route('admin.veille.views.delete', $i) }}" id="vue-{{ $i }}">@csrf @method('DELETE')</form>@endforeach @endif
<form class="row g-2 mb-3"><input type="hidden" name="vue" value="{{ $view }}">
  <div class="col-md-6 col-xl-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Rechercher un mot, un acheteur…" aria-label="Rechercher"></div>
  <div class="col-6 col-md-3 col-xl-2"><select name="pays" class="form-select" aria-label="Pays"><option value="">Tous les pays</option>@foreach($countries as $c => $n)<option value="{{ $c }}" @selected(request('pays') === $c)>{{ $n }}</option>@endforeach</select></div>
  <div class="col-6 col-md-3 col-xl-2"><select name="emetteur" class="form-select" aria-label="Émetteur"><option value="">Tous les émetteurs</option>@foreach(\App\Http\Controllers\Admin\TenderController::ISSUERS as $k => $l)<option value="{{ $k }}" @selected(request('emetteur') === $k)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-6 col-md-4 col-xl-2"><select name="source" class="form-select" aria-label="Source"><option value="">Toutes les sources</option>@foreach($sources as $s)<option value="{{ $s->id }}" @selected(request('source') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-6 col-md-4 col-xl-2"><select name="tri" class="form-select" aria-label="Trier">@foreach(\App\Http\Controllers\Admin\TenderController::SORTS as $k => $l)<option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-12 col-md-4 col-xl-1"><button class="btn btn-light w-100 px-1 text-nowrap"><i class="bi bi-funnel me-1 d-xl-none"></i>Filtrer</button></div>
  @php $more = array_filter(request()->only(['type', 'classe', 'eligibilite', 'prestation', 'note', 'jours', 'budget'])); @endphp
  <div class="col-12"><details{{ $more ? ' open' : '' }}><summary class="small fw-semibold">Plus de filtres{{ $more ? ' (' . count($more) . ')' : '' }}</summary><div class="row g-2 mt-1">
    <div class="col-md-4"><select name="prestation" class="form-select" aria-label="Prestation"><option value="">Toutes les prestations</option>@foreach($families as $f => $list)<optgroup label="{{ $f }}">@foreach($list as $s)<option value="{{ $s->id }}" @selected(request('prestation') == $s->id)>{{ $s->name }}</option>@endforeach</optgroup>@endforeach</select></div>
    <div class="col-6 col-md-4"><select name="type" class="form-select" aria-label="Type d'avis"><option value="">Tous les types</option>@foreach(\App\Support\Veille\Notice::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-4"><select name="classe" class="form-select" aria-label="Classement"><option value="">Tous les classements</option>@foreach(\App\Support\Veille\Scorer::CLASSES as $k => $l)<option value="{{ $k }}" @selected(request('classe') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><select name="eligibilite" class="form-select" aria-label="Éligibilité"><option value="">Toute éligibilité</option>@foreach(\App\Models\Tender::ELIGIBILITY as $k => $l)<option value="{{ $k }}" @selected(request('eligibilite') === $k)>{{ $l[0] }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><select name="note" class="form-select" aria-label="Pertinence minimale"><option value="">Toute pertinence</option>@foreach([40, 60, 70, 85] as $n)<option value="{{ $n }}" @selected(request('note') == $n)>{{ $n }} et plus</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><select name="jours" class="form-select" aria-label="Échéance"><option value="">Toute échéance</option>@foreach([7, 15, 30] as $n)<option value="{{ $n }}" @selected(request('jours') == $n)>D'ici {{ $n }} jours</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><select name="budget" class="form-select" aria-label="Budget"><option value="">Budget publié ou non</option><option value="1" @selected(request('budget'))>Budget publié</option></select></div>
  </div></details></div>
</form>
@if($more || request('q') || request('pays') || request('source') || request('emetteur'))<form method="post" action="{{ route('admin.veille.views.save') }}" class="d-flex gap-2 mb-3" style="max-width:420px">@csrf<input type="hidden" name="query" value="{{ http_build_query(request()->query()) }}"><input class="form-control form-control-sm" name="name" required maxlength="40" placeholder="Nom de cette vue" aria-label="Nom de cette vue"><button class="btn btn-sm btn-light text-nowrap">Enregistrer la vue</button></form>@endif
@if($view === 'verifier')<p class="small text-muted">Avis ambigus, trop peu décrits, ou liés à une prestation que BOMOKO n'a pas encore validée. Ils ne déclenchent aucune alerte.</p>@endif
@if($view === 'futures')<p class="small text-muted">Plans de passation et avis généraux des six derniers mois. Rien n'est encore ouvert : ces informations restent indicatives.</p>@endif
@if($view === 'toutes')<p class="small text-muted">Tous les marchés lus, y compris « hors cible » avec la raison. Ils disparaissent deux mois après leur clôture.</p>@endif
@if($view === 'actualites')<p class="small text-muted">Articles des 30 derniers jours qui parlent de marchés publics, et bulletins des régulateurs. Presse : <a href="https://www.gdeltproject.org/" target="_blank" rel="noopener noreferrer">GDELT Project</a>.</p>@endif
@forelse($tenders as $t)
@php $d = $t->daysLeft(); $isNew = $t->status === 'new' && $t->created_at->gt($since); @endphp
<article class="card-a tender mb-2" id="offre-{{ $t->id }}">
  @if($t->kind === 'news')<span class="score score-none" title="Actualité"><i class="bi bi-newspaper" aria-hidden="true"></i></span>@else<span class="score score-{{ $t->score >= Config::HIGH ? 'success' : ($t->score >= Config::minScore() ? 'warning' : 'none') }}" title="Note de pertinence sur 100">{{ $t->score }}</span>@endif
  <div class="tender-main">
    <div class="small text-muted">@if($isNew)<span class="new-tag{{ $blink }}">Nouveau</span> @endif<strong class="tender-country">{{ $t->countryName() }}</strong>@if($t->buyer) · {{ $t->buyer }}@endif</div>
    <h2><a href="{{ route('admin.veille.show', $t) }}">{{ $t->title }}</a></h2>
    @if($t->kind !== 'news')<div class="d-flex flex-wrap gap-1 mb-1">@include('admin.veille._tags')</div>@endif
    <div class="small text-muted">{{ $t->source->name }}@if($t->category) · {{ $t->category }}@endif @if($t->reference) · réf. {{ $t->reference }}@endif · <a href="{{ $t->url }}" target="_blank" rel="noopener noreferrer">Avis officiel</a></div>
    <div class="tender-pub{{ $t->published_at ? '' : ' unknown' }}"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $t->publishedLabel() }}</div>
    @if($t->matched)<details class="small mt-1"><summary>Pourquoi ce classement ?</summary><div class="text-muted">@if($t->evidence)« {{ $t->evidence }} »<br>@endif{{ implode(', ', $t->matched) }}</div></details>@endif
  </div>
  <div class="tender-side">
    @if($t->kind !== 'news')<div class="deadline{{ $d !== null && $d <= 7 ? ' near' : '' }}">@if($t->deadline_at)<span>Date limite</span><strong>{{ $t->deadline_at->format('d/m/Y') }}</strong>@endif<span>{{ $t->deadlineLabel() }}</span></div>@endif
    @can('radar.sort')<form method="post" action="{{ route('admin.veille.update', $t) }}" data-tender="{{ $view }}">@csrf @method('PUT')
      @if($t->status !== 'kept')<button name="status" value="kept" class="btn btn-sm btn-light" aria-label="Retenir : {{ \Illuminate\Support\Str::limit($t->title, 60) }}"><i class="bi bi-star me-1"></i>Retenir</button>@else<button name="status" value="new" class="btn btn-sm btn-or"><i class="bi bi-star-fill me-1"></i>Retenue</button>@endif
      @if($t->status !== 'dismissed')<button name="status" value="dismissed" class="btn btn-sm btn-light" aria-label="Écarter : {{ \Illuminate\Support\Str::limit($t->title, 60) }}"><i class="bi bi-x-lg me-1"></i>Écarter</button>@else<button name="status" value="new" class="btn btn-sm btn-light">Remettre</button>@endif
    </form>@endcan
  </div>
</article>
@empty
<div class="card-a empty"><i class="bi bi-binoculars"></i>@if(!$last)La veille n'a pas encore été lancée.@if($isAdmin) La première recherche démarre toute seule : comptez quelques minutes.@endif @else Rien ici avec ces filtres.@endif</div>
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
