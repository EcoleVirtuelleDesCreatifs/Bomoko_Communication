@extends('admin.layout')
@section('title', 'Équipe')
@section('actions')<a href="{{ route('admin.equipe.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Ajouter un membre</a>@endsection
@section('content')
<div class="row g-3">
@forelse($members as $m)
  <div class="col-md-6 col-xl-4"><div class="card-a h-100 d-flex gap-3">
    @if($m->photo)<img src="{{ media_url($m->photo, 200) }}" alt="" style="width:72px;height:72px;border-radius:50%;object-fit:cover">@else<div style="width:72px;height:72px;border-radius:50%;background:var(--creme);display:grid;place-items:center;flex-shrink:0"><i class="bi bi-person fs-3 text-muted"></i></div>@endif
    <div class="flex-grow-1"><strong>{{ $m->name }}</strong> @unless($m->is_active)<span class="st st-draft">Masqué</span>@endunless<div class="small text-muted mb-2">{{ $m->role }} · ordre {{ $m->position }}</div>
      <a href="{{ route('admin.equipe.edit', $m) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Modifier</a> <x-admin.delete :action="route('admin.equipe.destroy', $m)" confirm="Retirer ce membre ?" /></div>
  </div></div>
@empty
  <div class="col-12"><div class="card-a empty"><i class="bi bi-people"></i>Aucun membre.</div></div>
@endforelse
</div>
@endsection
