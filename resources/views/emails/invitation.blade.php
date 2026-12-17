<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Votre accès au tableau de bord</title></head>
<body style="margin:0;padding:0;background:#F1EADD;font-family:'Source Sans 3',Arial,sans-serif;color:#2B2420">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1EADD"><tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff">
    <tr><td style="background:#3A2218;padding:20px 28px;color:#ffffff;font-family:Montserrat,Arial,sans-serif;font-size:18px;font-weight:bold">BOMOKO</td></tr>
    <tr><td style="padding:28px;font-size:16px;line-height:1.6">
      <h1 style="margin:0 0 16px;font-family:Montserrat,Arial,sans-serif;font-size:22px;line-height:1.3;color:#3A2218">Bonjour {{ $user->name }},</h1>
      <p style="margin:0 0 16px">{{ $by }} vous a ouvert un accès au tableau de bord du site BOMOKO, avec le rôle {{ \App\Models\User::ROLES[$user->role] ?? $user->role }}.</p>
      <p style="margin:0 0 24px">Il vous reste à choisir votre mot de passe. Votre identifiant est {{ $user->email }}.</p>
      <p style="margin:0 0 24px"><a href="{{ $url }}" style="display:inline-block;background:#3A2218;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px">Choisir mon mot de passe</a></p>
      <p style="margin:0;font-size:14px;color:#6B5E55">Ce lien est personnel, valable 7 jours et utilisable une seule fois. Si vous n'attendiez pas cette invitation, ignorez cet e-mail.</p>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
