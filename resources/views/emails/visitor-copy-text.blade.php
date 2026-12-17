{!! $heading !!}

{!! $greeting !!}

{!! $intro !!}
@if($body)

{!! $body !!}
@endif
@if($rows)

@foreach($rows as $label => $value)
{!! $label !!} : {!! $value !!}
@endforeach
@endif

{!! $closing !!}
@foreach($buttons as [$label, $url])

{!! $label !!} : {!! $url !!}
@endforeach

L'équipe BOMOKO

{!! $footer !!}
@if($unsubscribeUrl)
Se désinscrire : {!! $unsubscribeUrl !!}
@endif
