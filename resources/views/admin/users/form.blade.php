@extends('admin.layout')
@section('title', $user->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')
@section('content')
<form method="post" action="{{ $user->exists ? route('admin.utilisateurs.update', $user) : route('admin.utilisateurs.store') }}" class="card-a" style="max-width:720px">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="row"><div class="col-md-6"><x-admin.input name="name" label="Nom" :value="$user->name" required /></div><div class="col-md-6"><x-admin.input name="email" type="email" label="E-mail" :value="$user->email" required /></div></div>
  <x-admin.select name="role" label="Rôle" :options="\App\Models\User::ROLES" :value="$user->role" />
  <x-admin.select name="radar_role" label="Radar BOMOKO" :options="\App\Models\User::RADAR_ROLES" :value="$user->radar_role" empty="Pas d'accès" help="Un administrateur a toujours tous les droits. Direction : décide GO ou NO GO. Responsable commercial : qualifie, voit les montants et les pièces. Chargé de veille : trie et qualifie. Collaborateur : consulte, commente et coche ses tâches." />
  @if($user->exists)
  <div class="row"><div class="col-md-6"><x-admin.input name="password" type="password" label="Mot de passe" autocomplete="new-password" help="Vide : inchangé. 8 caractères minimum." /></div><div class="col-md-6"><x-admin.input name="password_confirmation" type="password" label="Confirmation" autocomplete="new-password" /></div></div>
  @else
  <p class="text-muted"><i class="bi bi-envelope me-1"></i>Un e-mail d'invitation lui sera envoyé pour choisir son mot de passe.</p>
  @endif
  <x-admin.check name="is_active" label="Compte actif" :checked="$user->is_active" />
  <button class="btn btn-brun">{{ $user->exists ? 'Enregistrer' : 'Créer et envoyer l\'invitation' }}</button>
</form>
@endsection
