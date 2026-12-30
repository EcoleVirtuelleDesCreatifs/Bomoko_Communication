{!! $heading !!}
@if(!$total)

Le Radar BOMOKO a bien fonctionné, mais aucun nouvel avis ne correspond à vos mots-clés cette semaine.
@endif
@foreach($groups as $name => $tenders)

{!! mb_strtoupper($name) !!}
@foreach($tenders as $t)

{!! $t->countryName() !!} : {!! $t->title !!}
{!! $t->publishedLabel('DD/MM/YYYY') !!}
{!! $t->deadline_at ? 'Date limite : ' . $t->deadline_at->format('d/m/Y') : 'Date limite à vérifier sur le site' !!}
{!! isset($notes[$t->id]) ? $notes[$t->id] . "\n" : '' !!}{!! $t->url !!}
@endforeach
@endforeach

Radar BOMOKO : {!! route('admin.veille.index') !!}
