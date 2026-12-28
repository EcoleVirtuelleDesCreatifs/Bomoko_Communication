@php $p = $prefix; $inline = $inline ?? false; @endphp
<form class="q-form" id="{{ $p }}Form" method="post" action="{{ route('contact.store') }}" data-endpoint="{{ route('contact.store') }}" novalidate>
  @csrf
  <input type="hidden" name="shown_at" value="{{ encrypt(time()) }}">
  <input type="hidden" name="source_url" value="{{ url()->current() }}">
  <div class="hp" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="step-dots" aria-hidden="true"><span class="on"></span><span></span><span></span></div>
  <fieldset class="form-step on" data-step="1">
    <legend class="form-label fs-6 mb-3">1 · Vous êtes…</legend>
    <div class="row g-2">
      @foreach(\App\Models\ContactMessage::STRUCTURES as $val => $lab)
      <div class="col-6"><label class="choice"><input type="radio" name="structure_type" value="{{ $val }}" @if($loop->first) required @endif>{{ $lab }}</label></div>
      @endforeach
    </div>
    <label class="form-label mt-4" for="{{ $p }}-exp">Expertise recherchée</label>
    <select class="form-select" id="{{ $p }}-exp" name="expertise">@foreach(\App\Http\Controllers\Site\PageController::EXPERTISES as $slug => [, , $exp])<option value="{{ $exp }}">{{ $exp }}{{ $slug === 'communication-a-impact' ? ' (dont communication de crise)' : '' }}</option>@endforeach<option>Je ne sais pas encore</option></select>
  </fieldset>
  <fieldset class="form-step" data-step="2">
    <legend class="form-label fs-6 mb-3">2 · Votre projet</legend>
    <div class="row g-3"><div class="col-sm-6"><label class="form-label" for="{{ $p }}-budget">Budget indicatif</label>
    <select class="form-select" id="{{ $p }}-budget" name="budget"><option>À définir</option><option>&lt; 5 M FCFA</option><option>5 – 20 M FCFA</option><option>20 – 50 M FCFA</option><option>&gt; 50 M FCFA</option></select></div>
    <div class="col-sm-6"><label class="form-label" for="{{ $p }}-delai">Échéance</label>
    <select class="form-select" id="{{ $p }}-delai" name="deadline"><option>Urgent (moins d'un mois)</option><option>1 à 3 mois</option><option>Plus de 3 mois</option></select></div>
    <div class="col-12"><label class="form-label" for="{{ $p }}-msg">Décrivez votre besoin *</label>
    <textarea class="form-control" id="{{ $p }}-msg" name="message" rows="{{ $inline ? 5 : 3 }}" maxlength="5000" required></textarea><div class="invalid-feedback">Quelques mots suffisent.</div></div></div>
  </fieldset>
  <fieldset class="form-step" data-step="3">
    <legend class="form-label fs-6 mb-3">3 · Vos coordonnées</legend>
    <div class="row g-3">
      <div class="col-sm-6"><label class="form-label" for="{{ $p }}-nom">Nom *</label><input class="form-control" id="{{ $p }}-nom" name="name" autocomplete="name" maxlength="120" required></div>
      <div class="col-sm-6"><label class="form-label" for="{{ $p }}-org">Structure</label><input class="form-control" id="{{ $p }}-org" name="organization" autocomplete="organization" maxlength="160"></div>
      <div class="col-sm-6"><label class="form-label" for="{{ $p }}-mail">E-mail *</label><input type="email" class="form-control" id="{{ $p }}-mail" name="email" autocomplete="email" maxlength="160" required></div>
      <div class="col-sm-6"><label class="form-label" for="{{ $p }}-tel">Téléphone / WhatsApp</label><input type="tel" class="form-control" id="{{ $p }}-tel" name="phone" autocomplete="tel" maxlength="40"></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="{{ $p }}-rgpd" name="consent" value="1" required><label class="form-check-label small" for="{{ $p }}-rgpd">J'accepte d'être recontacté·e (voir la <a href="{{ route('confidentialite') }}">politique de confidentialité</a>).</label></div></div>
      <div class="col-12"><div class="q-error alert alert-danger small py-2 mb-0 d-none" role="alert"></div></div>
    </div>
  </fieldset>
  <div class="form-step" data-step="4"><div class="text-center py-4"><i class="bi bi-check-circle-fill fs-1" style="color:var(--or)"></i><h3 class="h4 mt-3">Merci, message reçu.</h3><p class="text-muted mb-0">Un membre de l'équipe revient vers vous très vite.</p></div></div>
  <div class="d-flex justify-content-between mt-4 q-nav">
    <button type="button" class="btn btn-link text-decoration-none px-0 q-prev" style="visibility:hidden;color:var(--gris)"><i class="bi bi-arrow-left"></i> Retour</button>
    <button type="button" class="btn btn-brun q-next">Continuer <i class="bi bi-arrow-right ms-1"></i></button>
  </div>
</form>
