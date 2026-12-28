@extends('admin.layout')
@section('title', 'Newsletter')
@section('actions')<a href="{{ route('admin.newsletter.export') }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Exporter les actifs (CSV)</a>@endsection
@section('content')
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-people"></i></div><div class="n">{{ $active }}</div><div class="l">abonné·e·s actifs</div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi"><div class="ic"><i class="bi bi-graph-up"></i></div><div class="n">+{{ $month }}</div><div class="l">sur 30 jours</div></div></div>
  <div class="col-lg-6"><form method="post" action="{{ route('admin.newsletter.store') }}" class="card-a h-100">@csrf
    <label class="form-label" for="f-emails">Importer des adresses</label><div class="input-group"><textarea name="emails" id="f-emails" class="form-control" rows="1" placeholder="une@adresse.ci, autre@adresse.com…"></textarea><button class="btn btn-brun">Importer</button></div>
    <div class="form-text">L'export CSV contient le lien de désinscription de chaque abonné·e, à insérer dans vos envois (Brevo, Mailchimp…).</div></form></div>
</div>
<form class="d-flex gap-2 mb-3"><input class="form-control form-control-sm" style="max-width:280px" name="q" value="{{ request('q') }}" placeholder="Rechercher une adresse" aria-label="Rechercher une adresse"><select name="statut" aria-label="Statut" class="form-select form-select-sm" style="max-width:180px" onchange="this.form.submit()"><option value="">Tous</option><option value="active" @selected(request('statut') === 'active')>Actifs</option><option value="unsubscribed" @selected(request('statut') === 'unsubscribed')>Désinscrits</option></select></form>
<div class="table-a"><table class="table table-hover"><thead><tr><th>E-mail</th><th>Statut</th><th>Source</th><th>Inscription</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
@forelse($subscribers as $s)
  <tr><td>{{ $s->email }}</td><td><span class="st st-{{ $s->status }}">{{ $s->status === 'active' ? 'Actif' : 'Désinscrit' }}</span></td><td class="small">{{ $s->source }}</td><td class="small text-muted">{{ $s->created_at->format('d/m/Y') }}</td><td class="text-end"><x-admin.delete :action="route('admin.newsletter.destroy', $s)" confirm="Supprimer cette adresse ?" /></td></tr>
@empty <tr><td colspan="5" class="empty"><i class="bi bi-envelope-paper"></i>Aucun abonné pour l'instant.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-3">{{ $subscribers->links() }}</div>
@endsection
