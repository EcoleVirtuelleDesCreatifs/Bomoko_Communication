@if(!$ready)
<div class="card-a radar-warn mb-3"><strong>Aucune expertise n'est encore validée : aucune alerte ne part.</strong>
  <p class="mb-2">Le radar cherche et classe les marchés, mais tout reste « À vérifier » tant que BOMOKO n'a pas confirmé ce qu'elle sait faire.</p>
  @if(auth()->user()->radar('decide'))<a href="{{ route('admin.veille.catalogue') }}" class="btn btn-sm btn-brun">Valider le catalogue ({{ $pending }} prestations)</a>@else<span class="small text-muted">La direction ou un administrateur doit valider le catalogue.</span>@endif</div>
@endif
