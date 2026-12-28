@extends('admin.layout')
@section('title', 'Version anglaise')
@section('actions')<a href="{{ english_url(route('home')) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-up-right me-1"></i>Voir le site en anglais</a>
@if($deepl && ($counts['missing'] ?? 0))<form method="post" action="{{ route('admin.translations.auto') }}" class="d-inline">@csrf<button class="btn btn-sm btn-brun"><i class="bi bi-translate me-1"></i>Traduire les textes en attente</button></form>@endif
@endsection
@section('content')
@php $todo = ($counts['missing'] ?? 0) + ($counts['review'] ?? 0); @endphp
<div class="alert {{ $todo ? 'alert-warning' : 'alert-success' }}">
  @if($todo)<strong>{{ $todo }} texte(s) à traduire.</strong> En attendant, ils restent en français sur les pages anglaises.@else<strong>Tous les textes rencontrés sont traduits.</strong>@endif
  Un texte français nouveau ou modifié apparaît ici après la première visite de sa page en anglais ; pour une analyse, dès son enregistrement.
  @if(!$deepl)<br>Traduction automatique désactivée : pour l'activer, ajoutez une clé DeepL (<code>DEEPL_API_KEY</code>) dans le fichier <code>.env</code>.@endif
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.translations.index') }}" class="btn btn-sm {{ !$status ? 'btn-brun' : 'btn-light' }}">Tous <span class="opacity-75">{{ $counts->sum() }}</span></a>
  @foreach(\App\Models\Translation::STATUSES as $k => $l)<a href="?statut={{ $k }}" class="btn btn-sm {{ $status === $k ? 'btn-brun' : 'btn-light' }}">{{ $l }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
  <form class="ms-auto">@if($status)<input type="hidden" name="statut" value="{{ $status }}">@endif<input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Rechercher un texte…" aria-label="Rechercher un texte"></form>
</div>
@forelse($rows as $r)
<div class="card-a mb-3"><div class="row g-3">
  <div class="col-lg-5"><div class="small text-muted mb-1">Français · {{ \App\Models\Translation::STATUSES[$r['status']] }}@if($r['path']) · <a href="{{ url($r['path']) }}" target="_blank" rel="noopener">{{ $r['path'] }}</a>@endif</div><div style="white-space:pre-line;overflow-wrap:anywhere">{{ $r['source'] }}</div></div>
  <div class="col-lg-7"><form method="post" action="{{ route('admin.translations.update', $r['hash']) }}">@csrf @method('PUT')
    <label class="small text-muted mb-1" for="t{{ $r['hash'] }}">Anglais</label>
    <textarea class="form-control" id="t{{ $r['hash'] }}" name="target" lang="en" rows="{{ min(8, 1 + intdiv(mb_strlen($r['source']), 75)) }}" required>{{ $r['target'] }}</textarea>
    <button class="btn btn-sm btn-brun mt-2">Enregistrer</button></form>
    @if($r['status'] !== 'file')<form method="post" action="{{ route('admin.translations.destroy', $r['hash']) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-sm btn-light">{{ $r['target'] ? 'Retirer cette correction' : "Retirer de la liste (texte plus utilisé)" }}</button></form>@endif
  </div>
</div></div>
@empty<div class="card-a empty"><i class="bi bi-translate"></i>Aucun texte.</div>
@endforelse
<div class="mt-3">{{ $rows->links() }}</div>
<p class="small text-muted mt-2">Gardez les repères à l'identique : <code>&lt;x1&gt;…&lt;/x1&gt;</code> entoure un mot mis en valeur ou un lien, <code>{0}</code> remplace un nombre ou une adresse, <code>{d0}</code> une date.</p>
@endsection
