<x-email.layout :title="$heading" :preheader="collect($groups)->flatten()->take(2)->map(fn ($t) => $t->title)->implode(' · ')" footer="Vous recevez cette liste parce que votre adresse figure dans les réglages du Radar BOMOKO.">
      <p style="margin:6px 0 0;font-size:14px;color:#6B5E55">Afrique subsaharienne, Radar BOMOKO, {{ $alert ? ($reminder ? 'rappel du ' : 'alerte du ') . now()->locale('fr')->isoFormat('D MMMM YYYY [à] HH[h]mm') : 'semaine du ' . now()->locale('fr')->isoFormat('D MMMM YYYY') }}</p>
      @if(!$total)<p style="margin:20px 0 0">Le Radar BOMOKO a bien fonctionné, mais aucun nouvel avis ne correspond à vos mots-clés cette semaine.</p>@endif
      @foreach($groups as $name => $tenders)
      <h2 style="margin:32px 0 4px;font-family:Montserrat,'Segoe UI',Helvetica,Arial,sans-serif;font-size:16px;line-height:1.4;font-weight:bold;color:#3A2218">{{ $name }} ({{ $tenders->count() }})</h2>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        @foreach($tenders as $t)
        <tr><td valign="top" style="padding:16px 0;border-bottom:1px solid #F1EADD;word-break:break-word">
          <p style="margin:0 0 4px;font-size:13px;line-height:1.5;color:#6B5E55"><strong style="color:#765A0C">{{ $t->countryName() }}</strong>@if($t->buyer) · {{ $t->buyer }}@endif</p>
          <p style="margin:0;font-size:16px;line-height:1.45"><a href="{{ $t->url }}" style="color:#3A2218;font-weight:bold">{{ \Illuminate\Support\Str::limit($t->title, 260) }}</a></p>
          @if(isset($notes[$t->id]))<p style="margin:6px 0 0;font-size:14px;line-height:1.5;color:#B3261E"><strong>{{ $notes[$t->id] }}</strong></p>@endif
          <p style="margin:6px 0 0;font-size:14px;line-height:1.5;color:#2B2420">{{ $t->publishedLabel() }}</p>
          <p style="margin:2px 0 0;font-size:14px;line-height:1.5;color:#2B2420">@if($t->deadline_at)Date limite : <strong>{{ $t->deadline_at->locale('fr')->isoFormat('D MMMM YYYY') }}</strong> ({{ mb_strtolower($t->deadlineLabel()) }})@else Date limite à vérifier sur le site @endif</p>
          <p style="margin:2px 0 0;font-size:13px;line-height:1.5;color:#6B5E55">{{ $t->source->name }}@if($t->reference) · réf. {{ $t->reference }}@endif</p>
          <p style="margin:2px 0 0;font-size:13px;line-height:1.5;color:#6B5E55">{{ \App\Support\Veille\Scorer::CLASSES[$t->relevance] }}, pertinence {{ $t->score }} sur 100. {{ \App\Models\Tender::ELIGIBILITY[$t->eligibility][0] }}. <a href="{{ route('admin.veille.show', $t) }}" style="color:#765A0C">Voir la fiche</a></p>
        </td></tr>
        @endforeach
      </table>
      @endforeach
      @if($more)<p style="margin:20px 0 0">Et {{ $more }} autre(s) offre(s) dans le tableau de bord.</p>@endif
      <x-email.buttons :items="[['Ouvrir le Radar BOMOKO', route('admin.veille.index')]]" />
      <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#6B5E55">Vérifiez toujours les dates et les conditions sur le site officiel avant de répondre.@if($broken) Sources non lues cette semaine : {{ implode(', ', array_slice($broken, 0, 8)) }}{{ count($broken) > 8 ? ' et ' . (count($broken) - 8) . ' autres' : '' }}.@endif</p>
</x-email.layout>
