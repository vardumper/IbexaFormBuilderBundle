'use strict';
const assert = require('node:assert');
const api = require('../../src/Resources/public/js/form-submissions-filter.js');

const tests = [];
function test(name, fn) { tests.push([name, fn]); }

test('save/load round-trips filter fields and sort state', () => {
    const store = {};
    const storage = {
        getItem: (k) => (k in store ? store[k] : null),
        setItem: (k, v) => { store[k] = v; },
    };
    assert.strictEqual(api.load(storage), null);
    api.save(storage, {
        fields: [['contentId', '74'], ['dateFrom', '2026-01-01']],
        sort: 'form',
        direction: 'asc',
    });
    assert.deepStrictEqual(api.load(storage), {
        fields: [['contentId', '74'], ['dateFrom', '2026-01-01']],
        sort: 'form',
        direction: 'asc',
    });
});

test('clear removes saved filter and sort state', () => {
    const store = {};
    const storage = {
        getItem: (k) => (k in store ? store[k] : null),
        setItem: (k, v) => { store[k] = v; },
        removeItem: (k) => { delete store[k]; },
    };
    api.save(storage, { fields: [['contentId', '74']], sort: 'form', direction: 'asc' });
    api.clear(storage);
    assert.strictEqual(api.load(storage), null);
});

let failed = 0;
for (const [name, fn] of tests) {
    try { fn(); console.log('✓', name); }
    catch (e) { failed++; console.error('✗', name, e.message); }
}
process.exit(failed ? 1 : 0);
