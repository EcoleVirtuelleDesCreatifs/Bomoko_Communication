@extends('layouts.site')

@section('no_footer', '1')

@section('content')
<section class="e404"><div><div class="code">[404]</div><h1 class="h2 mt-3">Cette page n'existe pas (ou plus).</h1>
<p style="color:rgba(255,255,255,.75)">Le site a été entièrement refondu : certaines adresses ont changé.</p>
<div class="d-flex flex-wrap gap-3 justify-content-center mt-4"><a href="{{ route('home') }}" class="btn btn-or">Retour à l'accueil</a><a href="{{ route('contact') }}" class="btn btn-ghost">Nous contacter</a></div></div></section>@endsection
