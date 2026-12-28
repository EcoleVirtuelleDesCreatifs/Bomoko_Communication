{{-- Gabarit commun des e-mails : tableaux et styles en ligne, pour un rendu identique dans Gmail, Outlook et Apple Mail. --}}
@props(['title', 'preheader' => '', 'footer' => '', 'unsubscribe' => null, 'english' => false])
<!DOCTYPE html>
<html lang="{{ $english ? 'en' : 'fr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">
<title>{{ $title }}</title>
<style>
  @media (max-width: 520px) {
    .px { padding-left: 22px !important; padding-right: 22px !important; }
    .outer { padding: 0 !important; }
    .btns, .btns tbody, .btns tr { display: block !important; width: 100% !important; }
    .btn-cell { display: block !important; width: 100% !important; padding: 0 0 10px !important; }
    .btn-cell a { display: block !important; text-align: center !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:#F1EADD;-webkit-text-size-adjust:100%">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#F1EADD;font-size:1px;line-height:1px">{{ $preheader }}{!! str_repeat('&#8199;&#847; ', 60) !!}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F1EADD" style="background-color:#F1EADD"><tr><td class="outer" align="center" style="padding:32px 12px">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;font-family:'Source Sans 3','Segoe UI',Helvetica,Arial,sans-serif;color:#2B2420">
    <tr><td class="px" bgcolor="#3A2218" style="background-color:#3A2218;padding:26px 40px;border-bottom:4px solid #C49D29">
      <a href="{{ route('home') }}" style="text-decoration:none;color:#ffffff;font-size:22px;font-weight:bold"><img src="{{ asset('assets/img/email/logo-bomoko-blanc.png') }}" width="160" height="33" alt="BOMOKO" style="display:block;border:0;color:#ffffff;font-size:22px;font-weight:bold"></a>
    </td></tr>
    <tr><td class="px" bgcolor="#ffffff" style="background-color:#ffffff;padding:36px 40px 40px;font-size:16px;line-height:1.6">
      <h1 style="margin:0;font-family:Montserrat,'Segoe UI',Helvetica,Arial,sans-serif;font-size:24px;line-height:1.3;font-weight:bold;color:#3A2218">{{ $title }}</h1>
      {{ $slot }}
    </td></tr>
    <tr><td class="px" style="padding:24px 40px 32px;font-size:13px;line-height:1.6;color:#6B5E55">
      @if($footer)<p style="margin:0 0 10px">{{ $footer }}@if($unsubscribe) <a href="{{ $unsubscribe }}" style="color:#765A0C">{{ $english ? 'unsubscribe' : 'se désinscrire' }}</a>.@endif</p>@endif
      <p style="margin:0"><strong style="color:#3A2218">BOMOKO</strong>, {{ $english ? 'communication agency' : 'agence de communication' }}<br>{{ setting('address') }}, {{ setting('city') }}<br><a href="{{ route('home') }}" style="color:#765A0C">{{ parse_url(route('home'), PHP_URL_HOST) }}</a></p>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
