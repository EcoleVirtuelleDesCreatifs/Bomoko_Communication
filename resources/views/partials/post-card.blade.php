{{-- Carte d'analyse ($a : Article) --}}
<a href="{{ $a->url() }}" class="post">
  <div class="thumb ph-img">@if($a->cover_image)<img src="{{ $a->coverUrl(1000) }}" @if($ss = media_srcset($a->cover_image)) srcset="{{ $ss }}" sizes="{{ $sizes ?? '(min-width: 992px) 33vw, 100vw' }}" @endif alt="{{ $a->cover_alt }}" loading="lazy" decoding="async">@endif</div>
  <span class="cat">{{ $a->category?->name }}</span><h3>{{ $a->title }}</h3>
  @if(!empty($excerpt))<p class="text-muted small mb-2">{{ $a->excerpt }}</p>@endif
  <time datetime="{{ $a->published_at?->toDateString() }}">{{ $a->reading_time }} min de lecture</time>
</a>
