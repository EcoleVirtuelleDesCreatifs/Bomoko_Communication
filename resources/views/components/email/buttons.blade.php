{{-- Boutons : [[libellé, adresse], …] ; le premier est l'action principale. --}}
@props(['items'])
<table class="btns" role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;width:auto"><tr>
@foreach($items as [$label, $url])
  <td class="btn-cell" style="padding:0 10px 0 0"><a href="{{ $url }}" style="display:inline-block;padding:12px 20px;border:2px solid #3A2218;background-color:{{ $loop->first ? '#3A2218' : '#ffffff' }};color:{{ $loop->first ? '#ffffff' : '#3A2218' }};font-size:15px;line-height:20px;font-weight:bold;text-decoration:none;border-radius:6px">{{ $label }}</a></td>
@endforeach
</tr></table>
