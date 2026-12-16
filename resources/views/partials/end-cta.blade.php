<section class="pb-5 pt-2"><div class="container"><div class="end-cta rv">
  <div><h2>{{ $title ?? 'Un projet, une réforme, une prise de parole à préparer ?' }}</h2><p class="text-muted mb-0 mt-2">{{ $sub ?? 'Ponctuel ou continu, un accompagnement adapté à vos objectifs.' }}</p></div>
  <div class="d-flex flex-wrap gap-2"><button class="btn btn-brun" data-bs-toggle="modal" data-bs-target="#contactModal">Parlons de votre projet <i class="bi bi-arrow-right ms-1"></i></button>
  @if(has_whatsapp())<a class="btn btn-or" href="{{ whatsapp_url() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>@endif</div>
</div></div></section>
