@php use App\Models\ContactMessage; @endphp
<form class="rdv-form" method="post" action="{{ route('contact.meeting') }}" data-endpoint="{{ route('contact.meeting') }}" novalidate>
  @csrf
  <input type="hidden" name="shown_at" value="{{ encrypt(time()) }}">
  <input type="hidden" name="source_url" value="{{ url()->current() }}">
  <div class="hp" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="row g-3">
    <div class="col-sm-6"><label class="form-label" for="r-date">Jour *</label><input type="date" class="form-control" id="r-date" name="date" min="{{ today()->addDay()->toDateString() }}" max="{{ today()->addDays(ContactMessage::MEETING_MAX_DAYS)->toDateString() }}" aria-describedby="r-date-err" required><div class="invalid-feedback" id="r-date-err">Choisissez un jour à venir, du lundi au vendredi.</div></div>
    <div class="col-sm-6"><label class="form-label" for="r-time">Heure d'Abidjan (GMT) *</label><select class="form-select" id="r-time" name="time" required><option value="">Choisir…</option>@foreach(ContactMessage::MEETING_TIMES as $t)<option value="{{ $t }}">{{ str_replace(':', ' h ', $t) }}</option>@endforeach</select><div class="invalid-feedback">Choisissez une heure.</div></div>
    <fieldset class="col-12"><legend class="form-label fs-6 mb-2">Lieu</legend><div class="d-flex flex-wrap gap-4">@foreach(ContactMessage::MEETING_MODES as $v => $l)<div class="form-check"><input class="form-check-input" type="radio" name="meeting_mode" id="r-{{ $v }}" value="{{ $v }}" @checked($loop->first)><label class="form-check-label" for="r-{{ $v }}">{{ $l }}</label></div>@endforeach</div></fieldset>
    <div class="col-sm-6"><label class="form-label" for="r-name">Nom *</label><input class="form-control" id="r-name" name="name" autocomplete="name" maxlength="120" required><div class="invalid-feedback">Indiquez votre nom.</div></div>
    <div class="col-sm-6"><label class="form-label" for="r-mail">E-mail *</label><input type="email" class="form-control" id="r-mail" name="email" autocomplete="email" maxlength="160" required><div class="invalid-feedback">Indiquez une adresse valide.</div></div>
    <div class="col-12"><label class="form-label" for="r-msg">Sujet du rendez-vous</label><input class="form-control" id="r-msg" name="message" maxlength="500"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="r-ok" name="consent" value="1" required><label class="form-check-label small" for="r-ok">J'accepte d'être recontacté·e (voir la <a href="{{ route('confidentialite') }}">politique de confidentialité</a>).</label></div></div>
    <div class="col-12"><div class="q-error alert alert-danger small py-2 d-none" role="alert"></div><button class="btn btn-or">Proposer ce créneau <i class="bi bi-arrow-right ms-1"></i></button></div>
  </div>
</form>
