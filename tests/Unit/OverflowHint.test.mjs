import { test } from 'node:test';
import assert from 'node:assert/strict';
import { connectOverflowHints } from '../../resources/js/overflow-hint.js';

function fixture(scrollWidth, clientWidth) {
    const hint = { hidden: true, dataset: { overflowHint: 'Employees' } };
    const region = { scrollWidth, clientWidth };
    let resized;
    class Observer {
        constructor(callback) { resized = callback; }
        observe() {}
    }
    connectOverflowHints({ querySelectorAll: () => [hint], querySelector: () => region }, Observer);

    return { hint, region, resize() { resized(); } };
}

test('the hint stays hidden while the whole table fits', () => {
    assert.equal(fixture(800, 800).hint.hidden, true);
});

test('the hint follows the table as its frame changes width', () => {
    const page = fixture(900, 600);
    assert.equal(page.hint.hidden, false);
    page.region.clientWidth = 900;
    page.resize();
    assert.equal(page.hint.hidden, true);
});
