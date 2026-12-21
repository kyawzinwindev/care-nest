<div class="py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight font-display">Profile and security</h1>
        <p class="text-sm text-slate-600 mt-1 mb-8">Keep your details up to date for your next visit.</p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <section class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 sm:p-10">
                <h2 class="text-xl font-bold text-slate-900 font-display mb-6">Your details</h2>

                @if (session()->has('profile_success'))
                    <x-ui.alert class="mb-6">{{ session('profile_success') }}</x-ui.alert>
                @endif

                <form wire:submit="updateProfile" class="space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <x-ui.field label="Full name" name="name" autocomplete="name" required />
                        <x-ui.field label="Email address" name="email" type="email" hint="You will need to confirm a new address" autocomplete="email" required />
                        <div class="sm:col-span-2" x-show="$wire.email.trim().toLowerCase() !== @js(auth()->user()->email)" x-cloak>
                            <x-ui.field label="Current password" name="emailPassword" type="password" hint="Needed to change your email address" autocomplete="current-password" />
                        </div>
                        <x-ui.field label="Date of birth" name="dob" type="date" wrapper="sm:col-span-2" autocomplete="bday" required />
                        <x-ui.field label="Weight (kg)" name="weight" type="number" step="0.1" inputmode="decimal" required />
                        <x-ui.field label="Height (cm)" name="height" type="number" step="0.1" inputmode="decimal" required />
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit" loading="updateProfile" loading-text="Saving..." class="w-full sm:w-auto">Save changes</x-ui.button>
                    </div>
                </form>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8">
                <h2 class="text-xl font-bold text-slate-900 font-display">Change password</h2>
                <p class="text-xs text-slate-600 mt-1 mb-6">This signs you out on your other devices.</p>

                @if (session()->has('password_success'))
                    <x-ui.alert class="mb-6">{{ session('password_success') }}</x-ui.alert>
                @endif

                <form wire:submit="updatePassword" class="space-y-4">
                    <x-ui.field label="Current password" name="currentPassword" type="password" autocomplete="current-password" required />
                    <x-ui.field label="New password" name="newPassword" type="password" hint="At least 8 characters" autocomplete="new-password" required />
                    <x-ui.field label="Confirm new password" name="confirmNewPassword" type="password" autocomplete="new-password" required />
                    <x-ui.button type="submit" loading="updatePassword" loading-text="Saving..." class="w-full">Update password</x-ui.button>
                </form>
            </section>
        </div>
    </div>
</div>
