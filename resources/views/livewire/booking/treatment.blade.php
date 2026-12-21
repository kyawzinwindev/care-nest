@include('livewire.booking.heading', ['title' => 'What do you need help with?'])

@if ($this->isClosed)
    <x-ui.alert type="warning" class="mb-8">
        Online booking is closed at the moment. You can still look at treatments and prices.
        @if (config('clinic.phone'))
            To book, call {{ config('clinic.phone') }}.
        @else
            To book, please contact the clinic.
        @endif
    </x-ui.alert>
@endif

<div role="group" aria-label="Specialty" class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-10">
    @foreach (App\Enums\Specialization::cases() as $case)
        <button type="button" wire:key="specialty-{{ $case->value }}" wire:click="selectSpecialization('{{ $case->value }}')"
            aria-pressed="{{ $specialization === $case->value ? 'true' : 'false' }}"
            class="p-4 sm:p-5 rounded-2xl border text-center flex flex-col items-center justify-center gap-3 transition-colors {{ $specialization === $case->value ? 'border-blue-700 bg-blue-50 text-slate-900' : 'border-slate-300 bg-white text-slate-700 hover:border-blue-400 hover:text-blue-700' }}">
            @svg($case->icon(), 'w-7 h-7 '.($specialization === $case->value ? 'text-blue-700' : 'text-slate-600'), ['aria-hidden' => 'true'])
            <span class="text-sm font-semibold">{{ $case->label() }}</span>
        </button>
    @endforeach
</div>

@if ($specialization)
    <h2 class="text-lg font-bold text-slate-900 mb-4">{{ App\Enums\Specialization::from($specialization)->label() }} treatments</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @forelse ($this->services as $service)
            <button type="button" wire:key="service-{{ $service->id }}" wire:click="selectService({{ $service->id }})" wire:loading.attr="disabled" @disabled($this->isClosed)
                class="w-full text-left p-5 sm:p-6 rounded-2xl border bg-white transition-colors flex flex-col justify-between gap-6 enabled:hover:border-blue-500 disabled:cursor-not-allowed {{ $serviceId === $service->id ? 'border-blue-700' : 'border-slate-300' }}">
                <span>
                    <span class="block text-lg font-bold text-slate-900">{{ $service->name }}</span>
                    <span class="block text-sm text-slate-700 mt-2 leading-relaxed">{{ $service->description }}</span>
                </span>
                <span class="flex justify-between items-center w-full">
                    <span class="text-lg font-extrabold text-slate-900 font-display">THB {{ number_format($service->price, 2) }}</span>
                    @unless ($this->isClosed)
                        <span class="text-sm text-blue-700 font-semibold">Select <span aria-hidden="true">&rarr;</span></span>
                    @endunless
                </span>
            </button>
        @empty
            <p class="sm:col-span-2 p-6 rounded-2xl border border-slate-200 text-slate-600 text-sm text-center">No treatments are available in this specialty yet. Please try another.</p>
        @endforelse
    </div>
@else
    <p class="p-8 border border-dashed border-slate-300 text-slate-600 text-sm text-center rounded-2xl">Choose a specialty to see its treatments and prices.</p>
@endif
