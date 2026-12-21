@include('livewire.booking.heading', ['title' => 'Your details', 'back' => 'Date and time'])

@if ($this->hasReachedPendingLimit)
    <x-ui.alert type="warning" class="mb-6">You already have the maximum number of bookings awaiting review. You can book again once the clinic has confirmed one, or you cancel one. <a href="{{ route('appointments') }}" class="font-semibold underline underline-offset-4">View my appointments</a></x-ui.alert>
@endif

<form wire:submit="goToStep(5)" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 space-y-6">
        @guest
            <div role="group" aria-label="Account" class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200">
                @foreach (['New patient' => false, 'I have an account' => true] as $label => $value)
                    <button type="button" wire:click="$set('isLogin', {{ $value ? 'true' : 'false' }})" aria-pressed="{{ $isLogin === $value ? 'true' : 'false' }}"
                        class="py-2.5 px-2 rounded-lg text-sm font-semibold {{ $isLogin === $value ? 'bg-white text-navy-800 shadow-sm' : 'text-slate-600 hover:text-navy-700' }}">{{ $label }}</button>
                @endforeach
            </div>
        @endguest

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @guest
                @if ($isLogin)
                    <x-ui.field label="Email address" name="loginEmail" type="email" wrapper="sm:col-span-2" autocomplete="username" />
                    <x-ui.field label="Password" name="loginPassword" type="password" wrapper="sm:col-span-2" autocomplete="current-password" />
                    <p class="sm:col-span-2 text-sm"><a href="{{ route('password.request') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Forgot your password?</a></p>
                @else
                    <x-ui.field label="Full name" name="registerName" wrapper="sm:col-span-2" autocomplete="name" />
                    <x-ui.field label="Email address" name="registerEmail" type="email" hint="We send your confirmation here" autocomplete="username" />
                    <x-ui.field label="Password" name="registerPassword" type="password" hint="At least 8 characters" autocomplete="new-password" />
                @endif
            @else
                <h2 class="sm:col-span-2 text-lg font-bold text-slate-900">Patient Details</h2>
            @endguest

            @if (auth()->check() || ! $isLogin)
                <x-ui.field label="Date of birth" name="dob" type="date" wrapper="sm:col-span-2" autocomplete="bday" />
                <x-ui.field label="Weight (kg)" name="weight" type="number" step="0.1" inputmode="decimal" />
                <x-ui.field label="Height (cm)" name="height" type="number" step="0.1" inputmode="decimal" />
            @endif
        </div>
    </div>

    <div class="space-y-4">
        @include('livewire.booking.summary')
        <x-ui.button type="submit" loading="goToStep" loading-text="Checking..." :disabled="$this->hasReachedPendingLimit" class="w-full">Continue to payment</x-ui.button>
    </div>
</form>
