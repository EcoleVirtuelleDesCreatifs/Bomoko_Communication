@extends('admin.layout')
@section('title', 'Radar BOMOKO : catalogue')
@section('actions')<a href="{{ route('admin.veille.services.create') }}" class="btn btn-sm btn-light"><i class="bi bi-plus-lg me-1"></i>Ajouter une prestation</a>@endsection
@section('content')
@php use App\Support\Veille\Catalogue; $all = $families->flatten(); @endphp
@include('admin.veille._tabs')
<p class="radar-lead">Confirmez ce que BOMOKO sait réellement faire. Un marché n'entre dans « Pour BOMOKO », et ne déclenche une alerte, que s'il demande une prestation confirmée ici.</p>
<form method="post" action="{{ route('admin.veille.catalogue.update') }}" data-guard id="catalogue">@csrf @method('PUT')
<div class="radar-save"><span><strong>{{ $all->whereIn('status', ['direct', 'partner'])->count() }}</strong> confirmée(s), <strong>{{ $all->where('status', 'pending')->count() }}</strong> à valider</span><button class="btn btn-brun">Enregistrer le catalogue</button></div>
@foreach($families as $family => $services)
<fieldset class="card-a mb-3"><legend class="radar-legend">{{ $family }} <button type="button" class="btn btn-sm btn-light" data-direct>Tout en expertise directe</button></legend>
  @foreach($services as $s)
  <div class="radar-service"><div><a href="{{ route('admin.veille.services.edit', $s) }}" class="fw-semibold">{{ $s->name }}</a><div class="small text-muted">{{ \Illuminate\Support\Str::limit(implode(', ', array_column(array_filter($s->words(), fn ($w) => $w[1]), 0)), 110) }}@if($s->references) · références renseignées @endif</div></div>
    <select name="services[{{ $s->id }}][status]" class="form-select" aria-label="Statut : {{ $s->name }}">@foreach(Catalogue::STATUSES as $k => $l)<option value="{{ $k }}" @selected($s->status === $k)>{{ $l }}</option>@endforeach</select>
    <label class="small text-muted">Priorité <input type="number" min="0" max="10" name="services[{{ $s->id }}][priority]" value="{{ $s->priority }}" class="form-control" aria-label="Priorité sur 10 : {{ $s->name }}"></label></div>
  @endforeach
</fieldset>
@endforeach
</form>
@endsection
