<x-email.layout title="Votre accès au tableau de bord" preheader="Choisissez votre mot de passe pour activer votre compte. Lien valable 7 jours.">
      <p style="margin:20px 0 0">Bonjour {{ $user->name }},</p>
      <p style="margin:14px 0 0">{{ $by }} vous a ouvert un accès au tableau de bord du site BOMOKO. Il vous reste à choisir votre mot de passe pour vous connecter.</p>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px;font-size:15px;line-height:1.5">
        <tr><td width="112" valign="top" style="width:112px;padding:9px 12px 9px 0;border-bottom:1px solid #F1EADD;color:#6B5E55">Identifiant</td><td valign="top" style="padding:9px 0;border-bottom:1px solid #F1EADD;word-break:break-word">{{ $user->email }}</td></tr>
        <tr><td valign="top" style="padding:9px 12px 9px 0;border-bottom:1px solid #F1EADD;color:#6B5E55">Rôle</td><td valign="top" style="padding:9px 0;border-bottom:1px solid #F1EADD">{{ \App\Models\User::ROLES[$user->role] ?? $user->role }}</td></tr>
      </table>
      <x-email.buttons :items="[['Choisir mon mot de passe', $url]]" />
      <p style="margin:24px 0 0;font-size:14px;color:#6B5E55">Ce lien est personnel, valable 7 jours et utilisable une seule fois. Si vous n'attendiez pas cette invitation, ignorez cet e-mail.</p>
      <p style="margin:14px 0 0;font-size:14px;color:#6B5E55">Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br><a href="{{ $url }}" style="color:#765A0C;word-break:break-all">{{ $url }}</a></p>
</x-email.layout>
