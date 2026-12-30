@extends('admin.layout')
@section('title', 'Radar BOMOKO : réglages')
@section('content')
@php use App\Support\Veille\Config; @endphp
@include('admin.veille._tabs')
<form method="post" action="{{ route('admin.veille.settings.save') }}" data-guard>@csrf @method('PUT')
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card-a mb-3"><h2><i class="bi bi-envelope"></i>Recherche et envoi automatiques</h2>
      <x-admin.check name="enabled" label="Radar actif" :checked="Config::enabled()" />
      <x-admin.select name="every" label="Recherche sur les sites" :options="Config::EVERY" :value="Config::get('every')" />
      <x-admin.check name="blink" label="Faire clignoter le voyant et les nouvelles offres" :checked="Config::get('blink') === '1'" />
      <x-admin.check name="alert" label="Alerter tout de suite pour une nouvelle offre prioritaire" :checked="Config::get('alert') === '1'" />
      <x-admin.input name="alert_score" type="number" min="1" max="100" label="Note minimale d'une alerte" :value="Config::alertScore()" help="L'e-mail part dès qu'une source a été lue. Il ne concerne que les expertises validées dans le catalogue." />
      <x-admin.check name="remind" label="Rappeler les dates limites des offres retenues" :checked="Config::get('remind') === '1'" />
      <x-admin.input name="remind_days" label="Jours de rappel" :value="implode(', ', Config::reminders())" help="Nombre de jours avant la date limite, séparés par des virgules. Un seul e-mail par palier." />
      <x-admin.textarea name="emails" label="Adresses qui reçoivent les offres" :value="implode(PHP_EOL, Config::emails())" rows="3" help="Ajoutez ou retirez une adresse, une par ligne, 15 au maximum. Vide : l'adresse qui reçoit les demandes du site." />
      <x-admin.select name="rhythm" label="Récapitulatif" :options="['week' => 'Une fois par semaine', 'day' => 'Chaque jour']" :value="Config::get('rhythm')" />
      <div class="row"><div class="col-7"><x-admin.select name="day" label="Jour du récapitulatif" :options="Config::DAYS" :value="Config::get('day')" /></div>
      <div class="col-5"><x-admin.select name="hour" label="Heure (Abidjan)" :options="collect(range(0, 23))->map(fn ($h) => $h . ' h')->all()" :value="Config::get('hour')" /></div></div>
      <x-admin.check name="empty_mail" label="Écrire aussi quand il n'y a rien de nouveau" :checked="Config::get('empty_mail') === '1'" />
    </div>
    <div class="card-a"><h2><i class="bi bi-geo-alt"></i>Pays suivis</h2>
      <div class="d-flex gap-2 mb-2"><button type="button" class="btn btn-sm btn-light" data-check="1">Tout cocher</button><button type="button" class="btn btn-sm btn-light" data-check="0">Tout décocher</button></div>
      @error('countries')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
      <div class="country-grid">@foreach($countries as $code => $name)<label class="form-check"><input class="form-check-input" type="checkbox" name="countries[]" value="{{ $code }}" @checked(in_array($code, old('countries', $followed)))> <span>{{ $name }}</span></label>@endforeach</div>
      <p class="form-text mb-0">Les avis qui couvrent plusieurs pays de la région sont toujours gardés.</p>
    </div>
  </div>
  <div class="col-lg-7"><div class="card-a h-100"><h2><i class="bi bi-sliders"></i>Pertinence</h2>
    <p class="small text-muted">Les prestations cherchées se règlent dans le <a href="{{ route('admin.veille.catalogue') }}">catalogue</a>. La pertinence sur 100 additionne l'adéquation (50), les livrables reconnus (25), les références de BOMOKO (15) et la priorité interne (10). Dès {{ Config::HIGH }}, l'avis est prioritaire.</p>
    <x-admin.input name="min_score" type="number" min="1" max="100" label="Note minimale pour être envoyé" :value="Config::minScore()" help="Pour le récapitulatif. 30 est un bon départ." />
    <x-admin.textarea name="excluded" label="Marchés d'une autre nature" :value="trim(Config::get('excluded'))" rows="6" class="font-monospace small" help="Un de ces mots dans l'intitulé signale un marché plus large : la communication n'y est alors qu'une partie." />
    <x-admin.textarea name="ignored" label="Expressions trompeuses" :value="trim(Config::get('ignored'))" rows="6" class="font-monospace small" help="Ignorées : « technologies de l'information et de la communication » ne concerne pas l'agence, par exemple." />
  </div></div>
</div>
<button class="btn btn-brun mt-3"><i class="bi bi-check2 me-1"></i>Enregistrer les réglages</button>
</form>
@endsection
