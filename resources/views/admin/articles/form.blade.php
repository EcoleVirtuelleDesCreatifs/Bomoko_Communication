@extends('admin.layout')
@section('title', $article->exists ? 'Modifier l\'analyse' : 'Nouvelle analyse')
@section('actions')
  @if($article->exists)
    <a href="{{ $article->url() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="bi bi-eye me-1"></i>{{ $article->isLive() ? 'Voir' : 'Aperçu' }}</a>
    <form method="post" action="{{ route('admin.articles.duplicate', $article) }}">@csrf<button class="btn btn-sm btn-light"><i class="bi bi-copy me-1"></i>Dupliquer</button></form>
  @endif
@endsection
@section('content')
<form method="post" enctype="multipart/form-data" data-guard action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
  @csrf @if($article->exists) @method('PUT') @endif
  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card-a mb-3">
        <x-admin.input name="title" label="Titre" :value="$article->title" required class="form-control form-control-lg fw-semibold" />
        <x-admin.input name="subtitle" label="Chapeau (sous le titre, dans l'en-tête)" :value="$article->subtitle" />
        <div class="row">
          <div class="col-md-7"><x-admin.input name="slug" label="Adresse (URL)" :value="$article->slug" help="Minuscules et tirets. Laisser vide pour la générer depuis le titre. <strong>Évitez de la changer après publication</strong> (ou créez une redirection)." /></div>
          <div class="col-md-5"><x-admin.select name="category_id" label="Rubrique" :options="$categories->pluck('name', 'id')" :value="$article->category_id" empty="— Aucune —" /></div>
        </div>
        <x-admin.textarea name="excerpt" label="Résumé (cartes et réseaux sociaux)" :value="$article->excerpt" rows="2" counter="120-160" />
      </div>
      <div class="mb-1 d-flex justify-content-between align-items-end"><span class="form-label mb-1" id="l-content">Contenu</span><span class="small text-muted" id="seoWords"></span></div>
      <div class="editor-wrap mb-3" data-upload="{{ route('admin.media.upload') }}">
        <div class="editor-bar" role="toolbar" aria-label="Mise en forme">
          <button type="button" data-cmd="p" title="Paragraphe" aria-label="Paragraphe"><i class="bi bi-paragraph"></i></button>
          <button type="button" data-cmd="h2" title="Intertitre H2" aria-label="Intertitre H2"><b>H2</b></button>
          <button type="button" data-cmd="h3" title="Sous-intertitre H3" aria-label="Sous-intertitre H3"><b>H3</b></button>
          <span class="sep"></span>
          <button type="button" data-cmd="bold" title="Gras" aria-label="Gras"><i class="bi bi-type-bold"></i></button>
          <button type="button" data-cmd="italic" title="Italique" aria-label="Italique"><i class="bi bi-type-italic"></i></button>
          <button type="button" data-cmd="link" title="Lien" aria-label="Lien"><i class="bi bi-link-45deg"></i></button>
          <button type="button" data-cmd="unlink" title="Retirer le lien" aria-label="Retirer le lien"><i class="bi bi-link"></i></button>
          <span class="sep"></span>
          <button type="button" data-cmd="insertUnorderedList" title="Liste à puces" aria-label="Liste à puces"><i class="bi bi-list-ul"></i></button>
          <button type="button" data-cmd="insertOrderedList" title="Liste numérotée" aria-label="Liste numérotée"><i class="bi bi-list-ol"></i></button>
          <button type="button" data-cmd="blockquote" title="Citation mise en avant" aria-label="Citation mise en avant"><i class="bi bi-quote"></i></button>
          <button type="button" data-cmd="callout" title="Encadré « À retenir »" aria-label="Encadré « À retenir »"><i class="bi bi-lightbulb"></i></button>
          <button type="button" data-cmd="insertHorizontalRule" title="Séparateur" aria-label="Séparateur"><i class="bi bi-hr"></i></button>
          <span class="sep"></span>
          <button type="button" data-cmd="image" title="Insérer une image" aria-label="Insérer une image"><i class="bi bi-image"></i></button>
          <button type="button" data-cmd="video" title="Insérer une vidéo YouTube / Vimeo" aria-label="Insérer une vidéo YouTube / Vimeo"><i class="bi bi-play-btn"></i></button>
          <span class="sep"></span>
          <button type="button" data-cmd="undo" title="Annuler" aria-label="Annuler"><i class="bi bi-arrow-counterclockwise"></i></button>
          <button type="button" data-cmd="redo" title="Rétablir" aria-label="Rétablir"><i class="bi bi-arrow-clockwise"></i></button>
          <button type="button" data-cmd="removeFormat" title="Effacer la mise en forme" aria-label="Effacer la mise en forme"><i class="bi bi-eraser"></i></button>
          <button type="button" data-cmd="html" class="ms-auto" title="Code HTML" aria-label="Code HTML"><i class="bi bi-code-slash"></i></button>
        </div>
        <div class="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="l-content" data-placeholder="Commencez à écrire… Utilisez H2 pour les intertitres : ils forment le sommaire automatique."></div>
        <textarea class="html-src form-control d-none" aria-label="Code HTML" spellcheck="false"></textarea>
        <input type="file" id="editorImage" accept="image/*" class="d-none">
      </div>
      <textarea name="content" id="f-content" class="d-none">{{ old('content', $article->content) }}</textarea>

      <div class="card-a mb-3">
        <h2><i class="bi bi-search"></i>Référencement (SEO)</h2>
        <div class="row">
          <div class="col-md-6"><x-admin.input name="focus_keyword" label="Mot-clé principal" :value="$article->focus_keyword" help="La requête que vous visez sur Google, ex. « communication de crise Abidjan »." /></div>
          <div class="col-md-6"><x-admin.input name="tags" label="Mots-clés secondaires" :value="$article->tags" help="Séparés par des virgules." /></div>
        </div>
        <x-admin.input name="seo_title" label="Titre SEO (balise title)" :value="$article->seo_title" counter="30-60" placeholder="{{ $article->title }}" help="Vide : le titre de l'analyse est utilisé. « | BOMOKO » est ajouté automatiquement." />
        <x-admin.textarea name="seo_description" label="Méta-description" :value="$article->seo_description" rows="2" counter="120-160" help="Vide : le résumé est utilisé." />
        <p class="form-label mb-2">Aperçu dans Google</p>
        <div class="serp mb-3"><div class="u" id="serpU"></div><div class="t" id="serpT"></div><div class="d" id="serpD"></div></div>
        <details><summary class="small fw-semibold">Options avancées</summary>
          <div class="mt-3">
            <x-admin.input name="canonical_url" label="URL canonique" :value="$article->canonical_url" type="url" help="Uniquement si ce texte est d'abord paru ailleurs (republication)." />
            <x-admin.check name="noindex" label="Ne pas indexer cette analyse (noindex)" :checked="$article->noindex" />
          </div>
        </details>
      </div>
    </div>

    <div class="col-xl-4"><div class="side-sticky">
      <div class="card-a mb-3">
        <h2><i class="bi bi-send"></i>Publication</h2>
        <x-admin.select name="status" label="Statut" :options="['draft' => 'Brouillon', 'published' => 'Publiée']" :value="$article->status" />
        <x-admin.input name="published_at" type="datetime-local" label="Date de publication" :value="optional($article->published_at)->format('Y-m-d\TH:i')" help="Une date future programme la publication." />
        <x-admin.input name="author_name" label="Signature" :value="$article->author_name" />
        <x-admin.check name="is_featured" label="Mettre à la une de la page Analyses" :checked="$article->is_featured" />
        <button class="btn btn-brun w-100"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
      </div>
      <div class="card-a mb-3" id="seoLive" data-url="{{ route('admin.articles.analyze') }}" data-site="{{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}" data-suffix=" {{ trim(setting('title_suffix', '| BOMOKO')) }}" data-cover="{{ $article->cover_image ? 1 : '' }}">
        <h2 class="justify-content-between"><span><i class="bi bi-speedometer me-2"></i>Analyse SEO</span><span id="seoScore" class="score score-danger">0</span></h2>
        <ul class="checks" id="seoChecks"></ul>
      </div>
      <div class="card-a">
        <h2><i class="bi bi-image"></i>Image de couverture</h2>
        <img id="coverPrev" src="{{ $article->coverUrl(600) }}" class="img-prev mb-2 {{ $article->cover_image ? '' : 'd-none' }}" alt="">
        <input type="file" name="cover" aria-label="Choisir une image de couverture" class="form-control mb-2" accept="image/*" data-preview="#coverPrev">
        <div class="form-text mb-2">1600 px de large conseillés. Convertie automatiquement en WebP.</div>
        <x-admin.input name="cover_alt" label="Texte alternatif" :value="$article->cover_alt" help="Décrit l'image pour Google Images et l'accessibilité." />
        @if($article->cover_image)<x-admin.check name="remove_cover" label="Retirer l'image" />@endif
        <details><summary class="small">Utiliser une photo Unsplash</summary><x-admin.input name="cover_image_url" label="Identifiant" placeholder="unsplash:1573164574308-edcb95e8b261" help="Format : unsplash:ID-de-la-photo" /></details>
      </div>
    </div></div>
  </div>
</form>
@endsection
