/* Asks before leaving a form marked data-warn-unsaved that holds unsaved input. */
const serialize = (form) => new URLSearchParams(new FormData(form)).toString();

export function initializeUnsavedChanges(doc, browser, read = serialize) {
    const forms = [...doc.querySelectorAll('form[data-warn-unsaved]')];
    if (!forms.length) { return; }

    const initial = new Map(forms.map((form) => [form, read(form)]));
    /* A rejected submission re-renders the typed values, which are still not saved. */
    const rejected = new Set(forms.filter((form) => form.querySelector('[aria-invalid="true"]')));
    let submitted = null;

    browser.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) { submitted = event.target; }
    });
    browser.addEventListener('pageshow', () => { submitted = null; });
    browser.addEventListener('beforeunload', (event) => {
        if (forms.some((form) => form !== submitted && (rejected.has(form) || read(form) !== initial.get(form)))) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
}

if (typeof document !== 'undefined') {
    initializeUnsavedChanges(document, window);
}
