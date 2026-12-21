@php($demo = \App\Support\DemoMode::active())

@include('livewire.booking.heading', ['title' => 'Payment', 'back' => 'Your details'])

@if ($this->isClosed)
    <x-ui.alert type="warning">Online payment is not available right now. Please contact the clinic to book.</x-ui.alert>
@else
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-8">
            <section aria-labelledby="pay-title">
                <h2 id="pay-title" class="text-lg font-bold text-white mb-4">1. Send THB {{ number_format($this->selectedService?->price ?? 0, 2) }}</h2>

                @if (count($this->paymentOptions) > 1)
                    <label for="payment-method" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Payment method</label>
                    <select id="payment-method" wire:model.live="paymentMethod" class="w-full mb-4 px-4 py-3.5 rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                        @foreach ($this->paymentOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
                <x-ui.error name="paymentMethod" />

                <div class="p-6 rounded-2xl bg-slate-950/60 border border-slate-800 text-center space-y-3">
                    @if ($demo)
                        @svg('heroicon-o-qr-code', 'w-16 h-16 mx-auto text-amber-300', ['aria-hidden' => 'true'])
                        <p class="text-sm text-slate-300">This is a demo, so there is nothing to pay. A real clinic's PromptPay code or bank details appear here.</p>
                    @elseif ($paymentMethod === App\Enums\PaymentMethod::QR->value)
                        <p class="text-sm text-slate-300">Scan this PromptPay QR with your banking app</p>
                        <img src="{{ $this->promptPayQr }}" alt="PromptPay QR code for THB {{ number_format($this->selectedService?->price ?? 0, 2) }}" class="mx-auto w-52 h-52 bg-white p-2 rounded-xl">
                    @else
                        <p class="text-sm text-slate-300">{{ config('clinic.payment.bank_name') }}</p>
                        <p class="text-xl font-bold text-white font-mono select-all">{{ config('clinic.payment.account_number') }}</p>
                        <p class="text-sm text-slate-300">{{ config('clinic.payment.account_name') }}</p>
                    @endif
                </div>
            </section>

            <section aria-labelledby="receipt-title">
                <h2 id="receipt-title" class="text-lg font-bold text-white mb-4">2. Add your receipt</h2>

                @if ($demo)
                    <x-ui.button wire:click="$set('useSampleReceipt', true)" variant="secondary" class="w-full mb-4">
                        {{ $useSampleReceipt ? 'Sample receipt added' : 'Use a sample receipt' }}
                    </x-ui.button>
                @endif

                <label x-data="{ over: false }"
                    x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false"
                    x-on:drop.prevent="over = false; if ($event.dataTransfer.files.length) { $refs.file.files = $event.dataTransfer.files; $refs.file.dispatchEvent(new Event('change', { bubbles: true })) }"
                    :class="over ? 'border-cyan-400 bg-cyan-500/10' : 'border-slate-700'"
                    class="block px-6 py-8 border-2 border-dashed rounded-2xl text-center cursor-pointer hover:border-cyan-500/60 focus-within:outline-2 focus-within:outline-cyan-300">
                    @svg('heroicon-o-photo', 'w-10 h-10 mx-auto text-slate-400 mb-2', ['aria-hidden' => 'true'])
                    <span class="block text-sm text-slate-200"><span class="font-semibold text-cyan-300">Choose a picture</span> of your receipt, or drop it here</span>
                    <span class="block text-xs text-slate-400 mt-1">PNG, JPG or GIF, up to 5 MB</span>
                    <input x-ref="file" x-on:click="$el.value = null" id="screenshot-upload" wire:model="screenshot" type="file" accept="image/*" class="sr-only" @error('screenshot') aria-invalid="true" aria-describedby="screenshot-error" @enderror>
                </label>
                <p wire:loading.flex wire:target="screenshot" role="status" class="mt-3 items-center gap-2 text-sm text-slate-300"><x-ui.spinner /> Uploading...</p>
                <x-ui.error name="screenshot" id="screenshot-error" />

                @if ($screenshot && ! $errors->has('screenshot'))
                    <div class="mt-4 p-4 bg-slate-950 border border-slate-800 rounded-xl flex items-center justify-between gap-4 text-sm">
                        <span class="text-slate-300 min-w-0 truncate">Added: <strong class="text-white">{{ $screenshot->getClientOriginalName() }}</strong></span>
                        <button type="button" wire:click="$set('screenshot', null)" class="py-1 text-rose-300 hover:text-rose-200 font-semibold">Remove</button>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-4">
            @include('livewire.booking.summary')
            {{-- Never disabled by the server: Livewire would restore that state after an upload finishes. --}}
            <x-ui.button wire:click="submitBooking" loading="submitBooking, screenshot" loading-text="Please wait..." class="w-full">Complete booking</x-ui.button>
            <p class="text-xs text-slate-400 text-center">The clinic checks your receipt, then confirms your visit.</p>
        </div>
    </div>
@endif
