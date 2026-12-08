@extends('layouts.site')

@section('hero')
<header class="hs page compact" aria-roledescription="carrousel" aria-label="Informations légales – diaporama">
  <div class="crumbs-wrap"><div class="container"><nav aria-label="Fil d'Ariane"><ol class="crumbs"><li><a href="{{ route('home') }}">Accueil</a></li><li aria-current="page">Politique de confidentialité</li></ol></nav></div></div>
  <div id="hs12" class="carousel slide carousel-fade" data-bs-interval="7000">
    <div class="carousel-inner"><div class="carousel-item active" role="group" aria-roledescription="diapositive" aria-label="1 sur 1">
  <div class="hs-media"><img src="https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=1400&q=70" srcset="https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=800&q=70 800w, https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=1400&q=70 1400w, https://images.unsplash.com/photo-1573164574308-edcb95e8b261?auto=format&fit=crop&w=2000&q=70 2000w" sizes="100vw" alt="Professionnelle rédigeant sur ordinateur" fetchpriority="high" decoding="async"></div>
  <div class="container hs-caption"><div class="inner">
    <span class="kicker anim">Informations légales</span>
    <h1 class="anim a2">Politique de confidentialité</h1>
    <p class="lead anim a3">Formulaire, newsletter et cookies : ce que nous collectons et pourquoi.</p>
    
    
  </div></div>
</div></div>
  </div>
  
  <span class="hs-credit">Photos d'illustration : <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
</header>
@endsection

@section('content')
<section class="section"><div class="container"><div class="legal prose">
<div class="callout">Texte de base à faire valider par un juriste, au regard de la loi ivoirienne n° 2013-450 relative à la protection des données à caractère personnel et des exigences de l'ARTCI.</div>
<h2>Responsable du traitement</h2><p>BOMOKO, {{ setting('address') }}, Abidjan — contact : {{ setting('email') }}</p>
<h2>Données collectées</h2><ul><li><strong>Formulaire de contact</strong> : nom, structure, e-mail, téléphone, type de structure, budget indicatif, échéance, message.</li><li><strong>Newsletter</strong> : adresse e-mail.</li><li><strong>Statistiques internes</strong> : page consultée, site d'origine et type d'appareil, sans cookie ; l'adresse IP n'est jamais conservée en clair (empreinte anonyme renouvelée chaque jour).</li><li><strong>Mesure d'audience</strong> : données de navigation anonymisées (Google Analytics 4), après votre consentement.</li></ul>
<h2>Finalités</h2><p>Répondre à vos demandes, vous adresser notre newsletter si vous y êtes inscrit·e, et mesurer la fréquentation du site pour l'améliorer.</p>
<h2>Durée de conservation</h2><p>Demandes de contact : 3 ans après le dernier échange. Newsletter : jusqu'à votre désinscription. Mesure d'audience : 13 mois.</p>
<h2>Destinataires</h2><p>Vos données sont destinées à l'équipe BOMOKO et ne sont jamais vendues. Elles peuvent être traitées par nos prestataires techniques (<span class="todo">[hébergeur, outil d'e-mailing]</span>).</p>
<h2>Vos droits</h2><p>Vous disposez d'un droit d'accès, de rectification, d'opposition et de suppression de vos données. Pour l'exercer : {{ setting('email') }}.</p>
<h2>Cookies</h2><p>Les cookies de mesure d'audience ne sont déposés qu'après votre accord. Vous pouvez modifier votre choix à tout moment via le lien « Cookies » en bas de chaque page. Chaque e-mail de la newsletter contient un lien de désinscription.</p>
</div></div></section>@endsection
