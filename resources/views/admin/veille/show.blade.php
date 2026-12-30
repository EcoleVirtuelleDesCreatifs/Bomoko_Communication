@extends('admin.layout')
@section('title', 'Radar BOMOKO : fiche du marché')
@section('actions')<a href="{{ $t->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-brun"><i class="bi bi-box-arrow-up-right me-1"></i>Avis officiel</a>@endsection
@section('content')
@php
  use App\Models\{Tender, TenderBid, TenderCheck, TenderEvent, RadarAsset};
  use App\Support\Veille\{Notice, Scorer};
  $me = auth()->user(); $sort = $me->radar('sort'); $money = $me->radar('money'); $d = $t->daysLeft(); $o = Notice::OFFICIAL[$t->officialStatus()];
  $fmt = fn ($n, $c = null) => $n === null ? 'Non connu' : number_format($n, 0, ',', ' ') . ($c ? ' ' . $c : '');
@endphp
@include('admin.veille._tabs')
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<header class="mb-3">
  <div class="small text-muted mb-1"><strong class="tender-country">{{ $t->countryName() }}</strong>@if($t->buyer) · {{ $t->buyer }}@endif</div>
  <h2 class="radar-title">{{ $t->title }}</h2>
  <div class="d-flex flex-wrap gap-1 mt-2">@include('admin.veille._tags')@if(in_array($t->officialStatus(), ['open', 'unknown']))<span class="st st-{{ $o[1] }}">{{ $o[0] }}</span>@endif</div>
