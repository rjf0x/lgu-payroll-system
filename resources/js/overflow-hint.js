/* A "scroll to see more" hint is only true while the table is wider than its frame. */
export function connectOverflowHints(root = document, Observer = window.ResizeObserver) {
    root.querySelectorAll('[data-overflow-hint]').forEach((hint) => {
        const region = root.querySelector(`.ui-table-scroll[aria-label="${hint.dataset.overflowHint}"]`);
        if (!region) { return; }

        const sync = () => { hint.hidden = region.scrollWidth <= region.clientWidth; };
        if (Observer) { new Observer(sync).observe(region); }
        sync();
    });
}

if (typeof document !== 'undefined') {
    connectOverflowHints();
}
