<form class="nl" method="post" action="{{ route('newsletter.subscribe') }}" data-endpoint="{{ route('newsletter.subscribe') }}" data-ajax>
  @csrf
  <input type="hidden" name="shown_at" value="{{ encrypt(time()) }}">
  <input type="hidden" name="source" value="{{ $source ?? 'site' }}">
  <div class="hp" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <label for="{{ $id }}" class="visually-hidden">Votre e-mail</label>
  <input id="{{ $id }}" name="email" type="email" placeholder="{{ $placeholder ?? 'Votre e-mail' }}" required>
  @if(!empty($compact))<button class="btn btn-or px-3" aria-label="S'inscrire"><i class="bi bi-arrow-right"></i></button>
  @else<button class="btn btn-or px-4">S'inscrire</button>@endif
</form>
