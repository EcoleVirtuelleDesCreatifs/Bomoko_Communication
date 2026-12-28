@extends('layouts.site')

@section('hero')
@include('partials.hero', [
    'kind' => 'page band slim',
    'slides' => $heroSlides,
    'crumbs' => $category ? [['Analyses', route('analyses.index')], [e($category->name), null]] : [['Analyses', null]],
])
@endsection

@section('content')
<section class="section">
  <div class="container">
    @if($featured)
    <a href="{{ $featured->url() }}" class="featured-post rv mb-5">
      <div class="thumb ph-img">@if($featured->cover_image)<img src="{{ $featured->coverUrl(1000) }}" @if($ss = media_srcset($featured->cover_image)) srcset="{{ $ss }}" sizes="(min-width: 768px) 55vw, 100vw" @endif alt="{{ $featured->cover_alt }}" decoding="async">@endif</div>
      <div class="body"><span class="mini-tag">À la une · {{ $featured->category?->name }}</span>
        <h2 class="mt-2">{{ $featured->title }}</h2>
        <p class="text-muted">{{ $featured->excerpt }}</p>
        <div class="byline mt-2"><span class="avatar" aria-hidden="true">B</span><span><strong class="text-dark">{{ $featured->author_name }}</strong><br>{{ date_fr($featured->published_at) }} · {{ $featured->reading_time }} min de lecture</span></div></div>
    </a>
    @endif
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
      <nav class="filters" aria-label="Rubriques des analyses">
        <a href="{{ route('analyses.index') }}" class="{{ !$category ? 'on' : '' }}"@if(!$category) aria-current="page"@endif>Toutes</a>
        @foreach($categories as $c)
          <a href="{{ route('analyses.category', $c) }}" class="{{ $category?->id === $c->id ? 'on' : '' }}"@if($category?->id === $c->id) aria-current="page"@endif>{{ $c->name }} <span>{{ $c->articles_count }}</span></a>
        @endforeach
      </nav>
      <form class="search-box" style="min-width:260px" role="search" action="{{ $category ? route('analyses.category', $category) : route('analyses.index') }}"><i class="bi bi-search"></i><label for="postSearch" class="visually-hidden">Rechercher</label><input id="postSearch" name="q" value="{{ $q }}" class="form-control" type="search" placeholder="Rechercher une analyse"></form>
    </div>
    @if($q)<p class="text-muted mb-4">{{ $articles->total() }} résultat(s) pour « {{ $q }} » · <a href="{{ url()->current() }}">effacer</a></p>@endif
    @if($category?->description)<p class="sub mb-4">{{ $category->description }}</p>@endif
    <h2 class="visually-hidden">{{ $category ? 'Analyses : ' . $category->name : 'Toutes les analyses' }}</h2>
    <div class="row g-4">
      @forelse($articles as $a)
        <div class="col-md-6 col-lg-4 rv d{{ $loop->index % 3 }}">@include('partials.post-card', ['a' => $a, 'excerpt' => true])</div>
      @empty
        <p class="text-muted">Aucune analyse ne correspond à votre recherche.</p>
      @endforelse
    </div>
    {{ $articles->onEachSide(1)->links('partials.pagination') }}
  </div>
</section>
<section class="pb-5"><div class="container"><div class="nl-block rv"><div class="row g-4 align-items-center">
  <div class="col-lg-6"><span class="kicker" style="color:var(--or)">Newsletter</span><h2 class="h3 mt-2">Nos analyses, une fois par mois.</h2><p class="mb-0" style="color:rgba(255,255,255,.75)">Politiques publiques, RSE, crise : l'essentiel pour les décideurs, sans spam.</p></div>
  <div class="col-lg-6">@include('partials.newsletter-form', ['id' => 'nl2', 'placeholder' => 'Votre e-mail professionnel', 'source' => 'analyses'])</div>
</div></div></div></section>
@endsection
