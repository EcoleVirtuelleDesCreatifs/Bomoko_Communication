@php $mx = max(1, $rows->max('n')); @endphp
@forelse($rows as $r)
  <div class="bar-row"><span class="lab" title="{{ $r->{$key} }}">{{ $r->{$key} }}</span><span class="track"><span class="fill" style="width:{{ round($r->n / $mx * 100) }}%"></span></span><span class="n">{{ $r->n }}</span></div>
@empty
  <p class="text-muted small mb-0">Pas encore de données.</p>
@endforelse
