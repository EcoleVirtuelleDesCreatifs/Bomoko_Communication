@if ($paginator->hasPages())
<nav class="bmk-pagination" aria-label="Pagination">
  @if ($paginator->onFirstPage())<span class="off" aria-hidden="true"><i class="bi bi-arrow-left"></i></span>
  @else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Page précédente"><i class="bi bi-arrow-left"></i></a>@endif
  @foreach ($elements as $element)
    @if (is_string($element))<span class="off">{{ $element }}</span>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        @if ($page == $paginator->currentPage())<span class="on" aria-current="page">{{ $page }}</span>
        @else<a href="{{ $url }}">{{ $page }}</a>@endif
      @endforeach
    @endif
  @endforeach
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Page suivante"><i class="bi bi-arrow-right"></i></a>
  @else<span class="off" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>@endif
</nav>
@endif
