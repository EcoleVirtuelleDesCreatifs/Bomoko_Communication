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
    <p class="lead anim a3">Formulaire, newsletter et cookies : ce que nous collectons et pourquoi.</p>
    
    
  </div></div>
</div></div>
  </div>
  
</header>
@endsection

@section('content')
<section class="section"><div class="container"><div class="legal prose">
<h2>Responsable du traitement</h2><p>BOMOKO, {{ setting('address') }}, Abidjan — contact : {{ setting('email') }}</p>
<h2>Données collectées</h2><ul><li><strong>Formulaire de contact</strong> : nom, structure, e-mail, téléphone, type de structure, budget indicatif, échéance, message et page d'envoi. Votre adresse IP n'est pas enregistrée avec votre demande.</li><li><strong>Newsletter</strong> : adresse e-mail.</li><li><strong>Statistiques internes</strong> : page consultée, site d'origine et type d'appareil, sans cookie ; l'adresse IP n'est jamais conservée en clair (empreinte anonyme renouvelée chaque jour).</li><li><strong>Mesure d'audience</strong> : données de navigation anonymisées (Google Analytics 4), après votre consentement.</li></ul>
<h2>Finalités</h2><p>Répondre à vos demandes, vous adresser notre newsletter si vous y êtes inscrit·e, et mesurer la fréquentation du site pour l'améliorer.</p>
<h2>Traduction automatique</h2><p>Le bouton « EN » ouvre une version du site traduite par Google Traduction. Cette version est affichée par Google, selon ses propres règles de confidentialité. En cas d'écart, la version française fait foi.</p>
<h2>Durée de conservation</h2><p>Demandes de contact : 3 ans après le dernier échange, puis suppression automatique. Newsletter : jusqu'à votre désinscription. Mesure d'audience : 13 mois.</p>
<h2>Destinataires</h2><p>Vos données sont destinées à l'équipe BOMOKO et ne sont jamais vendues. Elles peuvent être traitées par nos prestataires techniques (hébergement, envoi d'e-mails).</p>
<h2>Vos droits</h2><p>Vous disposez d'un droit d'accès, de rectification, d'opposition et de suppression de vos données. Pour l'exercer : {{ setting('email') }}.</p>
<h2>Cookies</h2><p>Les cookies de mesure d'audience ne sont déposés qu'après votre accord. Vous pouvez modifier votre choix à tout moment via le lien « Cookies » en bas de chaque page. Chaque e-mail de la newsletter contient un lien de désinscription.</p>
</div></div></section>@endsection
