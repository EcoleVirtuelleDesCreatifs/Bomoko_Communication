@extends('admin.layout')
@section('title', 'Mon profil')
@section('content')
<form method="post" action="{{ route('admin.profile.update') }}" class="card-a" style="max-width:720px">
  @csrf @method('PUT')
  <div class="row"><div class="col-md-6"><x-admin.input name="name" label="Nom" :value="$user->name" required /></div><div class="col-md-6"><x-admin.input name="email" type="email" label="E-mail" :value="$user->email" required /></div></div>
  <hr><h2 class="h6 fw-bold">Changer de mot de passe</h2>
  <x-admin.input name="current_password" type="password" label="Mot de passe actuel" autocomplete="current-password" />
  <div class="row"><div class="col-md-6"><x-admin.input name="password" type="password" label="Nouveau mot de passe" autocomplete="new-password" help="8 caractères minimum." /></div><div class="col-md-6"><x-admin.input name="password_confirmation" type="password" label="Confirmation" autocomplete="new-password" /></div></div>
  <button class="btn btn-brun">Enregistrer</button>
</form>
@endsection
