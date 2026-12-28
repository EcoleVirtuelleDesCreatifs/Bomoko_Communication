@extends('admin.layout')
@section('title', 'SEO · ' . $page->label)
@section('actions')<a href="{{ url($page->path) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="bi bi-eye me-1"></i>Voir la page</a>@endsection
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ route('admin.seo.update', $page) }}" class="row g-4">
  @csrf @method('PUT')
  <div class="col-lg-7"><div class="card-a">
    <x-admin.input name="focus_keyword" label="Mot-clé principal visé" :value="$page->focus_keyword" help="Ex. « agence de communication Abidjan »." />
    <x-admin.input name="title" label="Titre SEO" :value="$page->title" counter="30-60" help="« | BOMOKO » est ajouté automatiquement s'il n'y figure pas." />
    <x-admin.textarea name="description" label="Méta-description" :value="$page->description" counter="120-160" />
    <p class="form-label mb-2">Aperçu dans Google</p>
    <div class="serp mb-3"><div class="u">{{ preg_replace('#^https?://#', '', url($page->path)) }}</div><div class="t">{{ $page->title }}</div><div class="d">{{ $page->description }}</div></div>
    <div class="row"><div class="col-md-6"><x-admin.input name="sitemap_priority" type="number" step="0.1" min="0" max="1" label="Priorité (sitemap)" :value="$page->sitemap_priority" /></div>
    <div class="col-md-6"><x-admin.select name="changefreq" label="Fréquence de mise à jour" :options="['weekly' => 'Hebdomadaire', 'monthly' => 'Mensuelle', 'yearly' => 'Annuelle', 'daily' => 'Quotidienne']" :value="$page->changefreq" /></div></div>
    <x-admin.check name="noindex" label="Exclure cette page de Google (noindex)" :checked="$page->noindex" />
  </div></div>
  <div class="col-lg-5"><div class="card-a">
    <h2><i class="bi bi-share"></i>Image de partage (1200 × 630)</h2>
    <img id="ogPrev" src="{{ $page->og_image ? media_url($page->og_image) : media_url(setting('default_og_image')) }}" class="img-prev mb-2" alt="">
    <input type="file" name="og_image_file" aria-label="Choisir une image de partage" class="form-control mb-2" accept="image/*" data-preview="#ogPrev">
    <div class="form-text mb-3">Vide : l'image de partage par défaut (Paramètres) est utilisée.</div>
    <button class="btn btn-brun w-100">Enregistrer</button>
  </div></div>
</form>
@endsection
