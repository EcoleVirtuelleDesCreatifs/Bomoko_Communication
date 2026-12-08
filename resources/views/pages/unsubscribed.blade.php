@extends('layouts.site')
@section('hero')
@include('partials.hero', ['kind' => 'page compact', 'slides' => [['img' => 'unsplash:1573164574308-edcb95e8b261', 'alt' => '', 'kicker' => 'Newsletter', 'title' => 'Désinscription confirmée', 'lead' => 'Votre adresse a été retirée de notre liste. Vous ne recevrez plus la newsletter.']], 'crumbs' => [['Newsletter', null]]])
@endsection
@section('content')
<section class="section"><div class="container text-center"><p class="sub">Une erreur ? Vous pouvez vous réinscrire à tout moment depuis le pied de page.</p><a href="{{ route('analyses.index') }}" class="btn btn-brun mt-3">Lire nos analyses</a></div></section>
@endsection
