// After a failed submit, move focus to the first invalid field so the error is announced.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => setTimeout(() => {
            if (! document.activeElement?.matches('input, select, textarea')) {
                document.querySelector('main [aria-invalid="true"]')?.focus();
            }
        }));
    });
});
