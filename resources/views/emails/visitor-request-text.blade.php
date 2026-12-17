{!! $heading !!}
Reçu le {!! $receivedAt !!}

@foreach($rows as $label => $value)
{!! $label !!} : {!! $value !!}
@endforeach
@if($body)

{!! $body !!}
@endif

{!! $button !!} : {!! $url !!}
