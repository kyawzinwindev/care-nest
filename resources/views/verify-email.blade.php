<x-layouts.app title="Confirm your email">
    <x-ui.auth-card title="Confirm your email">
        <p class="text-sm text-slate-700 text-center mb-6">
            To protect your medical records, please confirm that <strong class="text-slate-900 break-all">{{ auth()->user()->email }}</strong> is yours.
            Open the link we emailed you, or request a new one.
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" class="w-full">Send a new link</x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Wrong address? <a href="{{ route('profile') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Change it in your profile</a>
        </p>
    </x-ui.auth-card>
</x-layouts.app>
