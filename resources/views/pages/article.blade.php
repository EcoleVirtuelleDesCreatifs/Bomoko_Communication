@extends('layouts.site')

@section('body_start')<div id="readbar"></div>@endsection
@section('spy', '1')

@section('hero')
@include('partials.hero', [
    'slides' => [[
        'img' => $article->cover_image, 'alt' => $article->cover_alt,
        'kicker' => e($article->category?->name ?? 'Analyse'),
        'title' => e($article->title), 'lead' => e($article->subtitle ?: $article->excerpt),
    ]],
    'crumbs' => array_values(array_filter([['Analyses', route('analyses.index')], $article->category ? [e($article->category->name), route('analyses.category', $article->category)] : null, ['Article', null]])),
    'meta' => '<div class="hs-meta"><div class="byline" style="color:rgba(255,255,255,.8)"><span class="avatar" aria-hidden="true">B</span><span><strong class="text-white">' . e($article->author_name) . '</strong><br>Abidjan</span></div><div><small>Publié le</small><span>' . date_fr($article->published_at) . '</span></div><div><small>Lecture</small><span>' . $article->reading_time . ' min</span></div></div>',
])
@endsection

@section('content')
@php
    [$body, $toc] = $article->contentWithToc();
    $share = urlencode(is_english() ? english_url($article->url()) : $article->url());
    $shareTitle = is_english() ? en_text($article->title) : $article->title;
@endphp
<section class="section">
  <div class="container"><div class="row g-4 g-lg-5">
    <aside class="col-lg-3 d-none d-lg-block"><div class="side-box">
      @if($toc)
      <p class="kicker mb-3">Sommaire</p>
      <ul class="toc">@foreach($toc as $t)<li><a href="#{{ $t['id'] }}">{{ $t['text'] }}</a></li>@endforeach</ul>
      @endif
      <p class="kicker mt-4 mb-2">Partager</p>
      <div class="share"><a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $share }}" target="_blank" rel="noopener" aria-label="Partager sur LinkedIn"><i class="bi bi-linkedin"></i></a><a href="https://wa.me/?text={{ urlencode($shareTitle . ' ') . $share }}" target="_blank" rel="noopener" aria-label="Partager sur WhatsApp"><i class="bi bi-whatsapp"></i></a><a href="https://x.com/intent/post?url={{ $share }}&text={{ urlencode($shareTitle) }}" target="_blank" rel="noopener" aria-label="Partager sur X"><i class="bi bi-twitter-x"></i></a><a href="https://www.facebook.com/sharer/sharer.php?u={{ $share }}" target="_blank" rel="noopener" aria-label="Partager sur Facebook"><i class="bi bi-facebook"></i></a><button data-copy aria-label="Copier le lien"><i class="bi bi-link-45deg"></i></button></div>
    </div></aside>
    <div class="col-lg-8 offset-lg-1">
      @if(!$article->isLive())<div class="alert alert-warning">Aperçu : cet article n'est pas encore publié.</div>@endif
      <article class="prose">
        {!! $body !!}
      </article>
      @if($article->tagList())
      <ul class="tag-list" aria-label="Mots-clés">@foreach($article->tagList() as $t)<li>{{ $t }}</li>@endforeach</ul>
      @endif
      <div class="share d-lg-none mt-4"><a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $share }}" aria-label="Partager sur LinkedIn"><i class="bi bi-linkedin"></i></a><a href="https://wa.me/?text={{ urlencode($shareTitle . ' ') . $share }}" aria-label="Partager sur WhatsApp"><i class="bi bi-whatsapp"></i></a><a href="https://x.com/intent/post?url={{ $share }}" aria-label="Partager sur X"><i class="bi bi-twitter-x"></i></a><button data-copy aria-label="Copier le lien"><i class="bi bi-link-45deg"></i></button></div>
      <div class="author-box mt-5 rv"><span class="avatar" aria-hidden="true">B</span><div><strong style="color:var(--brun)">{{ $article->author_name }}</strong><div class="small text-muted mb-2">Agence de communication institutionnelle · Abidjan</div><p class="mb-2">Nos analyses s'appuient sur l'expérience de terrain de nos associés auprès des institutions publiques, des bailleurs et des entreprises.</p><a href="{{ route('equipe') }}" class="link-arrow">Voir l'équipe <i class="bi bi-arrow-right"></i></a></div></div>
    </div>
  </div></div>
</section>
@if($related->count())
<section class="section bg-creme-2">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4"><h2 class="h3 mb-0">À lire aussi</h2><a href="{{ route('analyses.index') }}" class="link-arrow">Toutes les analyses <i class="bi bi-arrow-right"></i></a></div>
    <div class="row g-4">@foreach($related as $a)<div class="col-md-4">@include('partials.post-card', ['a' => $a, 'sizes' => '(min-width: 768px) 33vw, 100vw'])</div>@endforeach</div>
  </div>
</section>
@endif
@include('partials.end-cta')
@endsection
