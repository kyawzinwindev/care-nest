<x-layouts.app>
    <div class="relative min-h-[75vh] flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md bg-slate-900/40 backdrop-blur-md border border-slate-800/80 p-8 rounded-3xl shadow-2xl text-center">
            <h2 class="text-3xl font-extrabold text-white tracking-tight font-['Outfit']">Confirm Your Email</h2>
            <p class="text-sm text-slate-400 mt-4 mb-6 font-light">
                To protect your medical records, please confirm that {{ auth()->user()->email }} is yours.
                Open the link we emailed you, or request a new one.
            </p>

            @if (session('status'))
                <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded-2xl text-sm">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="w-full py-3.5 px-4 font-bold rounded-xl text-slate-900 bg-gradient-to-r from-cyan-400 to-violet-500 hover:from-cyan-300 hover:to-violet-400 transition-all">Send a New Link</button>
            </form>
        </div>
    </div>
</x-layouts.app>
