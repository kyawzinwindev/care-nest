<x-ui.auth-card title="Create your account" subtitle="You need one to book and manage visits" width="max-w-lg">
    <form wire:submit="register" class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.field label="Full name" name="name" wrapper="sm:col-span-2" autocomplete="name" required />
            <x-ui.field label="Email address" name="email" type="email" autocomplete="username" required />
            <x-ui.field label="Password" name="password" type="password" hint="At least 8 characters" autocomplete="new-password" required />
            <x-ui.field label="Date of birth" name="dob" type="date" wrapper="sm:col-span-2" autocomplete="bday" required />
            <x-ui.field label="Weight (kg)" name="weight" type="number" step="0.1" inputmode="decimal" required />
            <x-ui.field label="Height (cm)" name="height" type="number" step="0.1" inputmode="decimal" required />
        </div>
        <x-ui.button type="submit" loading="register" loading-text="Creating account..." class="w-full">Create account</x-ui.button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-600">Already registered? <a href="{{ route('login') }}" class="text-navy-700 underline underline-offset-4 hover:text-navy-500 font-semibold">Sign in</a></p>
</x-ui.auth-card>
