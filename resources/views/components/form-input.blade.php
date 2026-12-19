@props(['name', 'label', 'type' => 'text'])
<div class="mb-3">
    <label class="form-label fw-semibold small" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @error($name) <div id="{{ $name }}-error" class="invalid-feedback">{{ $message }}</div> @enderror
</div>
