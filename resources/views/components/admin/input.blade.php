@props(['name', 'label', 'value' => null, 'type' => 'text', 'help' => null, 'counter' => null, 'col' => null])
@php $id = 'f-' . str_replace(['[', ']', '.'], '-', $name); $val = old($name, $value); @endphp
<div class="{{ $col ?? 'mb-3' }}">
  <label class="form-label" for="{{ $id }}">{{ $label }}</label>
  <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if($type !== 'file' && $type !== 'password') value="{{ $val }}" @endif
    {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }} @if($counter) data-counter="{{ $counter }}" @endif>
  @if($counter)<div class="form-text counter" data-for="{{ $id }}"></div>@endif
  @if($help)<div class="form-text">{!! $help !!}</div>@endif
  @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
