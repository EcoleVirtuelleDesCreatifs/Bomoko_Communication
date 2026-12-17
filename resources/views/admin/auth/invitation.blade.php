<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Invitation · BOMOKO</title>
<link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/admin/admin.css') }}" rel="stylesheet">
</head>
<body class="adm-login">
  <main class="login-card">
    <img src="{{ asset('assets/img/logo/bomoko-logo.svg') }}" alt="BOMOKO" width="170" height="35" class="mb-4">
@if($user)
    <h1 class="h4 mb-1">Bienvenue {{ $user->name }}</h1>
    <p class="text-muted mb-4">Choisissez votre mot de passe pour accéder au tableau de bord.</p>
    <form method="post" action="{{ route('admin.invitation.accept', [$user, $token]) }}">
      @csrf
      <div class="mb-3"><label class="form-label" for="email">Votre identifiant</label><input class="form-control" type="email" id="email" value="{{ $user->email }}" readonly autocomplete="username"></div>
      <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" minlength="8" maxlength="72" required autofocus autocomplete="new-password" aria-describedby="pwHelp">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text" id="pwHelp">8 caractères minimum.</div></div>
      <div class="mb-4"><label class="form-label" for="password_confirmation">Confirmez le mot de passe</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password"></div>
      <button class="btn btn-brun w-100 py-2">Enregistrer et me connecter <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
@else
    <h1 class="h4 mb-1">Ce lien n'est plus valable</h1>
    <p class="text-muted mb-4">Il a expiré ou a déjà servi. Demandez une nouvelle invitation à un administrateur du site, ou connectez-vous si votre mot de passe est déjà choisi.</p>
    <a href="{{ route('admin.login') }}" class="btn btn-brun w-100 py-2">Aller à la connexion</a>
@endif
    <a href="{{ route('home') }}" class="d-block text-center small mt-4 text-muted">← Retour au site</a>
  </main>
</body>
</html>
