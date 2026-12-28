/* Narrows a select to the options belonging to another select's value. Server validation still applies. */
document.querySelectorAll('select[data-filter-by]').forEach((select) => {
    const source = document.getElementById(select.dataset.filterBy);
    if (!source) { return; }
    const groups = JSON.parse(select.dataset.groups);
    const options = [...select.options];

    /* A saved choice outside the group stays visible until the group is changed, so nothing is altered silently. */
    const apply = (keepSelected) => {
        const current = select.value;
        const visible = options.filter((option) => !option.value || !source.value
            || String(groups[option.value]) === source.value || (keepSelected && option.value === current));
        select.replaceChildren(...visible);
        select.value = visible.some((option) => option.value === current) ? current : '';
    };

    apply(true);
    source.addEventListener('change', () => apply(false));
});
