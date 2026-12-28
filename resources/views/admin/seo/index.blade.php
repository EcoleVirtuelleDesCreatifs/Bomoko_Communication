@extends('admin.layout')
@section('title', 'SEO des pages')
@section('actions')
<a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="bi bi-diagram-2 me-1"></i>sitemap.xml</a>
<a href="{{ route('robots') }}" target="_blank" rel="noopener" class="btn btn-sm btn-light">robots.txt</a>
<form method="post" action="{{ route('admin.seo.cache') }}">@csrf<button class="btn btn-sm btn-light"><i class="bi bi-arrow-repeat me-1"></i>Vider les caches</button></form>
@endsection
@section('content')
<p class="text-muted">Titre, méta-description, mot-clé visé et image de partage de chaque page fixe. Les analyses se règlent depuis leur propre fiche.</p>
<div class="table-a"><div class="table-responsive"><table class="table table-hover align-middle">
  <thead><tr><th class="text-center">Score</th><th>Page</th><th>Titre SEO</th><th>Méta-description</th><th>Mot-clé</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
  <tbody>
  @foreach($pages as $p)
    <tr>
      <td class="text-center"><x-admin.score :score="$p->analysis['score']" /></td>
      <td><strong>{{ $p->label }}</strong>@if($p->noindex) <span class="st st-spam">noindex</span>@endif<div class="small"><a href="{{ url($p->path) }}" target="_blank" rel="noopener">{{ $p->path }}</a></div></td>
      <td class="small">{{ $p->title }} <span class="text-muted">({{ mb_strlen((string) $p->title) }})</span></td>
      <td class="small" style="max-width:340px">{{ \Illuminate\Support\Str::limit($p->description, 110) }} <span class="text-muted">({{ mb_strlen((string) $p->description) }})</span></td>
      <td class="small">{{ $p->focus_keyword ?: '—' }}</td>
      <td class="text-end"><a href="{{ route('admin.seo.edit', $p) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a></td>
    </tr>
  @endforeach
  </tbody></table></div></div>
<div class="card-a mt-4"><h2><i class="bi bi-lightbulb"></i>Ce qui est déjà automatisé</h2>
<div class="row small"><div class="col-md-6"><ul>
  <li>Balises title, description, canonique et robots sur chaque page</li>
  <li>Open Graph et Twitter Card (partage LinkedIn, WhatsApp, Facebook, X)</li>
  <li>Données structurées : Organisation / ProfessionalService, WebSite, fil d'Ariane, Service (expertises), BlogPosting (analyses)</li>
  <li>Plan du site XML avec images, mis à jour à chaque publication</li></ul></div>
<div class="col-md-6"><ul>
  <li>Flux RSS des analyses (<a href="{{ route('feed') }}" target="_blank" rel="noopener">/feed</a>)</li>
  <li>Version anglaise de chaque page, déclarée à Google (hreflang)</li>
  <li>Redirections 301 des anciennes adresses .html et journal des erreurs 404</li>
  <li>Sommaire automatique et ancres sur les intertitres des analyses</li>
  <li>Images converties en WebP, chargement différé, dimensions fixées (Core Web Vitals)</li></ul></div></div></div>
@endsection
