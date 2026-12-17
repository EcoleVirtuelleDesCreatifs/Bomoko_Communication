{!! $heading !!}
{!! $receivedAt !!}
@if($intro)

{!! $intro !!}
@endif
@if($body)

{!! $body !!}
@endif
@foreach($groups as $name => $rows)

{!! mb_strtoupper($name) !!}
@foreach($rows as $label => $value)
{!! $label !!} : {!! $value !!}
@endforeach
@endforeach

{!! $button !!} : {!! $url !!}
