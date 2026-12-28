import { test } from 'node:test';
import assert from 'node:assert/strict';
import { initializeUnsavedChanges } from '../../resources/js/unsaved-changes.js';

function fixture({ invalid = false } = {}) {
    const listeners = new Map();
    const form = { value: 'saved', querySelector: () => (invalid ? {} : null) };
    const doc = { querySelectorAll: () => [form] };
    const browser = { addEventListener(name, callback) { listeners.set(name, callback); } };
    initializeUnsavedChanges(doc, browser, (current) => current.value);

    return {
        form,
        submit(target, defaultPrevented = false) { listeners.get('submit')({ target, defaultPrevented }); },
        leaveIsQuestioned() {
            let prevented = false;
            listeners.get('beforeunload')({ preventDefault() { prevented = true; } });

            return prevented;
        },
    };
}

test('leaving is questioned only once the form differs from what was loaded', () => {
    const page = fixture();
    assert.equal(page.leaveIsQuestioned(), false);
    page.form.value = 'edited';
    assert.equal(page.leaveIsQuestioned(), true);
    page.form.value = 'saved';
    assert.equal(page.leaveIsQuestioned(), false);
});

test('saving the edited form is not questioned, but submitting another form is', () => {
    const page = fixture();
    page.form.value = 'edited';
    page.submit({});
    assert.equal(page.leaveIsQuestioned(), true);
    page.submit(page.form);
    assert.equal(page.leaveIsQuestioned(), false);
});

test('a submission held back for confirmation does not count as saving', () => {
    const page = fixture();
    page.form.value = 'edited';
    page.submit(page.form, true);
    assert.equal(page.leaveIsQuestioned(), true);
});

test('values returned by a rejected submission are still treated as unsaved', () => {
    assert.equal(fixture({ invalid: true }).leaveIsQuestioned(), true);
});
