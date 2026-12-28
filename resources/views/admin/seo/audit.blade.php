@extends('admin.layout')
@section('title', 'Audit SEO')
@section('content')
<div class="row g-3 mb-4">
  <div class="col-lg-5"><div class="card-a h-100"><h2><i class="bi bi-gear-wide-connected"></i>Socle technique</h2>
    <ul class="checks">@foreach($tech as [$label, $ok, $info])<li class="{{ $ok ? 'good' : 'bad' }}"><i class="bi bi-{{ $ok ? 'check-circle-fill' : 'x-circle-fill' }}"></i><span><strong>{{ $label }}</strong><br><span class="text-muted">{{ $info }}</span></span></li>@endforeach</ul>
    @if(auth()->user()->isAdmin() && collect($tech)->contains(fn ($t) => !$t[1]))<a href="{{ route('admin.settings.edit') }}" class="btn btn-sm btn-brun mt-3"><i class="bi bi-gear me-1"></i>Compléter les paramètres</a>@endif</div></div>
  <div class="col-lg-7"><div class="card-a h-100"><h2><i class="bi bi-files"></i>Doublons</h2>
    @if($dupTitles->isEmpty() && $dupDesc->isEmpty())<p class="text-success mb-0"><i class="bi bi-check-circle-fill me-1"></i>Aucun titre ni aucune description en double.</p>@endif
    @foreach($dupTitles as $t => $g)<p class="small mb-2"><span class="st st-new">Titre identique</span> « {{ $t }} » : {{ $g->pluck('label')->implode(', ') }}</p>@endforeach
    @foreach($dupDesc as $t => $g)<p class="small mb-2"><span class="st st-scheduled">Description identique</span> {{ $g->pluck('label')->implode(', ') }}</p>@endforeach
    <hr><p class="small text-muted mb-0">Étapes suivantes recommandées : vérifier le domaine dans Google Search Console, y soumettre <code>{{ route('sitemap') }}</code>, créer la fiche Google Business Profile (2 Plateaux, Abidjan) avec le même nom, adresse et téléphone que le site, et publier deux analyses par mois sur vos mots-clés.</p></div></div>
</div>
<div class="table-a"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th class="text-center">Score</th><th>Contenu</th><th>Points à corriger</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
  <tbody>
  @foreach($rows as $r)
    <tr>
      <td class="text-center"><x-admin.score :score="$r['score']" /></td>
      <td style="min-width:240px"><span class="st st-draft">{{ $r['type'] }}</span> <strong>{{ $r['label'] }}</strong>@if($r['noindex']) <span class="st st-spam">noindex</span>@endif<div class="small"><a href="{{ $r['url'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://[^/]+#', '', $r['url']) ?: '/' }}</a></div></td>
      <td><ul class="checks">@foreach(collect($r['checks'])->where('level', '!=', 'good') as $c)<li class="{{ $c['level'] }}"><i class="bi bi-{{ $c['level'] === 'bad' ? 'x-circle-fill' : 'exclamation-circle-fill' }}"></i><span>{{ $c['msg'] }}</span></li>@endforeach
        @if(collect($r['checks'])->where('level', '!=', 'good')->isEmpty())<li class="good"><i class="bi bi-check-circle-fill"></i><span>Rien à signaler.</span></li>@endif</ul></td>
      <td class="text-end"><a href="{{ $r['edit'] }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a></td>
    </tr>
  @endforeach
  </tbody></table></div></div>
@endsection
