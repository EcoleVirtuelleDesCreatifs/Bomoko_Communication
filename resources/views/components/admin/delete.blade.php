@props(['action', 'label' => 'Supprimer', 'confirm' => 'Confirmer la suppression ?', 'icon' => true])
<form method="post" action="{{ $action }}" class="d-inline" data-confirm="{{ $confirm }}">
  @csrf @method('DELETE')
  <button class="btn btn-sm btn-outline-danger" title="{{ $label }}" aria-label="{{ $label }}">@if($icon)<i class="bi bi-trash"></i>@else{{ $label }}@endif</button>
</form>
