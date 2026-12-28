@extends('admin.layout')
@section('title', 'Analyses')
@section('actions')<a href="{{ route('admin.articles.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvelle analyse</a>@endsection
@section('content')
<form class="row g-2 mb-3">
  <div class="col-md-5"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Rechercher un titre…" aria-label="Rechercher un titre"></div>
  <div class="col-6 col-md-3"><select name="rubrique" aria-label="Rubrique" class="form-select"><option value="">Toutes les rubriques</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('rubrique') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><select name="statut" aria-label="Statut" class="form-select"><option value="">Tous les statuts</option><option value="published" @selected(request('statut') === 'published')>Publiées</option><option value="draft" @selected(request('statut') === 'draft')>Brouillons</option></select></div>
  <div class="col-md-2"><button class="btn btn-light w-100"><i class="bi bi-funnel me-1"></i>Filtrer</button></div>
</form>
<div class="table-a"><div class="table-responsive"><table class="table table-hover">
  <thead><tr><th><span class="visually-hidden">Image</span></th><th>Titre</th><th>Rubrique</th><th>Statut</th><th class="text-center">SEO</th><th class="text-end">Vues</th><th>Date</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
  <tbody>
  @forelse($articles as $a)
    @php $sc = $a->seoScore()['score']; $st = $a->status === 'published' && $a->published_at?->isFuture() ? 'scheduled' : $a->status; @endphp
    <tr>
      <td>@if($a->cover_image)<img src="{{ $a->coverUrl(200) }}" class="thumb-s" alt="">@else<div class="thumb-s"></div>@endif</td>
      <td><a href="{{ route('admin.articles.edit', $a) }}" class="fw-semibold text-decoration-none">{{ $a->title }}</a>@if($a->is_featured) <span class="badge text-bg-warning">À la une</span>@endif<div class="small text-muted">/analyses/{{ $a->slug }}</div></td>
      <td class="small">{{ $a->category?->name ?? '—' }}</td>
      <td><span class="st st-{{ $st }}">{{ ['published' => 'Publiée', 'draft' => 'Brouillon', 'scheduled' => 'Programmée'][$st] }}</span></td>
      <td class="text-center"><x-admin.score :score="$sc" /></td>
      <td class="text-end">{{ $a->views }}</td>
      <td class="small text-muted text-nowrap">{{ $a->published_at?->format('d/m/Y') }}</td>
      <td class="text-end text-nowrap">
        <a href="{{ $a->url() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="Voir" aria-label="Voir"><i class="bi bi-eye"></i></a>
        <a href="{{ route('admin.articles.edit', $a) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
        <x-admin.delete :action="route('admin.articles.destroy', $a)" confirm="Supprimer définitivement cette analyse ?" />
      </td>
    </tr>
  @empty
    <tr><td colspan="8" class="empty"><i class="bi bi-journal-text"></i>Aucune analyse. <a href="{{ route('admin.articles.create') }}">Rédiger la première</a>.</td></tr>
  @endforelse
  </tbody>
</table></div></div>
<div class="mt-3">{{ $articles->links() }}</div>
@endsection
