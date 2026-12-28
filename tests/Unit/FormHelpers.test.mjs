import { test } from 'node:test';
import assert from 'node:assert/strict';
import { describeRate } from '../../resources/js/percent-preview.js';
import { connectOptionFilter, matchingOptions } from '../../resources/js/option-filter.js';
import { connectCollapsibleRows } from '../../resources/js/collapsible-rows.js';

const option = (value, text) => ({ value, text });

test('a fraction is read back as a percentage and anything outside 0 to 1 is queried', () => {
    assert.equal(describeRate('0.05'), 'This is 5%.');
    assert.equal(describeRate('0.0225'), 'This is 2.25%.');
    assert.equal(describeRate(''), '');
    assert.match(describeRate('5'), /from 0 to 1/);
});

test('filtering needs every word and never drops the placeholder or the chosen option', () => {
    const options = [option('', 'Select'), option('1', 'EMP-1 Maria Santos'), option('2', 'EMP-2 Jose Cruz')];

    assert.deepEqual(matchingOptions(options, 'santos, maria', '2').map((entry) => entry.value), ['', '1', '2']);
    assert.deepEqual(matchingOptions(options, 'santos jose', '').map((entry) => entry.value), ['']);
});

function filterFixture(count) {
    const listeners = new Map();
    const input = { value: '', hidden: true, addEventListener: (name, callback) => listeners.set(name, callback) };
    const options = [option('', 'Select'), ...Array.from({ length: count }, (_, index) => option(String(index + 1), `Person ${index + 1}`))];
    const select = {
        value: '', options, shown: options, changes: 0,
        replaceChildren(...visible) { this.shown = visible; },
        dispatchEvent() { this.changes += 1; },
    };
    const status = { textContent: '' };
    connectOptionFilter(input, select, status);

    return {
        input, select, status,
        type(text) { input.value = text; listeners.get('input')(); },
        enter() {
            let prevented = false;
            listeners.get('keydown')({ key: 'Enter', preventDefault() { prevented = true; } });

            return prevented;
        },
    };
}

test('a short list is left as an ordinary select', () => {
    assert.equal(filterFixture(10).input.hidden, true);
});

test('Enter chooses a single match and never submits the form', () => {
    const page = filterFixture(25);
    assert.equal(page.input.hidden, false);

    page.type('person 2');
    assert.equal(page.enter(), true);
    assert.equal(page.select.value, '');

    page.type('person 25');
    assert.equal(page.select.shown.length, 2);
    assert.equal(page.enter(), true);
    assert.equal(page.select.value, '25');
    assert.equal(page.select.changes, 1);
});

test('a row opens and closes, and the table keeps its roles', () => {
    let open = false;
    let click;
    const toggleLabel = { textContent: 'Show figures' };
    const attributes = {};
    const button = {
        addEventListener: (name, callback) => { click = callback; },
        closest: () => ({ toggleAttribute: () => { open = !open; return open; } }),
        setAttribute: (name, value) => { attributes[name] = value; },
        querySelector: () => toggleLabel,
    };
    const roles = [];
    const element = { setAttribute: (name, value) => roles.push(value) };
    const region = { dataset: {}, querySelectorAll: (selector) => (selector === '[data-row-toggle]' ? [button] : [element]) };

    connectCollapsibleRows(region);
    assert.equal(region.dataset.collapsible, 'ready');
    assert.deepEqual(roles, ['table', 'rowgroup', 'row', 'columnheader', 'cell']);

    click();
    assert.equal(attributes['aria-expanded'], 'true');
    assert.equal(toggleLabel.textContent, 'Hide figures');
    click();
    assert.equal(attributes['aria-expanded'], 'false');
    assert.equal(toggleLabel.textContent, 'Show figures');
});
