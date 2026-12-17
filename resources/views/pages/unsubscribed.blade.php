@extends('layouts.site')
@section('hero')
@include('partials.hero', ['kind' => 'page compact', 'slides' => [['img' => 'unsplash:1573164574308-edcb95e8b261', 'alt' => '', 'kicker' => 'Newsletter', 'title' => $done ? 'Désinscription confirmée' : 'Se désinscrire', 'lead' => $done ? 'Votre adresse a été retirée de notre liste. Vous ne recevrez plus la newsletter.' : 'Vous ne souhaitez plus recevoir la newsletter de BOMOKO ?']], 'crumbs' => [['Newsletter', null]]])
@endsection
@section('content')
<section class="section"><div class="container text-center">@if(!$done)<form method="post" action="{{ route('newsletter.unsubscribe.confirm', $token) }}">@csrf<button class="btn btn-brun">Confirmer ma désinscription</button></form>@else<p class="sub">Une erreur ? Vous pouvez vous réinscrire à tout moment depuis le pied de page.</p><a href="{{ route('analyses.index') }}" class="btn btn-brun mt-3">Lire nos analyses</a>@endif</div></section>
@endsection
