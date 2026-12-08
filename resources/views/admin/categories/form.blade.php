@extends('admin.layout')
@section('title', $category->exists ? 'Modifier la rubrique' : 'Nouvelle rubrique')
@section('content')
<form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="row g-4">
  @csrf @if($category->exists) @method('PUT') @endif
  <div class="col-lg-7"><div class="card-a">
    <x-admin.input name="name" label="Nom" :value="$category->name" required />
    <div class="row"><div class="col-8"><x-admin.input name="slug" label="Adresse" :value="$category->slug" help="Vide : générée depuis le nom." /></div><div class="col-4"><x-admin.input name="position" type="number" label="Ordre" :value="$category->position" /></div></div>
    <x-admin.textarea name="description" label="Description (affichée sur la page de la rubrique)" :value="$category->description" />
  </div></div>
  <div class="col-lg-5"><div class="card-a">
    <h2><i class="bi bi-search"></i>Référencement</h2>
    <x-admin.input name="seo_title" label="Titre SEO" :value="$category->seo_title" counter="30-60" />
    <x-admin.textarea name="seo_description" label="Méta-description" :value="$category->seo_description" counter="120-160" />
    <button class="btn btn-brun w-100">Enregistrer</button>
  </div></div>
</form>
@endsection
