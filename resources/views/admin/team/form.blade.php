@extends('admin.layout')
@section('title', $member->exists ? 'Modifier la fiche' : 'Nouveau membre')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $member->exists ? route('admin.equipe.update', $member) : route('admin.equipe.store') }}" class="row g-4">
  @csrf @if($member->exists) @method('PUT') @endif
  <div class="col-lg-7"><div class="card-a">
    <div class="row"><div class="col-md-6"><x-admin.input name="name" label="Prénom et nom" :value="$member->name" required /></div><div class="col-md-6"><x-admin.input name="role" label="Fonction" :value="$member->role" required /></div></div>
    <x-admin.textarea name="bio" label="Parcours (2 ou 3 phrases)" :value="$member->bio" rows="4" />
    <div class="row"><div class="col-md-6"><x-admin.input name="linkedin" type="url" label="LinkedIn" :value="$member->linkedin" /></div><div class="col-md-6"><x-admin.input name="email" type="email" label="E-mail" :value="$member->email" /></div></div>
    <div class="row"><div class="col-md-4"><x-admin.input name="position" type="number" label="Ordre" :value="$member->position" /></div><div class="col-md-8 pt-md-4"><x-admin.check name="is_active" label="Visible sur le site" :checked="$member->is_active" /></div></div>
  </div></div>
  <div class="col-lg-5"><div class="card-a">
    <h2><i class="bi bi-person-square"></i>Portrait</h2>
    <img id="phPrev" src="{{ media_url($member->photo, 600) }}" class="img-prev mb-2 {{ $member->photo ? '' : 'd-none' }}" alt="">
    <input type="file" name="photo_file" aria-label="Choisir un portrait" class="form-control mb-2" accept="image/*" data-preview="#phPrev">
    <div class="form-text mb-3">Format portrait (4:5), fond neutre.</div>
    @if($member->photo)<x-admin.check name="remove_photo" label="Retirer le portrait" />@endif
    <button class="btn btn-brun w-100">Enregistrer</button>
  </div></div>
</form>
@endsection
