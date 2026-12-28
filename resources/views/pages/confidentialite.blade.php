@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Informations légales – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Politique de confidentialité</li></ol></nav></div></div>
  <div id="hs12" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="{{ asset('assets/img/photos/1573164574308-edcb95e8b261-1400.webp') }}" srcset="{{ asset('assets/img/photos/1573164574308-edcb95e8b261-800.webp') }} 800w, {{ asset('assets/img/photos/1573164574308-edcb95e8b261-1400.webp') }} 1400w, {{ asset('assets/img/photos/1573164574308-edcb95e8b261-2000.webp') }} 2000w" sizes="100vw" alt="Professionnelle rédigeant sur ordinateur" fetchpriority="high" decoding="sync"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Informations légales</span>
    <h1 class="anim a2">Politique de confidentialité</h1>
    <p class="lead anim a3">Formulaires, newsletter, statistiques et cookies : ce que nous collectons, pourquoi et pour combien de temps.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
@php
    $nom = setting('site_name', 'BOMOKO');
    $ga = (bool) setting('ga4_id');
    $ans = \App\Models\ContactMessage::RETENTION_YEARS;
    $mois = \App\Models\PageView::RETENTION_MONTHS;
@endphp
<section class="section"><div class="container"><div class="legal prose">
<p>La présente politique explique comment {{ $nom }} traite les données à caractère personnel collectées sur son site, dans le cadre de la loi n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel.</p>
<h2 id="responsable">1. Responsable du traitement</h2>
<p>Le responsable du traitement est {{ $nom }}, dont les bureaux sont situés {{ setting('address') }}, {{ setting('city') }}. Son identité complète figure dans les <a href="{{ route('mentions-legales') }}">mentions légales</a>. Contact : <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>.@if(setting('artci_ref')) Référence auprès de l'ARTCI : {{ setting('artci_ref') }}.@endif</p>
<h2 id="donnees">2. Données collectées et finalités</h2>
<ul>
<li><strong>Formulaire de projet</strong> : nom, e-mail, message et, si vous les indiquez, téléphone, structure, type de structure, expertise recherchée et échéance. Ces données servent à étudier votre demande et à y répondre.</li>
<li><strong>Demande de rendez-vous</strong> : nom, e-mail, jour, heure et lieu souhaités, ainsi que le sujet si vous l'indiquez. Ces données servent à organiser l'entretien et à le confirmer.</li>
<li><strong>Newsletter</strong> : adresse e-mail, date et emplacement de l'inscription. Ces données servent à vous adresser la newsletter.</li>
<li><strong>Statistiques internes</strong> : page consultée, site d'origine, type d'appareil et empreinte technique renouvelée chaque jour, calculée à partir de l'adresse IP et du navigateur. L'adresse IP n'est pas enregistrée dans ces statistiques, qui n'utilisent aucun cookie. Elles servent à mesurer la fréquentation et à améliorer le site.</li>
@if($ga)<li><strong>Google Analytics 4</strong> : données de navigation, uniquement si vous l'acceptez. Elles servent à mesurer l'audience.</li>@endif
<li><strong>Données techniques</strong> : adresse IP et type de navigateur, associés à la session de navigation. Ils servent au fonctionnement et à la sécurité du site.</li>
</ul>
<p>La page depuis laquelle un formulaire est envoyé est également enregistrée. Les champs marqués d'un astérisque sont nécessaires pour traiter votre demande ; les autres sont facultatifs.</p>
<h2 id="base">3. Fondement du traitement</h2>
<p>Vos demandes, vos rendez-vous et votre inscription à la newsletter sont traités avec votre accord, que vous pouvez retirer à tout moment.@if($ga) Google Analytics n'est activé qu'après votre consentement.@endif Les données techniques et les statistiques internes répondent aux besoins de fonctionnement, de sécurité et d'amélioration du site.</p>
<h2 id="conservation">4. Durée de conservation</h2>
<ul>
<li><strong>Demandes de projet et de rendez-vous</strong> : {{ $ans }} ans après la dernière mise à jour de votre dossier, puis suppression automatique.</li>
<li><strong>Newsletter</strong> : jusqu'à votre désinscription. Votre adresse est ensuite conservée dans une liste d'opposition, dans le seul but de ne plus vous écrire. Vous pouvez en demander la suppression.</li>
<li><strong>Statistiques internes</strong> : {{ $mois }} mois, puis suppression automatique.</li>
@if($ga)<li><strong>Cookies Google Analytics</strong> : 13 mois au plus.</li>@endif
<li><strong>Données de session</strong> : la session expire après {{ (int) round(config('session.lifetime') / 60) }} heures d'inactivité ; ses données sont ensuite effacées lors des nettoyages automatiques.</li>
</ul>
<h2 id="destinataires">5. Destinataires</h2>
<p>Vos données sont destinées aux personnes habilitées de {{ $nom }}. Elles ne sont ni vendues ni louées. Elles peuvent être traitées par des prestataires techniques, pour l'hébergement du site et la messagerie électronique, dans la limite de leur mission.</p>
<h2 id="transferts">6. Transferts hors de l'espace CEDEAO</h2>
<p>Certains prestataires d'hébergement, de messagerie ou de services en ligne peuvent être établis hors de l'espace CEDEAO, notamment en Europe ou aux États-Unis. Ces transferts sont soumis aux conditions prévues par la loi n° 2013-450. Vous pouvez demander des précisions à l'adresse indiquée à l'article 1.</p>
<h2 id="services-tiers">7. Services de tiers</h2>
<p>Certaines fonctions font appel à des services externes, qui reçoivent alors votre adresse IP et des données techniques et appliquent leurs propres règles de confidentialité :</p>
<ul>
<li><strong>Carte de la page Contact</strong> : fournie par OpenStreetMap et chargée lorsque vous vous en approchez en faisant défiler la page.</li>
<li><strong>Vidéos</strong> : lorsqu'une analyse contient une vidéo YouTube ou Vimeo, celle-ci est fournie par la plateforme concernée.</li>
</ul>
<h2 id="cookies">8. Cookies</h2>
<p>Le site dépose deux cookies strictement nécessaires : l'un pour la session, l'autre pour la sécurité des formulaires. Ils expirent après {{ (int) round(config('session.lifetime') / 60) }} heures et ne servent pas à vous suivre.</p>
@if($ga)<p>Les cookies de Google Analytics ne sont déposés qu'après votre accord. Vous pouvez modifier votre choix à tout moment avec le lien « Cookies » en bas de chaque page.</p>@else<p>Le site n'utilise actuellement aucun cookie publicitaire ni cookie de mesure d'audience.</p>@endif
<h2 id="securite">9. Sécurité</h2>
<p>{{ $nom }} met en œuvre des mesures destinées à protéger vos données, notamment une connexion chiffrée au site et un accès au tableau de bord réservé aux personnes autorisées.</p>
<h2 id="droits">10. Vos droits</h2>
<p>Vous disposez d'un droit d'accès, de rectification, d'opposition et de suppression de vos données. Pour l'exercer, écrivez à <a href="mailto:{{ setting('email') }}?subject={{ rawurlencode('Exercice de mes droits sur mes données') }}">{{ setting('email') }}</a> en précisant votre demande. Une preuve d'identité peut vous être demandée en cas de doute raisonnable.</p>
<p>Pour ne plus recevoir la newsletter, utilisez le lien de désinscription présent dans chaque envoi.</p>
<p>Vous pouvez également saisir l'Autorité de régulation des télécommunications/TIC de Côte d'Ivoire (ARTCI), chargée de la protection des données à caractère personnel.</p>
<h2 id="modifications">11. Modification de la politique</h2>
<p>Cette politique peut évoluer avec le site ou la réglementation. La version applicable est celle publiée sur cette page. En cas de divergence avec la version anglaise, la version française fait foi.</p>
<p class="mt-5"><em>Dernière mise à jour : {{ date_fr(\App\Models\Setting::legalUpdatedAt()) }}</em></p>
</div></div></section>
@endsection
