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
    <p class="lead anim a3">Informations relatives à l'éditeur et à l'hébergement du site.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
@php
    $n = 0;                                          // les articles se renumérotent si l'hébergeur n'est pas renseigné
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
    ]);
@endphp
<section class="section"><div class="container"><div class="legal prose">
<h2>{{ ++$n }}. Éditeur du site</h2>
<p>Le site accessible à l'adresse {{ rtrim(config('app.url'), '/') }} (ci-après « le Site ») est édité par <strong>{{ $nom }}</strong>@if($forme), {{ $forme }}@endif{{ $capital ? ' au capital de ' . $capital : '' }}.</p>
<dl class="legal-id">@foreach($editeur as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
@if(setting('host_info'))
<h2>{{ ++$n }}. Hébergement</h2>
<p>Le Site est hébergé par {{ rtrim(setting('host_info'), '. ') }}.</p>
@endif
<h2>{{ ++$n }}. Propriété intellectuelle</h2>
<p>La structure du Site et ses contenus, notamment les textes, visuels, vidéos, logos, marques et éléments graphiques, sont protégés par la législation relative à la propriété intellectuelle, en particulier la loi n° 2016-555 du 26 juillet 2016 relative au droit d'auteur et aux droits voisins.</p>
<p>Sauf mention contraire, ils sont la propriété exclusive de {{ $nom }} ou font l'objet d'une autorisation d'utilisation. Les contenus appartenant à des tiers demeurent la propriété de leurs titulaires respectifs.</p>
<p>Toute reproduction, représentation, adaptation ou diffusion, totale ou partielle, par quelque procédé que ce soit, est interdite sans l'autorisation écrite préalable de {{ $nom }}, sous réserve des exceptions prévues par la loi.</p>
<h2>{{ ++$n }}. Crédits</h2>
<p>Conception et réalisation : {{ $nom }}. Lorsqu'un crédit photographique est requis, il est indiqué à proximité du visuel ou dans l'article concerné.</p>
<h2>{{ ++$n }}. Confidentialité des références</h2>
<p>Pour des raisons de confidentialité, {{ $nom }} ne publie sur le Site ni le nom ni le logo de ses clients.</p>
<h2>{{ ++$n }}. Protection des données à caractère personnel</h2>
<p>{{ $nom }} traite les données collectées sur le Site conformément à la loi n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel.</p>
<p>Toute personne concernée dispose d'un droit d'accès, de rectification, d'opposition et de suppression de ses données. Elle peut l'exercer en écrivant à <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>. Elle peut également saisir l'Autorité de régulation des télécommunications/TIC de Côte d'Ivoire (ARTCI).</p>
<p>Les traitements réalisés, leurs finalités et les durées de conservation sont détaillés dans la <a href="{{ route('confidentialite') }}">Politique de confidentialité</a>.</p>
<h2>{{ ++$n }}. Responsabilité</h2>
<p>{{ $nom }} s'efforce d'assurer l'exactitude et la mise à jour des informations publiées, sans pouvoir en garantir l'exhaustivité ni l'absence d'erreur. Ces informations sont fournies à titre indicatif et ne constituent pas un engagement contractuel.</p>
<p>Dans les limites prévues par la loi, {{ $nom }} ne saurait être tenue responsable des dommages résultant de l'utilisation du Site, de son indisponibilité ou d'une interruption de service.</p>
<h2>{{ ++$n }}. Liens hypertextes</h2>
<p>Le Site peut contenir des liens vers des sites tiers. {{ $nom }} n'exerce aucun contrôle sur leur contenu et décline toute responsabilité à leur égard.</p>
<h2>{{ ++$n }}. Traduction</h2>
<p>La version anglaise est produite par un service de traduction automatique et fournie à titre d'information. En cas de divergence, seule la version française fait foi.</p>
<h2>{{ ++$n }}. Droit applicable et juridiction compétente</h2>
<p>Les présentes mentions légales sont régies par le droit ivoirien. À défaut de résolution amiable, tout litige relève des tribunaux compétents d'Abidjan, sous réserve des dispositions impératives applicables.</p>
<p class="mt-5"><em>Dernière mise à jour : 28 décembre 2026</em></p>
</div></div></section>
@endsection
