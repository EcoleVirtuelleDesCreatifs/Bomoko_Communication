{{--
  Carrousel d'en-tête (même rendu que la maquette).
  $slides : [['img' => 'unsplash:ID' | 'assets/…' | 'uploads/…', 'alt' => '', 'kicker' => '', 'title' => '(HTML)', 'lead' => '']]
  Option 'cover' => racine d'une couverture déclinée en -1200, -1800 et -mobile (.webp), sujet à droite.
  $crumbs : [[libellé, url|null], …] ; $meta : HTML sous le titre ; $kind : 'page band' (défaut) | 'page band slim' (pages utilitaires) | 'full'
--}}
@php
    $kind = $kind ?? 'page band';
    $sid = 'hs' . substr(md5(json_encode($slides)), 0, 6);
    $n = count($slides);
@endphp
<header class="hs {{ $kind }}"@if($n > 1) aria-roledescription="carrousel" aria-label="{{ strip_tags($slides[0]['kicker'] ?? '') }} – diaporama"@endif>
  @isset($crumbs)
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li>@foreach($crumbs as [$t, $h])@if($h)<li><a href="{{ $h }}">{!! $t !!}</a></li>@else<li aria-current="page">{!! $t !!}</li>@endif @endforeach</ol></nav></div></div>
  @endisset
  <div id="{{ $sid }}" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner">
      @foreach($slides as $i => $s)
      <div class="carousel-item{{ $i === 0 ? ' active' : '' }}" @if($n > 1) role="group" aria-roledescription="diapositive" aria-label="{{ $i + 1 }} sur {{ $n }}"@endif>
        <div class="hs-media">
          @if(!empty($s['cover']))
          <picture><source media="(max-width: 767px)" srcset="{{ asset($s['cover'] . '-mobile.webp') }}"><img src="{{ asset($s['cover'] . '-1800.webp') }}" srcset="{{ asset($s['cover'] . '-1200.webp') }} 1200w, {{ asset($s['cover'] . '-1800.webp') }} 1800w" sizes="max(100vw, 1400px)" style="object-position:75% 50%" alt="{{ $s['alt'] ?? '' }}" {!! $i === 0 ? 'fetchpriority="high" decoding="sync"' : 'loading="lazy" decoding="async"' !!}></picture>
          @elseif(!empty($s['img']))
          <img src="{{ media_url($s['img'], 1400) }}" @if($ss = media_srcset($s['img'], [800, 1400, 2000])) srcset="{{ $ss }}" sizes="100vw" @endif alt="{{ $s['alt'] ?? '' }}" {!! $i === 0 ? 'fetchpriority="high" decoding="sync"' : 'loading="lazy" decoding="async"' !!}>
          @endif
        </div>
        <div class="container hs-caption"><div class="inner">
          <span class="kicker anim">{!! $s['kicker'] !!}</span>
          @if($i === 0)<h1 class="anim a2">{!! $s['title'] !!}</h1>@else<h2 class="hs-title anim a2">{!! $s['title'] !!}</h2>@endif
          @if(!empty($s['lead']))<p class="lead anim a3">{!! $s['lead'] !!}</p>@endif
          @if($i === 0 && !empty($meta))<div class="anim a4">{!! $meta !!}</div>@endif
        </div></div>
      </div>
      @endforeach
    </div>
  </div>
  @if($n > 1)
  <div class="hs-controls"><div class="container">
    <span class="hs-count" aria-hidden="true"><b>01</b> / {{ sprintf('%02d', $n) }}</span>
    <div class="hs-bars">@foreach($slides as $i => $s)<button type="button" aria-label="Aller à la diapositive {{ $i + 1 }}"><span class="track"><span class="fill"></span></span><span class="lbl">{!! $s['label'] ?? $s['kicker'] !!}</span></button>@endforeach</div>
    <div class="hs-arrows"><button type="button" class="hs-pause" aria-label="Mettre le diaporama en pause"><i class="bi bi-pause-fill"></i></button><button type="button" class="hs-prev" aria-label="Diapositive précédente"><i class="bi bi-arrow-left"></i></button><button type="button" class="hs-next" aria-label="Diapositive suivante"><i class="bi bi-arrow-right"></i></button></div>
  </div></div>
  @endif
  @if(collect($slides)->contains(fn ($s) => str_starts_with($s['img'] ?? '', 'unsplash:')))
  @endif
</header>
