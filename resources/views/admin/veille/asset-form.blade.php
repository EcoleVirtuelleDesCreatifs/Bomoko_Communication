@extends('admin.layout')
@section('title', $asset->exists ? 'Modifier l\'élément' : 'Nouvel élément du référentiel')
@section('content')
@php use App\Models\RadarAsset; @endphp
@include('admin.veille._tabs')
<form method="post" enctype="multipart/form-data" action="{{ $asset->exists ? route('admin.veille.assets.update', $asset) : route('admin.veille.assets.store') }}" class="card-a" style="max-width:860px" data-guard>@csrf @if($asset->exists) @method('PUT') @endif
  <div class="row"><div class="col-md-8"><x-admin.input name="title" label="Intitulé" :value="$asset->title" required /></div><div class="col-md-4"><x-admin.select name="category" label="Type" :options="RadarAsset::CATEGORIES" :value="$asset->category" /></div>
  <div class="col-md-4"><x-admin.input name="version" label="Version" :value="$asset->version" /></div><div class="col-md-4"><x-admin.input name="expires_at" type="date" label="Expire le" :value="$asset->expires_at?->toDateString()" help="Rappel 30 jours puis 7 jours avant." /></div><div class="col-md-4"><x-admin.select name="owner_id" label="Responsable" :options="$users" :value="$asset->owner_id" empty="À désigner" /></div>
  <div class="col-md-6"><x-admin.input name="countries" label="Pays ou procédures concernés" :value="$asset->countries" /></div><div class="col-md-6"><x-admin.select name="status" label="État de l'inscription" :options="RadarAsset::STATUSES" :value="$asset->status" empty="Sans objet" /></div></div>
  <x-admin.input name="url" type="url" label="Site" :value="$asset->url" placeholder="https://" help="Plateforme de l'acheteur, page du partenaire… N'écrivez jamais de mot de passe ici." />
  <x-admin.textarea name="note" label="Note" :value="$asset->note" rows="4" />
  <x-admin.input name="file" type="file" label="Fichier" help="PDF, Word, Excel, PowerPoint, image ou ZIP, 15 Mo au plus.{{ $asset->filename ? ' Actuel : ' . e($asset->filename) : '' }}" />
  <x-admin.check name="confidential" label="Confidentiel" :checked="$asset->confidential" />
  <button class="btn btn-brun">Enregistrer</button>
</form>
@endsection
