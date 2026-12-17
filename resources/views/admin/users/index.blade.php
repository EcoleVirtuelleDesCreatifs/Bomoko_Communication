@extends('admin.layout')
@section('title', 'Utilisateurs')
@section('actions')<a href="{{ route('admin.utilisateurs.create') }}" class="btn btn-sm btn-brun"><i class="bi bi-plus-lg me-1"></i>Nouvel utilisateur</a>@endsection
@section('content')
<p class="text-muted"><strong>Administrateur</strong> : accès complet, et un e-mail à chaque demande reçue sur le site. <strong>Rédacteur</strong> : analyses, références, équipe, demandes, newsletter et SEO des pages (sans paramètres, redirections ni utilisateurs).</p>
<div class="table-a"><table class="table table-hover"><thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Dernière connexion</th><th>Actif</th><th></th></tr></thead><tbody>
@foreach($users as $u)
  <tr><td class="fw-semibold">{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td><td class="small text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'jamais' }}</td><td>{!! $u->is_active ? '<i class="bi bi-check-lg text-success"></i>' : '<span class="st st-spam">Désactivé</span>' !!}</td>
  <td class="text-end text-nowrap"><a href="{{ route('admin.utilisateurs.edit', $u) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a> @if($u->id !== auth()->id())<x-admin.delete :action="route('admin.utilisateurs.destroy', $u)" confirm="Supprimer ce compte ?" />@endif</td></tr>
@endforeach
</tbody></table></div>
@endsection
