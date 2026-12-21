{{-- A labelled Livewire input whose error is linked to it for screen readers. --}}
@props(['label', 'name', 'type' => 'text', 'hint' => null, 'wrapper' => ''])

@php($id = 'field-'.\Illuminate\Support\Str::kebab($name))

<div class="{{ $wrapper }}">
    <label for="{{ $id }}" class="block text-sm font-semibold text-slate-700 mb-2">{{ $label }}</label>
    <input id="{{ $id }}" wire:model="{{ $name }}" type="{{ $type }}"
        @error($name) aria-invalid="true" @enderror
        @if ($errors->has($name) || $hint) aria-describedby="{{ $errors->has($name) ? "$id-error" : "$id-hint" }}" @endif
        {{ $attributes->class([
            'w-full px-4 py-3 rounded-xl bg-white border text-slate-900 placeholder-slate-500 transition-colors',
            'border-slate-500' => ! $errors->has($name),
            'border-rose-600' => $errors->has($name),
        ]) }}>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-slate-600 mt-1.5">{{ $hint }}</p>
    @endif
    <x-ui.error :name="$name" :id="$id.'-error'" />
</div>
