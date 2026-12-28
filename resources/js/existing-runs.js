/* Shows the runs already covering the chosen period on the new payroll run form. */
const panel = document.querySelector('[data-existing-runs]');

if (panel) {
    const period = document.getElementById('payroll_period_id');
    const runType = document.getElementById('run_type');
    const update = () => {
        panel.querySelectorAll('[data-existing-runs-for]').forEach((block) => {
            block.hidden = block.dataset.existingRunsFor !== period.value;
        });
        panel.querySelectorAll('[data-regular-only]').forEach((note) => { note.hidden = runType.value !== 'REGULAR'; });
    };

    period.addEventListener('change', update);
    runType.addEventListener('change', update);
    update();
}
