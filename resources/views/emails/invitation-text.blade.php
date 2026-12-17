Bonjour {!! $user->name !!},

{!! $by !!} vous a ouvert un accès au tableau de bord du site BOMOKO, avec le rôle {!! \App\Models\User::ROLES[$user->role] ?? $user->role !!}.

Il vous reste à choisir votre mot de passe. Votre identifiant est {!! $user->email !!}.

Choisir mon mot de passe : {!! $url !!}

Ce lien est personnel, valable 3 jours et utilisable une seule fois. Si vous n'attendiez pas cette invitation, ignorez cet e-mail.
