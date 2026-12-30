@extends('admin.layout')
@section('title', $service->exists ? 'Modifier la prestation' : 'Nouvelle prestation')
@section('content')
@include('admin.veille._tabs')
<form method="post" action="{{ $service->exists ? route('admin.veille.services.update', $service) : route('admin.veille.services.store') }}" class="card-a" style="max-width:860px" data-guard>@csrf @if($service->exists) @method('PUT') @endif
  <x-admin.input name="name" label="Prestation" :value="$service->name" required /><x-admin.input name="family" label="Famille" :value="$service->family" required />
  <div class="row"><div class="col-md-8"><x-admin.select name="status" label="Statut chez BOMOKO" :options="\App\Support\Veille\Catalogue::STATUSES" :value="$service->status" /></div><div class="col-md-4"><x-admin.input name="priority" type="number" min="0" max="10" label="Priorité sur 10" :value="$service->priority" /></div></div>
  <x-admin.textarea name="terms" label="Termes qui la désignent" :value="$service->terms" rows="12" help="Un par ligne, dans toutes les langues utiles. Accents, majuscules et pluriels sont ignorés. Un mot trop général commence par <code>?</code> : seul, il place l'avis dans « À vérifier »." />
  <x-admin.input name="codes" label="Codes CPV ou UNSPSC" :value="$service->codes" placeholder="79341, 8210" help="Débuts de codes, séparés par des virgules." />
  <x-admin.textarea name="references" label="Références vérifiables de BOMOKO" :value="$service->references" rows="4" help="Clients, années, livrables. Renseigner ce champ ajoute 15 points à la pertinence." />
  <button class="btn btn-brun">Enregistrer</button>
</form>
@if($service->exists)<div class="mt-3"><x-admin.delete :action="route('admin.veille.services.destroy', $service)" label="Supprimer la prestation" :icon="false" confirm="Supprimer cette prestation du catalogue ? Pour ne plus la chercher, vous pouvez aussi choisir « Hors catalogue »." /></div>@endif
@endsection
