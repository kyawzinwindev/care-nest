<x-ui.auth-card title="Welcome back" subtitle="Sign in to manage your appointments">
    <form wire:submit="login" class="space-y-6">
        <x-ui.field label="Email address" name="email" type="email" placeholder="name@example.com" autocomplete="username" required />
        <x-ui.field label="Password" name="password" type="password" autocomplete="current-password" required />
        <x-ui.button type="submit" loading="login" loading-text="Signing in..." class="w-full">Sign in</x-ui.button>
    </form>

    <div class="mt-8 text-center text-sm text-slate-600 space-y-3">
        <p><a href="{{ route('password.request') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Forgot your password?</a></p>
        <p>New here? <a href="{{ route('register') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Create an account</a></p>
    </div>
</x-ui.auth-card>
