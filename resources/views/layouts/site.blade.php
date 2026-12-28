@php
    /** @var \App\Support\Seo\SeoMeta $seo */
    $seo = $seo ?? \App\Support\Seo\SeoMeta::make(setting('site_name', 'BOMOKO'), setting('site_description'));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@include('partials.seo')
<meta name="theme-color" content="#3A2218">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
<link rel="alternate" type="application/rss+xml" title="Analyses BOMOKO" href="{{ route('feed') }}">
<link rel="preload" href="{{ asset('assets/fonts/montserrat-var.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/sourcesans3-var.woff2') }}" as="font" type="font/woff2" crossorigin>
{{-- Bootstrap et icônes réduits aux classes utilisées (outils/styles-allegees.sh) ; fichiers complets dans public/vendor pour le tableau de bord --}}
<link href="{{ asset('assets/css/vendor.min.css') }}?v={{ filemtime(public_path('assets/css/vendor.min.css')) }}" rel="stylesheet">
<link href="{{ asset('assets/css/bomoko.min.css') }}?v={{ filemtime(public_path('assets/css/bomoko.min.css')) }}" rel="stylesheet">
<link href="{{ asset('assets/css/bomoko-app.css') }}?v={{ filemtime(public_path('assets/css/bomoko-app.css')) }}" rel="stylesheet">
<noscript><style>.rv,.hs .anim{opacity:1!important;transform:none!important}</style></noscript>
@stack('head')
{!! setting('head_scripts') !!}
</head>
<body>
@yield('body_start')
@include('partials.navbar')
@yield('hero')
<main id="main"@hasSection('spy') data-spy @endif>
@yield('content')
</main>
@unless(View::hasSection('no_footer'))
@include('partials.footer')
@endunless
@include('partials.contact-modal')
@if(has_whatsapp())<a class="wa-float" id="waFloat" href="{{ whatsapp_url() }}" target="_blank" rel="noopener" aria-label="Nous écrire sur WhatsApp"><i class="bi bi-whatsapp"></i><span class="tip">Une question ? Écrivez-nous</span></a>@endif
<button id="toTop" aria-label="Retour en haut de page"><i class="bi bi-arrow-up"></i></button>
@include('partials.cookies')
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ asset('assets/js/bomoko.js') }}?v={{ filemtime(public_path('assets/js/bomoko.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
