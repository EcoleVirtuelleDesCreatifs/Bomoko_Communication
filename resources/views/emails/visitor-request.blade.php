<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;padding:0;background:#F1EADD;font-family:'Source Sans 3',Arial,sans-serif;color:#2B2420">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1EADD"><tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff">
    <tr><td style="background:#3A2218;padding:20px 28px;color:#ffffff;font-family:Montserrat,Arial,sans-serif;font-size:18px;font-weight:bold">BOMOKO</td></tr>
    <tr><td style="padding:28px">
      <h1 style="margin:0 0 4px;font-family:Montserrat,Arial,sans-serif;font-size:22px;line-height:1.3;color:#3A2218">{{ $heading }}</h1>
      <p style="margin:0 0 20px;font-size:14px;color:#6B5E55">Reçu le {{ $receivedAt }}</p>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:16px;line-height:1.5">
        @foreach($rows as $label => $value)
        <tr><td width="110" valign="top" style="padding:8px 12px 8px 0;border-bottom:1px solid #F1EADD;color:#6B5E55">{{ $label }}</td><td valign="top" style="padding:8px 0;border-bottom:1px solid #F1EADD;word-break:break-word">{{ $value }}</td></tr>
        @endforeach
      </table>
      @if($body)
      <p style="margin:24px 0 6px;font-size:14px;color:#6B5E55">Message</p>
      <p style="margin:0;font-size:16px;line-height:1.6;word-break:break-word">{!! nl2br(e($body)) !!}</p>
      @endif
      <p style="margin:28px 0 0"><a href="{{ $url }}" style="display:inline-block;background:#3A2218;color:#ffffff;text-decoration:none;font-weight:bold;font-size:16px;padding:12px 22px">{{ $button }}</a></p>
      @if($replyEmail)
      <p style="margin:16px 0 0;font-size:14px;color:#6B5E55">Répondre à cet e-mail écrit directement au visiteur.</p>
      @endif
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
