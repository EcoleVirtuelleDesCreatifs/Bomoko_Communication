@props(['name', 'label', 'value' => null, 'rows' => 3, 'help' => null, 'counter' => null])
@php $id = 'f-' . $name; @endphp
<div class="mb-3">
  <label class="form-label" for="{{ $id }}">{{ $label }}</label>
  <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }} @if($counter) data-counter="{{ $counter }}" @endif>{{ old($name, $value) }}</textarea>
  @if($counter)<div class="form-text counter" data-for="{{ $id }}"></div>@endif
  @if($help)<div class="form-text">{!! $help !!}</div>@endif
  @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
