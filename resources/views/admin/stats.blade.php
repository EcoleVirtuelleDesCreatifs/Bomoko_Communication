@extends('admin.layout')
@section('title', 'Statistiques')
@section('actions')
<div class="btn-group btn-group-sm">@foreach([7 => '7 j', 30 => '30 j', 90 => '90 j', 365 => '12 mois'] as $d => $l)<a href="?jours={{ $d }}" class="btn {{ $days === $d ? 'btn-brun' : 'btn-light' }}">{{ $l }}</a>@endforeach</div>
@if(auth()->user()->isAdmin())<form method="post" action="{{ route('admin.stats.reset') }}" class="d-inline" data-confirm="Remettre à zéro toutes les visites et les lectures des analyses ? Cette action est irréversible.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Remettre à zéro</button></form>@endif
@endsection
@section('content')
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-eye"></i></div><div class="n">{{ number_format($totals['views'], 0, ',', ' ') }}</div><div class="l">pages vues</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-people"></i></div><div class="n">{{ number_format($totals['visitors'], 0, ',', ' ') }}</div><div class="l">visiteurs uniques (par jour)</div></div></div>
  @php $dt = max(1, $devices->sum()); @endphp
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-phone"></i></div><div class="n">{{ round(($devices['mobile'] ?? 0) / $dt * 100) }} %</div><div class="l">sur mobile</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-laptop"></i></div><div class="n">{{ round(($devices['desktop'] ?? 0) / $dt * 100) }} %</div><div class="l">sur ordinateur · {{ round(($devices['tablet'] ?? 0) / $dt * 100) }} % tablette</div></div></div>
</div>
<div class="card-a mb-4"><h2><i class="bi bi-bar-chart"></i>Pages vues et visiteurs par jour</h2>@include('admin._chart')</div>
<div class="row g-3">
  <div class="col-xl-6"><div class="table-a"><table class="table"><thead><tr><th>Page</th><th class="text-end">Vues</th><th class="text-end">Visiteurs</th></tr></thead><tbody>
    @forelse($pages as $p)<tr><td><a href="{{ url($p->path) }}" target="_blank">{{ $p->path }}</a></td><td class="text-end fw-bold">{{ $p->n }}</td><td class="text-end">{{ $p->v }}</td></tr>
    @empty<tr><td colspan="3" class="empty">Pas encore de visites enregistrées.</td></tr>@endforelse
  </tbody></table></div></div>
  <div class="col-md-6 col-xl-3"><div class="card-a mb-3"><h2><i class="bi bi-signpost"></i>Sites d'origine</h2>@include('admin._bars', ['rows' => $refs, 'key' => 'referrer_host'])</div>
    <div class="card-a"><h2><i class="bi bi-megaphone"></i>Campagnes (utm_source)</h2>@include('admin._bars', ['rows' => $utm, 'key' => 'utm_source'])</div></div>
  <div class="col-md-6 col-xl-3"><div class="card-a"><h2><i class="bi bi-trophy"></i>Analyses les plus lues</h2>
    @forelse($topArticles as $a)<div class="bar-row"><a class="lab" href="{{ route('admin.articles.edit', $a) }}">{{ $a->title }}</a><span class="n">{{ $a->views }}</span></div>
    @empty<p class="text-muted small mb-0">Aucune analyse publiée.</p>@endforelse
    <p class="small text-muted mt-3 mb-0">Ces statistiques internes n'utilisent aucun cookie. Pour le détail des requêtes Google (positions, clics), connectez la Search Console.</p></div></div>
</div>
@endsection
