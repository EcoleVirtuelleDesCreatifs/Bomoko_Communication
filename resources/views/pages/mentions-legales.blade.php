@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Informations légales – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Mentions légales</li></ol></nav></div></div>
  <div id="hs11" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="{{ asset('assets/img/photos/1599474462637-eeedfe72b12f-1400.webp') }}" srcset="{{ asset('assets/img/photos/1599474462637-eeedfe72b12f-800.webp') }} 800w, {{ asset('assets/img/photos/1599474462637-eeedfe72b12f-1400.webp') }} 1400w, {{ asset('assets/img/photos/1599474462637-eeedfe72b12f-2000.webp') }} 2000w" sizes="100vw" alt="Immeubles d'affaires en plein jour" fetchpriority="high" decoding="sync"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Informations légales</span>
    <h1 class="anim a2">Mentions légales</h1>
    <p class="lead anim a3">Identité de l'éditeur, conditions d'utilisation du site et droit applicable.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
@php
    $nom = setting('site_name', 'BOMOKO');
    $forme = setting('legal_form') === 'SAS' ? 'société par actions simplifiée (SAS)' : setting('legal_form');
    $capital = setting('capital') ? setting('capital') . (preg_match('/[a-z]\s*$/i', setting('capital')) ? '' : ' FCFA') : null;
    $editeur = array_filter([
        'Siège social' => setting('legal_address') ? setting('legal_address') . ", Côte d'Ivoire" : null,
        'Bureaux' => setting('address') . ', ' . setting('city'),
        'RCCM' => setting('rccm'),
        'Identifiant unique (IDU)' => setting('idu'),
        'Compte contribuable' => setting('ncc'),
        'Téléphone' => has_phone() ? setting('phone_display') : null,
        'E-mail' => setting('email'),
        'Directeur de la publication' => setting('publication_director'),
        'Hébergeur' => setting('host_info'),
    ]);
@endphp
<section class="section"><div class="container"><div class="legal prose">
<h2 id="editeur">1. Éditeur et hébergement du site</h2>
<p>Le site accessible à l'adresse {{ rtrim(config('app.url'), '/') }} (ci-après « le Site ») est édité par <strong>{{ $nom }}</strong>@if($forme), {{ $forme }}@endif{{ $capital ? ' au capital de ' . $capital : '' }}.</p>
<dl class="legal-id">@foreach($editeur as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
<h2 id="propriete-intellectuelle">2. Propriété intellectuelle</h2>
<p>La structure du Site et ses contenus, notamment les textes, visuels, vidéos, logos, marques et éléments graphiques, sont protégés par la législation relative à la propriété intellectuelle, en particulier la loi n° 2016-555 du 26 juillet 2016 relative au droit d'auteur et aux droits voisins.</p>
<p>Sauf mention contraire, ils sont la propriété exclusive de {{ $nom }} ou font l'objet d'une autorisation d'utilisation. Les contenus appartenant à des tiers demeurent la propriété de leurs titulaires respectifs et restent soumis à leurs propres conditions d'utilisation.</p>
<p>Toute reproduction, représentation, adaptation ou diffusion, totale ou partielle, par quelque procédé que ce soit, est interdite sans l'autorisation écrite préalable de {{ $nom }}, sous réserve des exceptions prévues par la loi.</p>
<p>Conception et réalisation du Site : {{ $nom }}.</p>
<h2 id="donnees-personnelles">3. Protection des données à caractère personnel</h2>
<p>Les données collectées sur le Site sont soumises à la loi n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel. La <a href="{{ route('confidentialite') }}">Politique de confidentialité</a> précise les données traitées, leurs finalités, leur durée de conservation et la manière d'exercer vos droits.</p>
<h2 id="responsabilite">4. Responsabilité</h2>
<p>{{ $nom }} s'efforce d'assurer l'exactitude et la mise à jour des informations publiées, sans pouvoir en garantir l'exhaustivité ni l'absence d'erreur. Ces informations sont fournies à titre indicatif et ne constituent pas un engagement contractuel.</p>
<p>Dans les limites prévues par la loi, {{ $nom }} ne saurait être tenue responsable des dommages résultant de l'utilisation du Site, de son indisponibilité ou d'une interruption de service.</p>
<h2 id="liens">5. Liens hypertextes</h2>
<p>Le Site peut contenir des liens vers des sites édités par des tiers. {{ $nom }} n'en contrôle pas le contenu et ne peut en être tenue responsable, dans les limites prévues par la loi. Tout lien inapproprié peut être signalé à <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>.</p>
<h2 id="traduction">6. Traduction</h2>
<p>La version anglaise du Site est une traduction fournie à titre d'information. En cas de divergence, seule la version française fait foi.</p>
<h2 id="droit-applicable">7. Droit applicable et juridiction compétente</h2>
<p>Les présentes mentions légales sont régies par le droit ivoirien. À défaut de résolution amiable, tout litige relève des tribunaux compétents d'Abidjan, sous réserve des dispositions impératives applicables.</p>
<p class="mt-5"><em>Dernière mise à jour : {{ date_fr(\App\Models\Setting::legalUpdatedAt()) }}</em></p>
</div></div></section>
@endsection
