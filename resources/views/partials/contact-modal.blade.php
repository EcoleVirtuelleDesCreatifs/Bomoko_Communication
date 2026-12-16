<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="row g-0">
    <div class="col-md-5 modal-side d-none d-md-block">
      <span class="kicker">Contact</span><h2 class="h3 mt-2 mb-4" id="contactTitle">Parlons de votre projet</h2>
      <ul class="list-unstyled">
        <li><i class="bi bi-sliders"></i>Accompagnement ponctuel ou continu</li>
        <li><i class="bi bi-shield-check"></i>Échanges strictement confidentiels</li>
@if(has_whatsapp())
        <li><i class="bi bi-whatsapp"></i><a class="text-white" href="{{ whatsapp_url() }}">Préférez WhatsApp ?</a></li>
@endif
        <li><i class="bi bi-calendar-check"></i><a class="text-white" href="{{ setting('booking_url') ?: route('contact') . '#rdv' }}">Réserver un rendez-vous</a></li>
      </ul>
    </div>
    <div class="col-md-7 p-4 p-lg-5 position-relative">
      <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Fermer"></button>
      @include('partials.qform', ['prefix' => 'm'])
    </div>
  </div></div></div>
</div>
