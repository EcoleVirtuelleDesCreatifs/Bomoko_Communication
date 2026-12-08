<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Connexion · BOMOKO</title>
<link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/admin/admin.css') }}" rel="stylesheet">
</head>
<body class="adm-login">
  <main class="login-card">
    <img src="{{ asset('assets/img/logo/bomoko-logo.svg') }}" alt="BOMOKO" width="170" height="35" class="mb-4">
    <h1 class="h4 mb-1">Tableau de bord</h1>
    <p class="text-muted mb-4">Connectez-vous pour gérer le site.</p>
    @if(session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
    <form method="post" action="{{ route('admin.login.attempt') }}">
      @csrf
      <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
      <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"><label class="form-check-label" for="remember">Rester connecté·e</label></div>
      <button class="btn btn-brun w-100 py-2">Se connecter <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <a href="{{ route('home') }}" class="d-block text-center small mt-4 text-muted">← Retour au site</a>
  </main>
</body>
</html>
