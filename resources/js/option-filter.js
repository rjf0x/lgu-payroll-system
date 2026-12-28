/* A type-to-filter box over a long select. The select stays the field that is submitted. */
const SHOWN_ABOVE = 10;

/* Options that contain every typed word, plus the empty and the already chosen option. */
export function matchingOptions(options, query, chosen) {
    const words = query.toLowerCase().split(/[\s,]+/).filter(Boolean);

    return options.filter((option) => option.value === '' || option.value === chosen
        || words.every((word) => option.text.toLowerCase().includes(word)));
}

export function connectOptionFilter(input, select, status) {
    const options = [...select.options];
    if (options.filter((option) => option.value !== '').length <= SHOWN_ABOVE) { return; }

    input.hidden = false;

    const apply = () => {
        const chosen = select.value;
        const visible = matchingOptions(options, input.value, chosen);
        select.replaceChildren(...visible);
        select.value = chosen;
        const matches = matchingOptions(options, input.value, null).filter((option) => option.value !== '');
        status.textContent = input.value.trim() === '' ? ''
            : `${matches.length} ${matches.length === 1 ? 'match' : 'matches'}${matches.length === 1 ? '. Press Enter to choose it.' : ''}`;

        return matches;
    };

    input.addEventListener('input', apply);
    /* Enter must never submit the whole form from the filter box. */
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') { return; }
        event.preventDefault();
        const matches = apply();
        if (matches.length !== 1) { return; }
        select.value = matches[0].value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        status.textContent = `Chosen: ${matches[0].text.trim()}`;
    });
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('input[data-option-filter]').forEach((input) => {
        const select = document.getElementById(input.dataset.optionFilter);
        const status = document.getElementById(`${input.dataset.optionFilter}-matches`);
        if (select && status) { connectOptionFilter(input, select, status); }
    });
}
