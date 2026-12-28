@php
    $nets = [['linkedin', 'LinkedIn', 'linkedin'], ['facebook', 'Facebook', 'facebook'], ['x', 'X', 'twitter-x'], ['instagram', 'Instagram', 'instagram'], ['youtube', 'YouTube', 'youtube']];
@endphp
<footer>
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <a class="logo" href="{{ route('home') }}"><img src="{{ asset('assets/img/logo/bomoko-logo-blanc.svg') }}" alt="BOMOKO" width="160" height="33" loading="lazy"></a>
        <p class="mt-3">{{ setting('site_description') }}</p>
        @php $hasNet = collect($nets)->contains(fn ($n) => setting($n[0])); @endphp
        @if($hasNet)
        <div class="socials mt-3">@foreach($nets as [$k, $n, $ic])@if(setting($k))<a href="{{ setting($k) }}" target="_blank" rel="noopener" aria-label="BOMOKO sur {{ $n }}"><i class="bi bi-{{ $ic }}"></i></a>@endif @endforeach</div>
        @endif
      </div>
      <div class="col-6 col-lg-2"><h2 class="f-title">Navigation</h2><ul>
        <li><a href="{{ route('agence') }}">L'agence</a></li><li><a href="{{ route('expertises') }}">Expertises</a></li>
        <li><a href="{{ route('references') }}">Références</a></li><li><a href="{{ route('equipe') }}">Équipe</a></li>
        <li><a href="{{ route('analyses.index') }}">Analyses</a></li><li><a href="{{ route('contact') }}">Contact</a></li></ul></div>
      <div class="col-6 col-lg-3"><h2 class="f-title">Contact</h2>
        <ul class="f-contact">
          <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span>{{ setting('address') }}<br>{{ setting('city') }}</span></li>
          @if(has_phone())<li><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:{{ setting('phone_tel') }}">{{ setting('phone_display') }}</a></li>@endif
@if(has_whatsapp())
          <li><i class="bi bi-whatsapp" aria-hidden="true"></i><a href="{{ whatsapp_url() }}">WhatsApp</a></li>
@endif
          <li><i class="bi bi-envelope" aria-hidden="true"></i><a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></li>
        </ul>
      </div>
      <div class="col-lg-3"><h2 class="f-title">Newsletter</h2><p class="small">Nos analyses et l'actualité de l'agence, une fois par mois.</p>
        @include('partials.newsletter-form', ['id' => 'nl-mail', 'placeholder' => 'Votre e-mail', 'compact' => true, 'source' => 'footer'])
        @if(setting('kit_media'))<a class="d-inline-block mt-3" href="{{ media_url(setting('kit_media')) }}"><i class="bi bi-download me-1" aria-hidden="true"></i> Kit média (PDF)</a>@endif
      </div>
    </div>
    <div class="f-bottom d-flex flex-wrap justify-content-between gap-2">
      <span>© {{ date('Y') }} BOMOKO. Tous droits réservés.</span>
      <span><a href="{{ route('mentions-legales') }}">Mentions légales</a> · <a href="{{ route('confidentialite') }}">Politique de confidentialité</a> · <a href="{{ route('plan-du-site') }}">Plan du site</a> · @if(setting('ga4_id'))<button type="button" class="link-cookies" data-cookie-settings>Cookies</button>@else<a href="{{ route('confidentialite') }}#cookies">Cookies</a>@endif</span>
    </div>
  </div>
</footer>
