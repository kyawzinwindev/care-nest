<x-layouts.app title="Confirm your email">
    <x-ui.auth-card title="Confirm your email">
        <p class="text-sm text-slate-300 text-center mb-6">
            To protect your medical records, please confirm that <strong class="text-white break-all">{{ auth()->user()->email }}</strong> is yours.
            Open the link we emailed you, or request a new one.
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" class="w-full">Send a new link</x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            Wrong address? <a href="{{ route('profile') }}" class="text-cyan-400 hover:text-cyan-300 font-semibold">Change it in your profile</a>
        </p>
    </x-ui.auth-card>
</x-layouts.app>
