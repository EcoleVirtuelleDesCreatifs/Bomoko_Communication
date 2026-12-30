@extends('admin.layout')
@section('title', 'Radar BOMOKO : candidatures')
@section('content')
@php use App\Models\TenderBid; @endphp
@include('admin.veille._tabs')
<form class="d-flex gap-2 mb-3" style="max-width:420px"><select name="responsable" class="form-select" aria-label="Responsable"><option value="">Tous les responsables</option>@foreach($users as $id => $n)<option value="{{ $id }}" @selected(request('responsable') == $id)>{{ $n }}</option>@endforeach</select><button class="btn btn-light">Filtrer</button></form>
@if($bids->isEmpty())<div class="card-a empty"><i class="bi bi-kanban"></i>Aucune candidature. Dans le radar, cliquez sur « Retenir » pour commencer à étudier un marché.</div>@endif
@foreach(TenderBid::STAGES as $k => $label)
@if($list = $bids[$k] ?? null)
<section class="mb-4"><h2 class="h6 radar-stage">{{ $label }} <span class="text-muted">{{ $list->count() }}</span></h2>
  <div class="table-a"><table class="table table-hover mb-0"><thead><tr><th>Marché</th><th>Date limite</th><th>Responsable</th><th>Décision</th><th class="text-end">Tâches restantes</th></tr></thead><tbody>
  @foreach($list as $b)@php $d = $b->tender->daysLeft(); @endphp<tr><td style="min-width:260px"><a href="{{ route('admin.veille.show', $b->tender) }}">{{ \Illuminate\Support\Str::limit($b->tender->title, 130) }}</a><div class="small text-muted">{{ $b->tender->countryName() }}@if($b->tender->buyer) · {{ $b->tender->buyer }}@endif</div></td>
    <td class="small text-nowrap {{ $d !== null && $d >= 0 && $d <= 7 && in_array($k, TenderBid::ACTIVE) ? 'text-danger fw-semibold' : '' }}">{{ $b->tender->deadline_at?->format('d/m/Y') ?? 'À vérifier' }}<div>{{ $b->tender->deadline_at ? $b->tender->deadlineLabel() : '' }}</div></td>
    <td class="small">{{ $b->owner->name ?? 'À désigner' }}</td><td>@if($b->decision)<span class="st st-{{ TenderBid::DECISIONS[$b->decision][1] }}">{{ TenderBid::DECISIONS[$b->decision][0] }}</span>@else<span class="small text-muted">En attente</span>@endif</td><td class="text-end">{{ $b->tender->tasks_left }}</td></tr>@endforeach
  </tbody></table></div></section>
@endif
@endforeach
@endsection