</header>
<div class="row g-3">
<div class="col-xl-8">
  <section class="card-a mb-3"><h2><i class="bi bi-file-text"></i>L'avis</h2>
    <dl class="radar-facts">
      <div><dt>Date limite</dt><dd class="{{ $d !== null && $d >= 0 && $d <= 7 ? 'text-danger fw-semibold' : '' }}">@if($t->deadline_at){{ $t->deadline_at->format('d/m/Y') }}{{ $t->deadline_time ? ' à ' . $t->deadline_time : '' }} ({{ mb_strtolower($t->deadlineLabel()) }})@if(!$t->deadline_time)<div class="small text-muted fw-normal">Heure à vérifier dans l'avis</div>@else<div class="small text-muted fw-normal">Heure donnée par le site : fuseau à vérifier</div>@endif @else À vérifier sur le site @endif</dd></div>
      <div><dt>Publication</dt><dd>{{ $t->published_at?->format('d/m/Y') ?? 'Non indiquée' }}<div class="small text-muted">Repérée le {{ $t->created_at->format('d/m/Y à H:i') }}, revue le {{ $t->last_seen_at?->format('d/m/Y à H:i') ?? '—' }}</div></dd></div>
      <div><dt>Référence</dt><dd>{{ $t->reference ?? 'Non indiquée' }}</dd></div>
      <div><dt>Budget publié</dt><dd>{{ $t->budget ? $fmt($t->budget, $t->currency) : 'Non publié' }}</dd></div>
    </dl>
    @if($t->summary)<p class="mb-3 radar-text">{{ $t->summary }}</p>@endif
    @if($t->lots)<h3 class="h6">Lots</h3><ul class="small">@foreach($t->lots as $l)<li>{{ $l['title'] ?? 'Lot sans intitulé' }}@if($l['amount'] ?? null) ({{ $fmt($l['amount'], $l['currency'] ?? null) }})@endif</li>@endforeach</ul>@endif
    <h3 class="h6">Où il est publié</h3>
    <ul class="small mb-0">@foreach($t->publications as $p)<li><a href="{{ $p->url }}" target="_blank" rel="noopener noreferrer">{{ $p->source->name }}</a>@if($p->reference), réf. {{ $p->reference }}@endif @if($p->deadline_at && $t->deadline_at && !$p->deadline_at->isSameDay($t->deadline_at)) <strong class="text-danger">date limite affichée : {{ $p->deadline_at->format('d/m/Y') }}</strong>@endif</li>@endforeach
      @foreach($merged as $m)<li>Fiche réunie : {{ \Illuminate\Support\Str::limit($m->title, 100) }}@if($sort) <form method="post" action="{{ route('admin.veille.split', $m) }}" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 align-baseline">Séparer</button></form>@endif</li>@endforeach</ul>
    @if($sort && $similar->isNotEmpty())
    <div class="radar-sub"><h3 class="h6">Peut-être le même marché</h3>
      @foreach($similar as $s)<div class="d-flex justify-content-between gap-2 small py-1"><a href="{{ route('admin.veille.show', $s->id) }}">{{ \Illuminate\Support\Str::limit($s->title, 110) }}</a>
        <form method="post" action="{{ route('admin.veille.merge', $t) }}" data-confirm="Réunir ces deux fiches ? Vous pourrez les séparer ensuite.">@csrf<input type="hidden" name="other" value="{{ $s->id }}"><button class="btn btn-sm btn-light text-nowrap">Réunir</button></form></div>@endforeach</div>
    @endif
    @if($sort)
    <details class="radar-sub"><summary class="small fw-semibold">Corriger la date ou le statut officiel</summary>
      <form method="post" action="{{ route('admin.veille.official', $t) }}" class="row g-2 mt-1">@csrf @method('PUT')
        <div class="col-sm-4"><label class="form-label small" for="o-s">Statut</label><select class="form-select" id="o-s" name="official"><option value="auto">Déduit des dates</option>@foreach(['suspended', 'cancelled', 'awarded', 'relaunched'] as $k)<option value="{{ $k }}" @selected($t->official === $k)>{{ Notice::OFFICIAL[$k][0] }}</option>@endforeach</select></div>
        <div class="col-7 col-sm-4"><label class="form-label small" for="o-d">Date limite</label><input class="form-control" id="o-d" type="date" name="deadline_at" value="{{ $t->deadline_at?->toDateString() }}"></div>
        <div class="col-5 col-sm-4"><label class="form-label small" for="o-h">Heure</label><input class="form-control" id="o-h" type="time" name="deadline_time" value="{{ $t->deadline_time }}"></div>
        <div class="col-sm-9"><label class="form-label small" for="o-b">Preuve ou source</label><input class="form-control" id="o-b" name="body" required maxlength="500" placeholder="Rectificatif du 28 décembre, page 2"></div>
        <div class="col-sm-3 d-flex align-items-end"><button class="btn btn-light w-100">Enregistrer</button></div>
      </form></details>
    @endif
  </section>

  @if($t->kind !== 'news')
  <section class="card-a mb-3" id="eligibilite"><h2><i class="bi bi-clipboard-check"></i>Éligibilité <span class="st st-{{ Tender::ELIGIBILITY[$t->eligibility][1] }}">{{ Tender::ELIGIBILITY[$t->eligibility][0] }}</span></h2>
    @if($t->checks->isEmpty())
      <p class="small text-muted">Aucune condition contrôlée. Une condition inconnue reste « à confirmer » : le radar ne suppose rien.</p>
      @if($sort)<form method="post" action="{{ route('admin.veille.checks', $t) }}">@csrf @method('PUT')<input type="hidden" name="prepare" value="1"><button class="btn btn-sm btn-brun">Préparer la liste de contrôle</button></form>@endif
    @elseif($sort)
      <form method="post" action="{{ route('admin.veille.checks', $t) }}" data-guard>@csrf @method('PUT')
        @foreach($t->checks as $c)
        <fieldset class="radar-check"><legend>{{ $c->label }}</legend>
          <select name="checks[{{ $c->id }}][state]" class="form-select form-select-sm" aria-label="État : {{ $c->label }}">@foreach(TenderCheck::STATES as $k => $l)<option value="{{ $k }}" @selected($c->state === $k)>{{ $l }}</option>@endforeach</select>
          <input name="checks[{{ $c->id }}][evidence]" value="{{ $c->evidence }}" class="form-control form-control-sm" placeholder="Preuve : dossier, page, passage" aria-label="Preuve : {{ $c->label }}">
          <label class="form-check small mb-0"><input type="checkbox" class="form-check-input" name="checks[{{ $c->id }}][partner_ok]" value="1" @checked($c->partner_ok)> Un partenaire peut la remplir</label>
        </fieldset>
        @endforeach
        <div class="row g-2 mt-2"><div class="col-sm-8"><input class="form-control form-control-sm" name="new" maxlength="190" placeholder="Ajouter une condition du dossier" aria-label="Ajouter une condition"></div><div class="col-sm-4"><button class="btn btn-sm btn-brun w-100">Enregistrer les contrôles</button></div></div>
      </form>
    @else
      <ul class="small mb-0">@foreach($t->checks as $c)<li><strong>{{ TenderCheck::STATES[$c->state] }}</strong> : {{ $c->label }}@if($c->evidence) ({{ $c->evidence }})@endif</li>@endforeach</ul>
    @endif
  </section>

  <section class="card-a mb-3" id="taches"><h2><i class="bi bi-check2-square"></i>Tâches</h2>
    @forelse($t->tasks as $task)
    <div class="radar-task{{ $task->done_at ? ' done' : '' }}">
      <form method="post" action="{{ route('admin.veille.tasks.toggle', $task) }}">@csrf<button class="btn btn-sm btn-light" aria-label="{{ $task->done_at ? 'Rouvrir' : 'Terminer' }} : {{ $task->title }}"><i class="bi bi-{{ $task->done_at ? 'check-square-fill' : 'square' }}"></i></button></form>
      <div><span>{{ $task->title }}</span><div class="small text-muted">{{ $task->owner->name ?? 'Sans responsable' }}@if($task->due_at) · pour le {{ $task->due_at->format('d/m/Y') }}@endif</div></div>
      @if($sort)<x-admin.delete :action="route('admin.veille.tasks.destroy', $task)" confirm="Supprimer cette tâche ?" />@endif
    </div>
    @empty<p class="small text-muted">Aucune tâche.</p>@endforelse
    @if($sort)<form method="post" action="{{ route('admin.veille.tasks.store', $t) }}" class="row g-2 mt-1">@csrf
      <div class="col-sm-5"><input class="form-control form-control-sm" name="title" required maxlength="190" placeholder="Nouvelle tâche" aria-label="Nouvelle tâche"></div>
      <div class="col-6 col-sm-3"><select class="form-select form-select-sm" name="owner_id" aria-label="Responsable de la tâche"><option value="">Responsable</option>@foreach($users as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
      <div class="col-6 col-sm-2"><input class="form-control form-control-sm" type="date" name="due_at" aria-label="Échéance de la tâche"></div><div class="col-sm-2"><button class="btn btn-sm btn-light w-100">Ajouter</button></div></form>@endif
  </section>
  @endif

  <section class="card-a" id="journal"><h2><i class="bi bi-clock-history"></i>Historique</h2>
    <form method="post" action="{{ route('admin.veille.comment', $t) }}" class="mb-3">@csrf<label class="visually-hidden" for="c-b">Commentaire</label><textarea class="form-control mb-2" id="c-b" name="body" rows="2" required maxlength="2000" placeholder="Écrire un commentaire pour l'équipe"></textarea><button class="btn btn-sm btn-light">Commenter</button></form>
    @forelse($t->events as $e)<div class="radar-event"><div class="small text-muted">{{ $e->created_at->format('d/m/Y à H:i') }} · {{ TenderEvent::TYPES[$e->type] ?? '' }} · {{ $e->user->name ?? ($e->data['source'] ?? 'Radar') }}</div>
      <div class="radar-text">{{ $e->body }}@if($e->data['url'] ?? null) <a href="{{ $e->data['url'] }}" target="_blank" rel="noopener noreferrer">Source</a>@endif</div></div>
    @empty<p class="small text-muted mb-0">Aucune modification constatée depuis le {{ $t->created_at->format('d/m/Y') }}.</p>@endforelse
  </section>
</div>

<div class="col-xl-4">
  <section class="card-a mb-3"><h2><i class="bi bi-bullseye"></i>Pertinence <span class="score score-{{ $t->score >= 60 ? 'success' : ($t->score >= 30 ? 'warning' : 'none') }} ms-auto">{{ $t->score }}</span></h2>
    @if($t->evidence)<blockquote class="radar-quote">{{ $t->evidence }}</blockquote>@endif
    @if($services->isNotEmpty())<p class="small mb-1"><strong>Prestations reconnues</strong></p><ul class="small">@foreach($services as $s)<li>{{ $s->name }}@if($s->status !== 'direct') ({{ mb_strtolower(\App\Support\Veille\Catalogue::STATUSES[$s->status]) }})@endif</li>@endforeach</ul>@endif
    @if($t->matched)<p class="small text-muted">{{ implode(', ', $t->matched) }}</p>@endif
    @if($t->locked)<p class="small"><i class="bi bi-lock me-1"></i>Classement choisi par une personne.</p>@endif
    @if($sort)<form method="post" action="{{ route('admin.veille.classify', $t) }}">@csrf @method('PUT')
      <label class="form-label small" for="k-r">Corriger le classement</label><select class="form-select form-select-sm mb-2" id="k-r" name="relevance">@if($t->locked)<option value="auto">Revenir au classement automatique</option>@endif @foreach(Scorer::CLASSES as $k => $l)<option value="{{ $k }}" @selected($t->relevance === $k)>{{ $l }}</option>@endforeach</select>
      <input class="form-control form-control-sm mb-2" name="body" maxlength="500" placeholder="Pourquoi ?" aria-label="Motif de la correction"><button class="btn btn-sm btn-light w-100">Enregistrer le classement</button></form>@endif
  </section>

  @if($t->kind !== 'news')
  <section class="card-a mb-3"><h2><i class="bi bi-speedometer"></i>Priorité commerciale</h2>
    <p class="mb-2"><strong class="radar-num">{{ $priority['score'] }}</strong> sur 100, {{ mb_strtolower($priority['label']) }}</p>
    <p class="small text-muted">Calculée sur {{ $priority['known'] }} % des critères ; les autres sont inconnus. Ce n'est pas une probabilité de gagner.</p>
    @if($t->eligibility === 'no')<p class="small text-danger fw-semibold">Candidature non recommandée : une condition éliminatoire est confirmée.</p>@endif
    <table class="table table-sm small mb-3"><tbody>@foreach($priority['parts'] as [$l, $v, $m])<tr><td>{{ $l }}</td><td class="text-end text-nowrap">{{ $v === null ? 'Inconnu' : "{$v} / {$m}" }}</td></tr>@endforeach</tbody></table>
    @if($sort)<form method="post" action="{{ route('admin.veille.bid', $t) }}">@csrf @method('PUT')
      <x-admin.select name="feasibility" label="Faisabilité et expérience" :options="TenderBid::RATINGS" :value="$bid?->feasibility" empty="Inconnu" />
      <x-admin.select name="potential" label="Potentiel commercial" :options="TenderBid::RATINGS" :value="$bid?->potential" empty="Inconnu" />
      <x-admin.select name="partners" label="Partenaires disponibles" :options="TenderBid::RATINGS" :value="$bid?->partners" empty="Inconnu ou sans objet" />
      <x-admin.select name="owner_id" label="Responsable" :options="$users" :value="$bid?->owner_id" empty="À désigner" />
      @if($money)<fieldset class="radar-sub"><legend class="small fw-semibold">Estimations internes, en FCFA</legend>
        <x-admin.input name="cost" type="number" min="0" step="any" label="Coût de la candidature" :value="$bid?->cost" /><x-admin.input name="revenue" type="number" min="0" step="any" label="Chiffre d'affaires possible" :value="$bid?->revenue" /><x-admin.input name="margin" type="number" step="any" label="Marge estimée (%)" :value="$bid?->margin" /></fieldset>@endif
      <button class="btn btn-sm btn-light w-100">Enregistrer l'évaluation</button></form>@endif
  </section>

  <section class="card-a mb-3"><h2><i class="bi bi-signpost-2"></i>Décision</h2>
    @if($bid?->decision)<p><span class="st st-{{ TenderBid::DECISIONS[$bid->decision][1] }}">{{ TenderBid::DECISIONS[$bid->decision][0] }}</span> <span class="small text-muted">{{ $bid->decider->name ?? '' }}, le {{ $bid->decided_at?->format('d/m/Y') }}</span></p>@else<p class="small text-muted">Pas encore de décision.</p>@endif
    @can('radar.decide')<form method="post" action="{{ route('admin.veille.decide', $t) }}">@csrf @method('PUT')
      <x-admin.select name="decision" label="Choix" :options="collect(TenderBid::DECISIONS)->map(fn ($x) => $x[0])->all()" :value="$bid?->decision" empty="Choisir" required />
      <label class="form-label" for="d-b">Motif</label><textarea class="form-control mb-2" id="d-b" name="body" rows="2" required maxlength="500"></textarea><button class="btn btn-sm btn-brun w-100">Enregistrer la décision</button></form>@else<p class="small text-muted mb-0">Seule la direction décide.</p>@endcan
  </section>

  <section class="card-a mb-3"><h2><i class="bi bi-kanban"></i>Candidature</h2>
    <p class="mb-2">{{ $bid ? TenderBid::STAGES[$bid->stage] : 'Pas encore ouverte' }}</p>
    @if($bid?->submitted_at)<p class="small">Déposée le {{ $bid->submitted_at->format('d/m/Y') }}. Preuve : {{ $bid->proof }}@if($money && $bid->submitted_amount !== null). Montant : {{ $fmt($bid->submitted_amount, 'FCFA') }}@endif</p>@endif
    @if($sort)<details><summary class="small fw-semibold">Changer d'étape</summary><form method="post" action="{{ route('admin.veille.stage', $t) }}" class="mt-2">@csrf @method('PUT')
      <x-admin.select name="stage" label="Étape" :options="TenderBid::STAGES" :value="$bid?->stage ?? 'analyse'" />
      <x-admin.input name="submitted_at" type="date" label="Date de dépôt" :value="$bid?->submitted_at?->toDateString()" />
      <x-admin.input name="proof" label="Preuve de dépôt" :value="$bid?->proof" help="Numéro d'accusé, courriel de confirmation… Demandée dès que l'offre est soumise." />
      @if($money)<x-admin.input name="submitted_amount" type="number" min="0" step="any" label="Montant proposé (FCFA)" :value="$bid?->submitted_amount" /><x-admin.input name="awarded_amount" type="number" min="0" step="any" label="Montant attribué (FCFA)" :value="$bid?->awarded_amount" />@endif
      <x-admin.input name="result_at" type="date" label="Date du résultat" :value="$bid?->result_at?->toDateString()" />
      <x-admin.input name="reason" label="Motif de perte ou d'abandon" :value="$bid?->reason" />
      <button class="btn btn-sm btn-light w-100">Enregistrer l'étape</button></form></details>@endif
  </section>

  <section class="card-a"><h2><i class="bi bi-folder2"></i>Pièces</h2>
    <ul class="small">@forelse($assets as $a)<li>{{ $a->title }}@if($a->path) <a href="{{ route('admin.veille.assets.download', $a) }}">Télécharger</a>@endif @if($a->daysLeft() !== null && $a->daysLeft() < 0) <strong class="text-danger">expirée</strong>@endif</li>@empty<li class="text-muted">Aucune pièce jointe.</li>@endforelse</ul>
    @if($sort && $library->isNotEmpty())<details><summary class="small fw-semibold">Choisir dans le référentiel</summary><form method="post" action="{{ route('admin.veille.bid.assets', $t) }}" class="mt-2">@csrf @method('PUT')
      <div class="radar-pick">@foreach($library as $a)<label class="form-check small"><input type="checkbox" class="form-check-input" name="assets[]" value="{{ $a->id }}" @checked($assets->contains('id', $a->id))> {{ $a->title }} <span class="text-muted">({{ RadarAsset::CATEGORIES[$a->category] }})</span></label>@endforeach</div><button class="btn btn-sm btn-light w-100 mt-2">Enregistrer les pièces</button></form></details>@endif
  </section>
  @endif
</div>
</div>
@endsection
