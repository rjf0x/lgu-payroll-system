/* Rates are stored as fractions (0.05 is 5%), so the field says what the typed number means. */
export function describeRate(value) {
    if (value.trim() === '') { return ''; }
    const rate = Number(value);
    if (!Number.isFinite(rate) || rate < 0 || rate > 1) {
        return 'Enter a value from 0 to 1. For 5%, type 0.05.';
    }

    return `This is ${Number((rate * 100).toFixed(4))}%.`;
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('input[data-percent-preview]').forEach((input) => {
        const output = document.createElement('output');
        output.htmlFor = input.id;
        output.className = 'mt-2 block text-sm font-semibold text-ink';
        input.after(output);
        const show = () => { output.textContent = describeRate(input.value); };
        input.addEventListener('input', show);
        show();
    });
}
