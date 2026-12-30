@extends('admin.layout')
@section('title', 'Radar BOMOKO : ajouter un marché')
@section('content')
@include('admin.veille._tabs')
<form method="post" action="{{ route('admin.veille.store') }}" class="card-a" style="max-width:860px" data-guard>@csrf
  <p class="text-muted">Pour un avis officiel trouvé sur un site que le radar ne peut pas lire, dans la presse ou par courrier.</p>
  <x-admin.input name="title" label="Intitulé de l'avis" maxlength="900" required />
  <x-admin.input name="url" type="url" label="Adresse officielle" placeholder="https://" help="Page de l'avis, ou page de l'acheteur s'il n'existe qu'en papier." required />
  <div class="row"><div class="col-md-6"><x-admin.select name="country" label="Pays d'exécution" :options="$countries" empty="Choisir" /></div><div class="col-md-6"><x-admin.select name="type" label="Type d'avis" :options="\App\Support\Veille\Notice::TYPES" value="ao" /></div>
    <div class="col-md-6"><x-admin.input name="buyer" label="Acheteur" /></div><div class="col-md-6"><x-admin.input name="reference" label="Référence" /></div>
    <div class="col-md-4"><x-admin.input name="published_at" type="date" label="Publication" /></div><div class="col-7 col-md-4"><x-admin.input name="deadline_at" type="date" label="Date limite" /></div><div class="col-5 col-md-4"><x-admin.input name="deadline_time" type="time" label="Heure limite" /></div>
    <div class="col-7 col-md-4"><x-admin.input name="budget" type="number" min="0" step="any" label="Budget publié" /></div><div class="col-5 col-md-4"><x-admin.input name="currency" label="Devise" maxlength="3" placeholder="XOF" /></div></div>
  <x-admin.textarea name="summary" label="Prestations demandées" rows="5" help="Copiez les passages utiles : le classement s'appuie dessus." />
  <button class="btn btn-brun">Ajouter au radar</button>
</form>
@endsection
