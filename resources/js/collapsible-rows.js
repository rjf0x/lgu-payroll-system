/* Below laptop width the stylesheet turns each row of a wide table into a summary that opens on request. */
export function connectCollapsibleRows(region) {
    /* Changing how a table is displayed can drop its meaning for screen readers, so state it. */
    const roles = { table: 'table', 'thead, tbody': 'rowgroup', tr: 'row', th: 'columnheader', td: 'cell' };
    Object.entries(roles).forEach(([selector, role]) => {
        region.querySelectorAll(selector).forEach((element) => element.setAttribute('role', role));
    });

    region.querySelectorAll('[data-row-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const open = button.closest('tr').toggleAttribute('data-open');
            button.setAttribute('aria-expanded', String(open));
            button.querySelector('[data-toggle-label]').textContent = open ? 'Hide figures' : 'Show figures';
        });
    });

    /* Without script every column stays in the ordinary scrolling table. */
    region.dataset.collapsible = 'ready';
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('.ui-table-scroll[data-collapsible]').forEach(connectCollapsibleRows);
}
