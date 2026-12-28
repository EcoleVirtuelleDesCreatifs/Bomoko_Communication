<title>{{ $seo->fullTitle() }}</title>
<meta name="description" content="{{ $seo->description }}">
<meta name="robots" content="{{ $seo->noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
<link rel="canonical" href="{{ $seo->canonicalUrl() }}">
<link rel="alternate" hreflang="fr" href="{{ $seo->canonicalUrl() }}">
<link rel="alternate" hreflang="en" href="{{ english_url($seo->canonicalUrl()) }}">
<link rel="alternate" hreflang="x-default" href="{{ $seo->canonicalUrl() }}">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="{{ setting('site_name', 'BOMOKO') }}">
<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:description" content="{{ $seo->description }}">
<meta property="og:url" content="{{ $seo->canonicalUrl() }}">
<meta property="og:image" content="{{ $seo->imageUrl() }}">
@if(str_ends_with($seo->imageUrl(), '.jpg') && (str_contains($seo->imageUrl(), '/assets/img/og/') || str_ends_with($seo->imageUrl(), '-og.jpg')))<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@endif
<meta property="og:image:alt" content="{{ $seo->title }}">
@if($seo->type === 'article')
@if($seo->publishedTime)<meta property="article:published_time" content="{{ $seo->publishedTime }}">@endif
@if($seo->modifiedTime)<meta property="article:modified_time" content="{{ $seo->modifiedTime }}">@endif
@if($seo->section)<meta property="article:section" content="{{ $seo->section }}">@endif
@foreach($seo->tags as $tag)<meta property="article:tag" content="{{ $tag }}">
@endforeach
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->title }}">
<meta name="twitter:description" content="{{ $seo->description }}">
<meta name="twitter:image" content="{{ $seo->imageUrl() }}">
@if(setting('x'))<meta name="twitter:site" content="{{ '@' . ltrim(basename(parse_url(setting('x'), PHP_URL_PATH) ?: ''), '@') }}">@endif
@if(setting('gsc_verification'))<meta name="google-site-verification" content="{{ setting('gsc_verification') }}">@endif
@if(setting('bing_verification'))<meta name="msvalidate.01" content="{{ setting('bing_verification') }}">@endif
<script type="application/ld+json">{!! json_encode($seo->jsonLd(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
