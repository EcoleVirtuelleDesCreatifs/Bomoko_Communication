<x-email.layout :title="$heading" :preheader="$intro" :footer="$footer" :unsubscribe="$unsubscribeUrl" :english="$english">
      <p style="margin:20px 0 0">{{ $greeting }}</p>
      <p style="margin:14px 0 0">{{ $intro }}</p>
      @if($body)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px"><tr><td bgcolor="#FAF7F1" style="background-color:#FAF7F1;padding:20px 24px;line-height:1.6;word-break:break-word">{!! nl2br(e($body)) !!}</td></tr></table>
      @endif
      @if($rows)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px;font-size:15px;line-height:1.5">
        @foreach($rows as $label => $value)
        <tr><td width="112" valign="top" style="width:112px;padding:9px 12px 9px 0;border-bottom:1px solid #F1EADD;color:#6B5E55">{{ $label }}</td><td valign="top" style="padding:9px 0;border-bottom:1px solid #F1EADD;word-break:break-word">{{ $value }}</td></tr>
        @endforeach
      </table>
      @endif
      @if($closing)<p style="margin:24px 0 0">{{ $closing }}</p>@endif
      @if($buttons)<x-email.buttons :items="$buttons" />@endif
      <p style="margin:24px 0 0">{{ $english ? 'The BOMOKO team' : "L'équipe BOMOKO" }}</p>
</x-email.layout>
