<x-ui.auth-card title="Forgot your password?" subtitle="Enter your email and we will send you a reset link">
    <form wire:submit="sendLink" class="space-y-6">
        <x-ui.field label="Email address" name="email" type="email" autocomplete="username" required />
        <x-ui.button type="submit" loading="sendLink" loading-text="Sending..." class="w-full">Send reset link</x-ui.button>
    </form>

    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Back to sign in</a></p>
</x-ui.auth-card>
