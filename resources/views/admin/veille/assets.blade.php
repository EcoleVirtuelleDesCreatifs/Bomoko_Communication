@extends('admin.layout')
@section('title', 'Radar BOMOKO : référentiel')
@section('actions')@can('radar.documents')<a href="{{ route('admin.veille.assets.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Ajouter</a>@endcan @endsection
@section('content')
@php use App\Models\RadarAsset; @endphp
@include('admin.veille._tabs')
<p class="text-muted">Pièces administratives, références, CV, partenaires et inscriptions chez les acheteurs. Une pièce confidentielle n'est visible que de la direction, du responsable commercial et des administrateurs.</p>
<div class="d-flex flex-wrap gap-2 mb-3"><a href="{{ route('admin.veille.assets.index') }}" class="btn btn-sm {{ request('type') ? 'btn-light' : 'btn-brun' }}">Tout</a>@foreach(RadarAsset::CATEGORIES as $k => $l)<a href="{{ route('admin.veille.assets.index', ['type' => $k]) }}" class="btn btn-sm {{ request('type') === $k ? 'btn-brun' : 'btn-light' }}">{{ $l }}</a>@endforeach</div>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Élément</th><th>Type</th><th>Expiration</th><th>Responsable</th><th class="text-end">Candidatures</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
@forelse($assets as $a)@php $d = $a->daysLeft(); @endphp
<tr><td style="min-width:240px"><strong>{{ $a->title }}</strong>@if($a->version) <span class="small text-muted">version {{ $a->version }}</span>@endif @if($a->confidential)<i class="bi bi-lock small" title="Confidentiel" aria-label="Confidentiel"></i>@endif<div class="small text-muted">{{ $a->countries }} @if($a->url)<a href="{{ $a->url }}" target="_blank" rel="noopener noreferrer">Ouvrir le site</a>@endif</div></td>
  <td class="small">{{ RadarAsset::CATEGORIES[$a->category] }}@if($a->status)<div class="text-muted">{{ RadarAsset::STATUSES[$a->status] }}</div>@endif</td>
  <td class="small text-nowrap">@if($a->expires_at)<span class="{{ $d < 0 ? 'text-danger fw-semibold' : '' }}">{{ $a->expires_at->format('d/m/Y') }}</span><div class="{{ $d <= 30 ? 'text-danger' : 'text-muted' }}">{{ $d < 0 ? 'Expirée' : "Dans {$d} jours" }}</div>@else Sans date @endif</td>
  <td class="small">{{ $a->owner->name ?? '—' }}</td><td class="text-end">{{ $a->tenders_count }}</td>
  <td class="text-end text-nowrap">@if($a->path)<a href="{{ route('admin.veille.assets.download', $a) }}" class="btn btn-sm btn-light" aria-label="Télécharger : {{ $a->title }}"><i class="bi bi-download"></i></a>@endif @can('radar.documents')<a href="{{ route('admin.veille.assets.edit', $a) }}" class="btn btn-sm btn-light" aria-label="Modifier : {{ $a->title }}"><i class="bi bi-pencil"></i></a> <x-admin.delete :action="route('admin.veille.assets.destroy', $a)" confirm="Supprimer cet élément et son fichier ?" />@endcan</td></tr>
@empty<tr><td colspan="6" class="text-muted">Rien ici. Commencez par les pièces demandées dans presque tous les dossiers : registre de commerce, attestation fiscale, références.</td></tr>@endforelse
</tbody></table></div>
@endsection
