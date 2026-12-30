@extends('admin.layout')
@section('title', $source->exists ? 'Modifier la source' : 'Nouvelle source')
@section('content')
@include('admin.veille._tabs')
<div class="row g-4">
<div class="col-lg-6"><form method="post" action="{{ $source->exists ? route('admin.veille.sources.update', $source) : route('admin.veille.sources.store') }}" class="card-a" id="sourceForm" data-test="{{ route('admin.veille.sources.test') }}" data-guard>
  @csrf @if($source->exists) @method('PUT') @endif
  <x-admin.input name="name" label="Nom du site" :value="$source->name" placeholder="Sénégal : portail des marchés publics" required />
  <x-admin.input name="url" type="url" label="Adresse de la liste des avis" :value="$source->url" placeholder="https://" help="De préférence la page qui affiche les appels d'offres. Avec l'accueil du site, le radar cherche la bonne page." required />
  <x-admin.select name="country" label="Pays" :options="$countries" :value="$source->country" empty="Plusieurs pays (lu dans chaque avis)" />
  <x-admin.select name="kind" label="Contenu" :options="\App\Models\TenderSource::KINDS" :value="$source->kind ?: 'notice'" />
  <x-admin.select name="type" label="Lecture" :options="\App\Models\TenderSource::TYPES" :value="$source->type" />
  <div class="row"><div class="col-md-6"><x-admin.select name="family" label="Famille" :options="\App\Models\TenderSource::FAMILIES" :value="$source->family" empty="À préciser" /></div><div class="col-md-6"><x-admin.input name="language" label="Langue" :value="$source->language" placeholder="Français" /></div></div>
  <x-admin.select name="priority" label="Priorité" :options="\App\Models\TenderSource::PRIORITIES" :value="$source->priority ?: 2" />
  <details class="mb-3"{{ $source->terms || $source->link_pattern || $source->note ? ' open' : '' }}><summary class="small fw-semibold mb-2">Options</summary>
    <x-admin.input name="link_pattern" label="Partie d'adresse commune aux avis" :value="$source->link_pattern" placeholder="/avis/" help="Seulement si la détection automatique se trompe. Plusieurs possibilités : séparez-les par |" />
    <x-admin.input name="terms" label="Conditions d'accès et de réutilisation" :value="$source->terms" />
    <x-admin.input name="note" label="Note" :value="$source->note" /></details>
  <x-admin.check name="is_active" label="Suivre ce site" :checked="$source->is_active" />
  <button class="btn btn-brun">Enregistrer</button> <button type="button" class="btn btn-light" id="sourceTest"><i class="bi bi-eye me-1"></i>Essayer</button>
</form></div>
<div class="col-lg-6"><div class="card-a h-100"><h2><i class="bi bi-eye"></i>Essai de lecture</h2><div id="sourceResult" role="status"><p class="text-muted small mb-0">Cliquez sur « Essayer » pour voir les avis reconnus avant d'enregistrer. Rien n'est ajouté à la liste.</p></div></div></div>
</div>
@endsection
