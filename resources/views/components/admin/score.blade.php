@props(['score'])
@php $c = \App\Support\Seo\SeoAnalyzer::color((int) $score); @endphp
<span class="score score-{{ $c }}" title="Score SEO">{{ $score }}</span>
