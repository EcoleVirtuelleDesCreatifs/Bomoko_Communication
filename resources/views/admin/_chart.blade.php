{{-- Graphique en barres (vues) + courbe (visiteurs), SVG généré côté serveur : aucune librairie externe. --}}
@php
  $w = 900; $h = 220; $pad = 26; $n = max(1, count($chart));
  $max = max(1, collect($chart)->max('views'));
  $bw = ($w - $pad) / $n;
  $pts = collect($chart)->map(fn ($d, $i) => round($pad + $i * $bw + $bw / 2, 1) . ',' . round($h - 20 - ($d['visitors'] / $max) * ($h - 40), 1))->implode(' ');
  $step = max(1, (int) ceil($n / 10));
@endphp
<svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" role="img" aria-label="Pages vues par jour">
  <line x1="{{ $pad }}" y1="{{ $h - 20 }}" x2="{{ $w }}" y2="{{ $h - 20 }}" stroke="#ebe4d8"/>
  <text x="0" y="14">{{ $max }}</text><text x="0" y="{{ $h - 22 }}">0</text>
  @foreach($chart as $i => $d)
    @php $bh = ($d['views'] / $max) * ($h - 40); @endphp
    <rect class="bar" x="{{ $pad + $i * $bw + $bw * 0.15 }}" y="{{ $h - 20 - $bh }}" width="{{ $bw * 0.7 }}" height="{{ max(0, $bh) }}" rx="2"><title>{{ $d['label'] }} : {{ $d['views'] }} vue(s), {{ $d['visitors'] }} visiteur(s)</title></rect>
    @if($i % $step === 0)<text x="{{ $pad + $i * $bw + $bw / 2 }}" y="{{ $h - 5 }}" text-anchor="middle">{{ $d['label'] }}</text>@endif
  @endforeach
  <polyline class="line" points="{{ $pts }}"/>
</svg>
<div class="small text-muted mt-1"><span class="me-3"><i class="bi bi-square-fill" style="color:var(--or)"></i> Pages vues</span><span><i class="bi bi-dash-lg" style="color:var(--brun)"></i> Visiteurs uniques</span></div>
