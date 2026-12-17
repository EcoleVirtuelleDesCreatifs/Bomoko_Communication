<x-email.layout :title="$heading" :preheader="$preheader" footer="Vous recevez cet e-mail parce que vous êtes destinataire des notifications du site BOMOKO.">
      <p style="margin:6px 0 0;font-size:14px;color:#6B5E55">{{ $receivedAt }}</p>
      @if($intro)<p style="margin:20px 0 0">{{ $intro }}</p>@endif
      @if($body)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px"><tr><td bgcolor="#FAF7F1" style="background-color:#FAF7F1;padding:20px 24px;font-size:17px;line-height:1.6;word-break:break-word">{!! nl2br(e($body)) !!}</td></tr></table>
      @endif
      <x-email.buttons :items="$buttons" />
      @foreach($groups as $name => $rows)
      <h2 style="margin:32px 0 4px;font-family:Montserrat,'Segoe UI',Helvetica,Arial,sans-serif;font-size:16px;line-height:1.4;font-weight:bold;color:#3A2218">{{ $name }}</h2>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:15px;line-height:1.5">
        @foreach($rows as $label => $value)
        <tr><td width="112" valign="top" style="width:112px;padding:9px 12px 9px 0;border-bottom:1px solid #F1EADD;color:#6B5E55">{{ $label }}</td><td valign="top" style="padding:9px 0;border-bottom:1px solid #F1EADD;word-break:break-word">@if($label === 'E-mail')<a href="mailto:{{ $value }}" style="color:#765A0C">{{ $value }}</a>@elseif($label === 'Téléphone')<a href="tel:{{ preg_replace('/[^\d+]/', '', $value) }}" style="color:#765A0C">{{ $value }}</a>@else{{ $value }}@endif</td></tr>
        @endforeach
      </table>
      @endforeach
</x-email.layout>
