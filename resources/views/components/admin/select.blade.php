@props(['name', 'label', 'options' => [], 'value' => null, 'empty' => null, 'help' => null])
@php $val = (string) old($name, $value); @endphp
<div class="mb-3">
  <label class="form-label" for="f-{{ $name }}">{{ $label }}</label>
  <select name="{{ $name }}" id="f-{{ $name }}" {{ $attributes->merge(['class' => 'form-select' . ($errors->has($name) ? ' is-invalid' : '')]) }}>
    @if($empty !== null)<option value="">{{ $empty }}</option>@endif
    @foreach($options as $k => $v)<option value="{{ $k }}" @selected($val === (string) $k)>{{ $v }}</option>@endforeach
  </select>
  @if($help)<div class="form-text">{!! $help !!}</div>@endif
  @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
