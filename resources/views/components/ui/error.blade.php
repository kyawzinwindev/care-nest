@props(['name', 'id' => null])

@error($name)
    <p role="alert" @if ($id) id="{{ $id }}" @endif class="text-xs text-rose-700 mt-1.5">{{ $message }}</p>
@enderror
