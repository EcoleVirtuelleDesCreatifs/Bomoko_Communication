@extends('admin.layout')
@section('title', 'Utilisateurs')
@section('actions')<a href="{{ route('admin.utilisateurs.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvel utilisateur</a>@endsection
@section('content')
@if($inv = session('invitation'))
<div class="alert alert-warning"><strong>L'e-mail d'invitation n'a pas pu partir.</strong> Transmettez vous-même ce lien à {{ $inv['email'] }} : il est personnel, valable 7 jours et utilisable une seule fois.
  <div class="small mt-1">{{ $inv['reason'] ?? '' }}</div>
  <input class="form-control mt-2" value="{{ $inv['url'] }}" readonly aria-label="Lien d'invitation"></div>
@endif
<p class="text-muted"><strong>Administrateur</strong> : accès complet. <strong>Rédacteur</strong> : analyses, références, équipe, demandes, newsletter et SEO des pages (sans paramètres, redirections ni utilisateurs). Les demandes de contact sont envoyées uniquement à <strong>{{ \App\Support\AdminNotifier::recipients()[0] }}</strong> ; les comptes ne reçoivent aucune notification.</p>
<div class="table-a"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Dernière connexion</th><th>Actif</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
@foreach($users as $u)
  <tr><td class="fw-semibold">{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td><td class="small text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'jamais' }}</td><td>{!! $u->is_active ? '<i class="bi bi-check-lg text-success" role="img" aria-label="Oui"></i>' : '<span class="st st-spam">Désactivé</span>' !!}</td>
  <td class="text-end text-nowrap">@if(!$u->last_login_at && $u->is_active && $u->id !== auth()->id())<form method="post" action="{{ route('admin.utilisateurs.invite', $u) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="Renvoyer l'invitation" aria-label="Renvoyer l'invitation"><i class="bi bi-envelope"></i></button></form> @endif<a href="{{ route('admin.utilisateurs.edit', $u) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil"></i></a> @if($u->id !== auth()->id())<x-admin.delete :action="route('admin.utilisateurs.destroy', $u)" confirm="Supprimer ce compte ?" />@endif</td></tr>
@endforeach
</tbody></table></div></div>
@endsection
