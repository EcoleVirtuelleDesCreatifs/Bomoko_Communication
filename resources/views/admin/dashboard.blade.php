@extends('admin.layout')
@section('title', 'Tableau de bord')
@section('actions')<a href="{{ route('admin.articles.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvelle analyse</a>@endsection
@section('content')
<p class="text-muted mb-4">Bonjour {{ explode(' ', auth()->user()->name)[0] }}, voici l'activité du site sur les 30 derniers jours.</p>
@if(app()->environment('production') && in_array(config('mail.default'), ['log', 'array']))
<div class="alert alert-danger"><strong>Aucun e-mail ne part du site.</strong> Les demandes sont enregistrées ici, mais personne n'est prévenu : la messagerie est à configurer dans le fichier <code>.env</code> (MAIL_MAILER=smtp).</div>
@endif
@if($legal = \App\Models\Setting::missingLegal())
<div class="alert alert-warning"><strong>Mentions légales incomplètes.</strong> À renseigner : {{ implode(', ', $legal) }}.@if(auth()->user()->isAdmin()) <a href="{{ route('admin.settings.edit') }}#t-legal" class="alert-link">Compléter dans Paramètres › Mentions légales</a>@endif</div>
@endif
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.stats') }}"><div class="ic"><i class="bi bi-eye"></i></div><div class="n">{{ number_format($kpis['views'], 0, ',', ' ') }}</div><div class="l">pages vues
    @if(!is_null($kpis['views_trend']))<span class="t {{ $kpis['views_trend'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $kpis['views_trend'] >= 0 ? '+' : '' }}{{ $kpis['views_trend'] }} %</span>@endif</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.stats') }}"><div class="ic"><i class="bi bi-people"></i></div><div class="n">{{ number_format($kpis['visitors'], 0, ',', ' ') }}</div><div class="l">visiteurs uniques</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.messages.index') }}"><div class="ic"><i class="bi bi-inbox"></i></div><div class="n">{{ $kpis['messages_new'] }}</div><div class="l">demande(s) à traiter<br>{{ $kpis['messages_30'] }} reçue(s) en 30 jours</div></a></div>
  <div class="col-6 col-xl-3"><a class="kpi" href="{{ route('admin.newsletter.index') }}"><div class="ic"><i class="bi bi-envelope-paper"></i></div><div class="n">{{ $kpis['subscribers'] }}</div><div class="l">abonné·e·s à la newsletter</div></a></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-xl-8"><div class="card-a h-100"><h2><i class="bi bi-bar-chart"></i>Fréquentation</h2>@include('admin._chart')</div></div>
  <div class="col-xl-4"><div class="card-a h-100"><h2><i class="bi bi-clipboard2-check"></i>Santé du référencement</h2>
    <div class="d-flex align-items-center gap-3 mb-3">@if(!is_null($avgScore))<x-admin.score :score="$avgScore" />@endif<div><strong>Score SEO moyen des analyses</strong><div class="small text-muted">{{ $kpis['articles'] }} publiée(s), {{ $kpis['drafts'] }} brouillon(s)</div></div></div>
    <ul class="checks mb-3">
      <li class="{{ $weak ? 'warn' : 'good' }}"><i class="bi bi-{{ $weak ? 'exclamation-circle-fill' : 'check-circle-fill' }}"></i><span>{{ $weak }} analyse(s) avec un score inférieur à 60</span></li>
      <li class="{{ $seoIssues ? 'warn' : 'good' }}"><i class="bi bi-{{ $seoIssues ? 'exclamation-circle-fill' : 'check-circle-fill' }}"></i><span>{{ $seoIssues }} page(s) fixe(s) avec une méta-description à revoir</span></li>
      <li class="{{ $notFound ? 'warn' : 'good' }}"><i class="bi bi-{{ $notFound ? 'exclamation-circle-fill' : 'check-circle-fill' }}"></i><span>{{ $notFound }} visite(s) sur des pages introuvables (404)</span></li>
      <li class="{{ setting('gsc_verification') ? 'good' : 'bad' }}"><i class="bi bi-{{ setting('gsc_verification') ? 'check-circle-fill' : 'x-circle-fill' }}"></i><span>Google Search Console {{ setting('gsc_verification') ? 'connectée' : 'à connecter' }}</span></li>
    </ul>
    <a href="{{ route('admin.seo.audit') }}" class="btn btn-sm btn-outline-secondary">Ouvrir l'audit SEO</a>
  </div></div>
</div>
<div class="row g-3">
  <div class="col-xl-6"><div class="table-a h-100"><div class="d-flex justify-content-between align-items-center p-3 pb-2"><h2 class="h6 fw-bold mb-0" style="color:var(--brun)">Dernières demandes</h2><a href="{{ route('admin.messages.index') }}" class="small">Tout voir</a></div>
    <table class="table table-hover"><tbody>
    @forelse($messages as $m)
      <tr><td><a class="row-link" href="{{ route('admin.messages.show', $m) }}">{{ $m->name }}</a><div class="small text-muted">{{ $m->organization ?: $m->structureLabel() }}</div></td><td class="small text-muted">{{ \Illuminate\Support\Str::limit($m->message, 60) }}</td><td><span class="st st-{{ $m->status }}">{{ $m->statusLabel() }}</span></td><td class="small text-muted text-nowrap">{{ $m->created_at->diffForHumans() }}</td></tr>
    @empty
      <tr><td class="empty"><i class="bi bi-inbox"></i>Aucune demande pour l'instant.</td></tr>
    @endforelse
    </tbody></table></div></div>
  <div class="col-md-6 col-xl-3"><div class="card-a h-100"><h2><i class="bi bi-file-earmark-text"></i>Pages les plus vues</h2>@include('admin._bars', ['rows' => $topPages, 'key' => 'path'])</div></div>
  <div class="col-md-6 col-xl-3"><div class="card-a h-100"><h2><i class="bi bi-signpost"></i>Sources de trafic</h2>@include('admin._bars', ['rows' => $topRefs, 'key' => 'referrer_host'])</div></div>
</div>
@endsection
