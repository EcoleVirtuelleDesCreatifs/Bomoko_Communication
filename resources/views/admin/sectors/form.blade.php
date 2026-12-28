@extends('admin.layout')
@section('title', $sector->exists ? 'Modifier le secteur' : 'Nouveau secteur')
@section('content')
<form method="post" action="{{ $sector->exists ? route('admin.secteurs.update', $sector) : route('admin.secteurs.store') }}" class="card-a" style="max-width:640px">
  @csrf @if($sector->exists) @method('PUT') @endif
  <x-admin.input name="name" label="Nom" :value="$sector->name" required />
  <div class="row"><div class="col-8"><x-admin.input name="slug" label="Identifiant" :value="$sector->slug" help="Vide : généré depuis le nom." /></div><div class="col-4"><x-admin.input name="position" type="number" label="Ordre" :value="$sector->position" /></div></div>
  <x-admin.input name="displayed_count" type="number" label="Nombre affiché sur le site" :value="$sector->displayed_count" help="Vide : le nombre de références actives de ce secteur. 0 : le secteur n'est pas affiché." />
  <button class="btn btn-brun">Enregistrer</button>
</form>
@endsection
