<!doctype html>
<html lang="fr" data-theme="light">
<head>
  @include('errors._head')
  <title>Erreur interne — Afriquinfos</title>
  <meta name="robots" content="noindex, nofollow">
</head>
<body class="aq-errbody">
  <main class="aq-errpage">
    <div class="aq-errpage__card">
      <a href="/"><img class="aq-errpage__logo" src="{{ asset('assets/img/logo-afriquinfos-negatif.png') }}" alt="Afriquinfos, retour à l’accueil" height="34"></a>
      <p class="aq-errpage__code" aria-hidden="true">5<span>0</span>0</p>
      <h1>Une erreur est survenue</h1>
      <p class="aq-errpage__lead">L’équipe technique a été prévenue. Réessayez dans quelques instants ou revenez à l’accueil.</p>
      <div class="aq-errpage__links">
        <a class="aq-btn aq-btn--primary" href="/">Retour à l’accueil</a>
        <a class="aq-btn aq-btn--ink" href="/contact">Nous signaler le problème</a>
      </div>
    </div>
  </main>
</body>
</html>
