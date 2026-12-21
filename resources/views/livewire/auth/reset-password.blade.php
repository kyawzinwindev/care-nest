<x-ui.auth-card title="Choose a new password">
    <form wire:submit="resetPassword" class="space-y-6">
        <x-ui.field label="Email address" name="email" type="email" autocomplete="username" required />
        <x-ui.field label="New password" name="password" type="password" hint="At least 8 characters" autocomplete="new-password" required />
        <x-ui.field label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-ui.button type="submit" loading="resetPassword" loading-text="Saving..." class="w-full">Reset password</x-ui.button>
    </form>

    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Back to sign in</a></p>
</x-ui.auth-card>
