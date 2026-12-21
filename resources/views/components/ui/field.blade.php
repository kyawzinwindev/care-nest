{{-- A labelled Livewire input whose error is linked to it for screen readers. --}}
@props(['label', 'name', 'type' => 'text', 'hint' => null, 'wrapper' => ''])

@php($id = 'field-'.\Illuminate\Support\Str::kebab($name))

<div class="{{ $wrapper }}">
    <label for="{{ $id }}" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">{{ $label }}</label>
    <input id="{{ $id }}" wire:model="{{ $name }}" type="{{ $type }}"
        @error($name) aria-invalid="true" @enderror
        @if ($errors->has($name) || $hint) aria-describedby="{{ $errors->has($name) ? "$id-error" : "$id-hint" }}" @endif
        {{ $attributes->class([
            'w-full px-4 py-3 rounded-xl bg-slate-950 border text-slate-100 placeholder-slate-400/70 transition-colors',
            'border-slate-700' => ! $errors->has($name),
            'border-rose-500' => $errors->has($name),
        ]) }}>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-slate-400 mt-1.5">{{ $hint }}</p>
    @endif
    <x-ui.error :name="$name" :id="$id.'-error'" />
</div>
