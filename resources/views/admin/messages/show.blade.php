@extends('admin.layout')
@section('title', 'Demande de ' . $message->name)
@section('actions')<a href="{{ route('admin.messages.index') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left me-1"></i>Retour</a>@endsection
@section('content')
<div class="row g-4">
  <div class="col-lg-8"><div class="card-a">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><div><h2 class="mb-1">{{ $message->name }}</h2><div class="text-muted small">Reçue le {{ $message->created_at->isoFormat('D MMMM YYYY [à] HH:mm') }}@if($message->source_url) · depuis <a href="{{ $message->source_url }}" target="_blank" rel="noopener">{{ parse_url($message->source_url, PHP_URL_PATH) ?: '/' }}</a>@endif</div></div><span class="st st-{{ $message->status }} align-self-start">{{ $message->statusLabel() }}</span></div>
    <dl class="row mb-0">
      @if($message->meeting_at)<dt class="col-sm-4">Rendez-vous proposé</dt><dd class="col-sm-8"><strong>{{ $message->meetingLabel() }}</strong> <span class="text-muted">à confirmer au visiteur</span></dd>@endif
      <dt class="col-sm-4">Structure</dt><dd class="col-sm-8">{{ $message->organization ?: '—' }} <span class="text-muted">({{ $message->structureLabel() ?: '—' }})</span></dd>
      <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
      <dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8">{{ $message->phone ?: '—' }}</dd>
      <dt class="col-sm-4">Expertise recherchée</dt><dd class="col-sm-8">{{ $message->expertise ?: '—' }}</dd>
      @if($message->budget)<dt class="col-sm-4">Budget indicatif</dt><dd class="col-sm-8">{{ $message->budget }}</dd>@endif
      <dt class="col-sm-4">Échéance</dt><dd class="col-sm-8">{{ $message->deadline ?: '—' }}</dd>
    </dl>
    <hr><h3 class="h6 fw-bold">Besoin</h3>
    <p style="white-space:pre-line">{{ $message->message }}</p>
    <div class="d-flex flex-wrap gap-2 mt-4">
      <a class="btn btn-brun" href="mailto:{{ $message->email }}?subject={{ rawurlencode('BOMOKO – votre demande') }}"><i class="bi bi-reply me-1"></i>Répondre par e-mail</a>
      @if($message->phone)<a class="btn btn-or" href="https://wa.me/{{ $message->whatsappNumber() }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
      <a class="btn btn-light" href="tel:{{ $message->phone }}"><i class="bi bi-telephone me-1"></i>Appeler</a>@endif
    </div>
  </div></div>
  <div class="col-lg-4"><form method="post" action="{{ route('admin.messages.update', $message) }}" class="card-a mb-3">
    @csrf @method('PUT')
    <h2><i class="bi bi-kanban"></i>Suivi</h2>
    <x-admin.select name="status" label="Statut" :options="\App\Models\ContactMessage::STATUSES" :value="$message->status" />
    <x-admin.textarea name="notes" label="Notes internes" :value="$message->notes" rows="5" />
    <button class="btn btn-brun w-100">Enregistrer</button>
  </form>
  <x-admin.delete :action="route('admin.messages.destroy', $message)" label="Supprimer la demande" :icon="false" confirm="Supprimer définitivement cette demande ?" /></div>
</div>
@endsection
