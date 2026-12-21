@props(['title', 'subtitle' => null, 'width' => 'max-w-md'])

<div class="min-h-[75vh] flex items-center justify-center px-4 py-12">
    <div class="w-full {{ $width }} bg-white border border-slate-200 p-6 sm:p-8 rounded-2xl shadow-sm">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight font-display">{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-sm text-slate-600 mt-2">{{ $subtitle }}</p>
            @endif
        </div>

        @if (session('status'))
            <x-ui.alert class="mb-6">{{ session('status') }}</x-ui.alert>
        @endif

        {{ $slot }}
    </div>
</div>
