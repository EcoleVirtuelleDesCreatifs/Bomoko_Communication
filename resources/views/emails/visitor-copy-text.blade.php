{!! $heading !!}

{!! $greeting !!}

{!! $intro !!}
@if($body)

{!! $body !!}
@endif
@if($rows)

@foreach($rows as $label => $value)
{!! $label !!}{{ $english ? ':' : ' :' }} {!! $value !!}
@endforeach
@endif

{!! $closing !!}
@foreach($buttons as [$label, $url])

{!! $label !!}{{ $english ? ':' : ' :' }} {!! $url !!}
@endforeach

{!! $english ? 'The BOMOKO team' : "L'équipe BOMOKO" !!}

{!! $footer !!}
@if($unsubscribeUrl)
{{ $english ? 'Unsubscribe:' : 'Se désinscrire :' }} {!! $unsubscribeUrl !!}
@endif
