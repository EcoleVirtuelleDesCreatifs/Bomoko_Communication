@extends('admin.layout')
@section('title', $client->exists ? 'Modifier la référence' : 'Nouvelle référence')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $client->exists ? route('admin.clients.update', $client) : route('admin.clients.store') }}" class="row g-4">
  @csrf @if($client->exists) @method('PUT') @endif
  <div class="col-lg-7"><div class="card-a">
    <x-admin.input name="name" label="Nom de l'organisation" :value="$client->name" required />
    <div class="row"><div class="col-md-6"><x-admin.select name="sector_id" label="Secteur" :options="$sectors->pluck('name', 'id')" :value="$client->sector_id" empty="—" /></div><div class="col-md-6"><x-admin.input name="country" label="Pays" :value="$client->country" /></div></div>
    <x-admin.input name="website" type="url" label="Site web (facultatif)" :value="$client->website" />
    <x-admin.textarea name="description" label="Mission réalisée (usage interne, études de cas à venir)" :value="$client->description" />
    <div class="row"><div class="col-md-4"><x-admin.input name="position" type="number" label="Ordre" :value="$client->position" /></div>
      <div class="col-md-8 pt-md-4"><x-admin.check name="on_home" label="Afficher dans les bandeaux de logos" :checked="$client->on_home" /><x-admin.check name="is_active" label="Visible sur le site" :checked="$client->is_active" /></div></div>
  </div></div>
  <div class="col-lg-5"><div class="card-a">
    <h2><i class="bi bi-image"></i>Logo</h2>
    <img id="logoPrev" src="{{ $client->logoUrl() }}" class="img-prev mb-2 {{ $client->logo ? '' : 'd-none' }}" style="object-fit:contain;background:#fff" alt="">
    <input type="file" name="logo_file" class="form-control mb-2 @error('logo_file') is-invalid @enderror" accept="image/*" data-preview="#logoPrev" @unless($client->exists) required @endunless>
    @error('logo_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text mb-3">PNG transparent ou SVG de préférence. Redimensionné et converti en WebP.</div>
    <button class="btn btn-brun w-100">Enregistrer</button>
  </div></div>
</form>
@endsection
