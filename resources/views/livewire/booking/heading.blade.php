<div class="flex flex-col-reverse sm:flex-row sm:items-start sm:justify-between gap-3 mb-8">
    <h1 id="wizard-heading" tabindex="-1" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight font-display">{{ $title }}</h1>
    @isset($back)
        <button type="button" wire:click="goToStep({{ $step - 1 }})" class="self-start inline-flex items-center gap-1 py-2 text-sm font-semibold text-slate-700 hover:text-blue-700 shrink-0"><span aria-hidden="true">&larr;</span> {{ $back }}</button>
    @endisset
</div>
