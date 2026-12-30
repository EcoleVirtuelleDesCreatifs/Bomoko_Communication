<x-email.layout :title="$heading" :preheader="collect($lines)->take(2)->map(fn ($l) => $l[0])->implode(' · ')" footer="Vous recevez ce message parce que votre adresse figure dans le Radar BOMOKO.">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        @foreach($lines as [$title, $text])
        <tr><td valign="top" style="padding:14px 0;border-bottom:1px solid #F1EADD;word-break:break-word">
          <p style="margin:0;font-size:16px;line-height:1.45;color:#3A2218"><strong>{{ $title }}</strong></p>
          <p style="margin:4px 0 0;font-size:14px;line-height:1.5;color:#2B2420">{{ $text }}</p>
        </td></tr>
        @endforeach
      </table>
      <x-email.buttons :items="[[$button, $link]]" />
</x-email.layout>
