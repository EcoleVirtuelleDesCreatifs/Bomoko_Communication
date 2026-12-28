{{-- Graphique en barres (vues) + courbe (visiteurs), SVG généré côté serveur : aucune librairie externe. --}}
@php
  $w = 900; $h = 220; $pad = 0; $n = max(1, count($chart));
  $max = max(1, collect($chart)->max('views'));
  $bw = ($w - $pad) / $n;
  $pts = collect($chart)->map(fn ($d, $i) => round($pad + $i * $bw + $bw / 2, 1) . ',' . round($h - 1 - ($d['visitors'] / $max) * ($h - 12), 1))->implode(' ');
  $step = max(1, (int) ceil($n / 6));
@endphp
<div class="chart-box"><span class="chart-max">{{ $max }}</span>
<svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" role="img" aria-label="Pages vues par jour : {{ collect($chart)->sum('views') }} au total, {{ $max }} au plus haut">
  <line x1="{{ $pad }}" y1="{{ $h - 1 }}" x2="{{ $w }}" y2="{{ $h - 1 }}" stroke="#ebe4d8"/>
  @foreach($chart as $i => $d)
    @php $bh = ($d['views'] / $max) * ($h - 12); @endphp
    <rect class="bar" x="{{ $pad + $i * $bw + $bw * 0.15 }}" y="{{ $h - 1 - $bh }}" width="{{ $bw * 0.7 }}" height="{{ max(0, $bh) }}" rx="2"><title>{{ $d['label'] }} : {{ $d['views'] }} vue(s), {{ $d['visitors'] }} visiteur(s)</title></rect>
  @endforeach
  <polyline class="line" vector-effect="non-scaling-stroke" points="{{ $pts }}"/>
</svg>
<div class="chart-x" aria-hidden="true">@foreach($chart as $i => $d)@if($i % $step === 0)<span style="left:{{ round(($i + .5) / $n * 100, 2) }}%">{{ $d['label'] }}</span>@endif @endforeach</div></div>
<div class="small text-muted mt-1"><span class="me-3"><i class="bi bi-square-fill" style="color:var(--or)"></i> Pages vues</span><span><i class="bi bi-dash-lg" style="color:var(--brun)"></i> Visiteurs uniques</span></div>
