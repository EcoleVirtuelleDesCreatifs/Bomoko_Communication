<!doctype html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="asset-url" content="{{ rtrim(asset(''), '/') }}">
  <title>{{ $meta['title'] ?? 'Afriquinfos — L’actualité panafricaine, ni totems ni tabous' }}</title>
  <meta name="description" content="{{ $meta['description'] ?? 'Afriquinfos, le média panafricain : politique, économie, sports, société, culture, opinion et l’actualité des six régions d’Afrique.' }}">
  <meta name="robots" content="{{ $meta['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1' }}">
  <link rel="canonical" href="{{ $meta['canonical'] ?? url()->current() }}">
  <meta property="og:site_name" content="Afriquinfos">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
  <meta property="og:title" content="{{ $meta['title'] ?? 'Afriquinfos — L’actualité panafricaine, ni totems ni tabous' }}">
  <meta property="og:description" content="{{ $meta['description'] ?? 'Afriquinfos, le média panafricain : politique, économie, sports, société, culture, opinion et l’actualité des six régions d’Afrique.' }}">
  <meta property="og:url" content="{{ $meta['canonical'] ?? url()->current() }}">
  <meta property="og:image" content="{{ $meta['image'] ?? asset('assets/img/og-default.jpg') }}">
  @if(empty($meta['image']) || (! empty($meta['image_w']) && ! empty($meta['image_h'])))
  {{-- dimensions réelles de l'image déclarée (jamais 1200×630 par défaut pour une autre image) --}}
  <meta property="og:image:width" content="{{ $meta['image_w'] ?? 1200 }}">
  <meta property="og:image:height" content="{{ $meta['image_h'] ?? 630 }}">
  @endif
  <meta property="og:image:alt" content="{{ $meta['image_alt'] ?? 'Afriquinfos — Ni totems, ni tabous. L’actualité panafricaine' }}">
  @foreach(($meta['extra'] ?? []) as $property => $content)
  <meta property="{{ $property }}" content="{{ $content }}">
  @endforeach
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="@AfriquinfosActu">
  <meta name="theme-color" content="#030304">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
  <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
  <link rel="alternate" type="application/rss+xml" title="Afriquinfos" href="{{ url('/rss.xml') }}">
  @if(! empty($meta['prev']))<link rel="prev" href="{{ $meta['prev'] }}">@endif
  @if(! empty($meta['next']))<link rel="next" href="{{ $meta['next'] }}">@endif
  {{-- script en ligne autorisé par empreinte dans la CSP (App\Support\InlineScripts) --}}
  <script>{!! \App\Support\InlineScripts::theme() !!}</script>
  @if(! empty($meta['preload']))
  {{-- image principale (LCP) demandée avant le CSS et le JavaScript --}}
  <link rel="preload" as="image" href="{{ $meta['preload']['src'] }}" @if(! empty($meta['preload']['srcset'])) imagesrcset="{{ $meta['preload']['srcset'] }}" imagesizes="{{ $meta['preload']['sizes'] }}" @endif fetchpriority="high">
  @endif
  {{-- polices, Bootstrap allégé et icônes servis depuis le site (resources/css/site.scss) --}}
  @vite(['resources/css/site.scss'])
  <link href="{{ \App\Support\SiteAssets::url('afriquinfos.css') }}" rel="stylesheet">
  @if(request()->is('admin*'))<link href="{{ \App\Support\SiteAssets::url('admin.css') }}" rel="stylesheet">@endif
  <link href="{{ \App\Support\SiteAssets::url('afriquinfos-print.css') }}" rel="stylesheet" media="print">
  @foreach(($meta['jsonld'] ?? []) as $ld)
  <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  @endforeach
  @vite(['resources/js/app.js'])
  @if(! request()->is('admin*') && ($gaId = \App\Support\InlineScripts::analyticsId()))
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaId) }}"></script>
  <script>{!! \App\Support\InlineScripts::analytics($gaId) !!}</script>
  @endif
  @inertiaHead
</head>
<body>
  @inertia
</body>
</html>
