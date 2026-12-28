/* Buttons with data-copy stay hidden where the browser cannot write to the clipboard. */
if (typeof navigator !== 'undefined' && navigator.clipboard) {
    document.querySelectorAll('button[data-copy]').forEach((button) => {
        const label = button.querySelector('[data-copy-label]');
        const idleText = label.textContent;
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                label.textContent = 'Copied';
            } catch {
                label.textContent = 'Copy failed';
            }
            window.setTimeout(() => { label.textContent = idleText; }, 2000);
        });
    });
}
