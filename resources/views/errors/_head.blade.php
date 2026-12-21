{{-- En-tête commun des pages d'erreur : uniquement des ressources du site (la CSP bloque
     Google Fonts et jsDelivr), et rien qui puisse lui-même provoquer une erreur. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32.png') }}">
@php
  $aqSiteCss = rescue(fn () => \Illuminate\Support\Facades\Vite::asset('resources/css/site.scss'), null, false);
  $aqMainCss = rescue(fn () => \App\Support\SiteAssets::url('afriquinfos.css'), asset('assets/css/afriquinfos.css'), false);
@endphp
@if($aqSiteCss)<link rel="stylesheet" href="{{ $aqSiteCss }}">@endif
<link rel="stylesheet" href="{{ $aqMainCss }}">
