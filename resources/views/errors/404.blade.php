{{-- Secours : la page 404 normale est la page Inertia « Erreur » (FrontController::notFound). --}}
<!doctype html>
<html lang="fr" data-theme="light">
<head>
  @include('errors._head')
  <title>Page introuvable — Afriquinfos</title>
  <meta name="robots" content="noindex, follow">
</head>
<body class="aq-errbody">
  <main class="aq-errpage">
    <div class="aq-errpage__card">
      <a href="/"><img class="aq-errpage__logo" src="{{ asset('assets/img/logo-afriquinfos-negatif.png') }}" alt="Afriquinfos, retour à l’accueil" height="34"></a>
      <p class="aq-errpage__code" aria-hidden="true">4<span>0</span>4</p>
      <h1>Cette page est introuvable</h1>
      <p class="aq-errpage__lead">L’adresse demandée n’existe pas ou plus : l’article a peut-être été déplacé.</p>
      <form class="aq-errpage__search" action="/recherche" method="get" role="search">
        <label class="visually-hidden" for="q404">Rechercher</label>
        <input id="q404" class="ad-input" type="search" name="q" placeholder="Rechercher un article, un pays…">
        <button class="aq-btn aq-btn--primary" type="submit">Rechercher</button>
      </form>
      <div class="aq-errpage__links">
        <a class="aq-btn aq-btn--ink" href="/">Retour à l’accueil</a>
      </div>
      <nav class="aq-errpage__nav" aria-label="Accès rapide">
        <a href="/rubrique/politique">Politique</a><a href="/rubrique/economie">Économie</a><a href="/rubrique/sports">Sports</a><a href="/rubrique/societe">Société</a><a href="/afriques">Les Afriques</a><a href="/portraits">Portraits</a><a href="/agendas">Agendas</a>
      </nav>
    </div>
  </main>
</body>
</html>
