'use strict';
const assert = require('node:assert');
const api = require('../../src/Resources/public/js/field-editor-grouping.js');

const tests = [];
function test(name, fn) { tests.push([name, fn]); }

test('classifies identity, presentation, type, validation, html, accessibility, advanced', () => {
    assert.strictEqual(api.classify('input', 'name'), 'identity');
    assert.strictEqual(api.classify('input', 'hide_label'), 'presentation');
    assert.strictEqual(api.classify('input', 'type'), 'type');
    assert.strictEqual(api.classify('input', 'constraints'), 'validation');
    assert.strictEqual(api.classify('input', 'accept'), 'html');
    assert.strictEqual(api.classify('input', 'id'), 'html');
    assert.strictEqual(api.classify('input', 'role'), 'accessibility');
    assert.strictEqual(api.classify('input', 'aria_label'), 'accessibility');
    assert.strictEqual(api.classify('input', 'data_attributes'), 'advanced');
    assert.strictEqual(api.classify('input', 'unknown_field'), 'advanced');
});

test('form submission fields are main, notification fields conditional on submission_action', () => {
    assert.strictEqual(api.classify('form', 'submission_action'), 'type');
    assert.strictEqual(api.classify('form', 'notification_email'), 'type');
    assert.strictEqual(api.isVisibleByConditionals('form', 'notification_email', { submission_action: 'store' }), false);
    assert.strictEqual(api.isVisibleByConditionals('form', 'notification_email', { submission_action: 'email' }), true);
    assert.strictEqual(api.isVisibleByConditionals('form', 'notification_email', { submission_action: 'both' }), true);
    assert.strictEqual(api.isVisibleByConditionals('form', 'notification_email', {}), true); // unset: show
});

test('input type conditionals hide irrelevant fields', () => {
    assert.strictEqual(api.isVisibleByConditionals('input', 'accept', { type: 'text' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'accept', { type: 'file' }), true);
    assert.strictEqual(api.isVisibleByConditionals('input', 'checked', { type: 'text' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'checked', { type: 'checkbox' }), true);
    assert.strictEqual(api.isVisibleByConditionals('input', 'min', { type: 'text' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'min', { type: 'number' }), true);
    assert.strictEqual(api.isVisibleByConditionals('input', 'formaction', { type: 'text' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'formaction', { type: 'submit' }), true);
    assert.strictEqual(api.isVisibleByConditionals('input', 'placeholder', { type: 'text' }), true); // unconditional
});

test('native attributes suppress their aria twins, never auto-sync', () => {
    assert.strictEqual(api.isSuppressedByNative('aria_hidden', { hidden: true }), true);
    assert.strictEqual(api.isSuppressedByNative('aria_hidden', { hidden: false }), false);
    assert.strictEqual(api.isSuppressedByNative('aria_disabled', { disabled: '1' }), true);
    assert.strictEqual(api.isSuppressedByNative('aria_required', { required: 'on' }), true);
    assert.strictEqual(api.isSuppressedByNative('aria_checked', { checked: true }), true);
    assert.strictEqual(api.isSuppressedByNative('aria_label', { hidden: true }), false);
});

test('localStorage persistence round-trips per type and section', () => {
    const store = {};
    const storage = {
        getItem: (k) => (k in store ? store[k] : null),
        setItem: (k, v) => { store[k] = v; },
    };
    assert.strictEqual(api.loadOpenState(storage, 'input', 'accessibility'), null);
    api.saveOpenState(storage, 'input', 'accessibility', true);
    assert.strictEqual(api.loadOpenState(storage, 'input', 'accessibility'), true);
    api.saveOpenState(storage, 'input', 'accessibility', false);
    assert.strictEqual(api.loadOpenState(storage, 'input', 'accessibility'), false);
    assert.strictEqual(api.loadOpenState(storage, 'textarea', 'accessibility'), null);
});

test('role allowlists are per type and match the server-side list', () => {
    assert.deepStrictEqual(api.ROLE_ALLOWLIST.form_builder_fieldset, ['group']);
    assert.deepStrictEqual(api.ROLE_ALLOWLIST.form_builder_datalist, []);
    assert.ok(api.ROLE_ALLOWLIST.form_builder_input.includes('combobox'));
    assert.ok(!api.ROLE_ALLOWLIST.form_builder_input.includes('banner'));
    assert.ok(!api.ROLE_ALLOWLIST.form_builder_input.includes('main'));
});

test('parses field from real Ibexa input names', () => {
    const name = 'ezplatform_content_forms_content_edit[fieldsData][form_builder_type][value]';
    assert.strictEqual(api.fieldFromName(name), 'type');
    assert.strictEqual(api.fieldFromName('ezplatform_content_forms_content_edit[fieldsData][form_builder_name][value]'), 'name');
});

test('classifies matrix escape hatches as advanced', () => {
    assert.strictEqual(api.classify('input', 'data_attributes'), 'advanced');
    assert.strictEqual(api.classify('input', 'alpine_attributes'), 'advanced');
});

test('detects the content type from the field set', () => {
    assert.strictEqual(api.detectType(['name', 'method', 'submission_action', 'notification_email']), 'form');
    assert.strictEqual(api.detectType(['name', 'label', 'type', 'value', 'accept', 'pattern']), 'input');
    assert.strictEqual(api.detectType(['name', 'label', 'rows', 'cols']), 'textarea');
    assert.strictEqual(api.detectType(['name', 'label', 'multiple', 'size']), 'select');
    assert.strictEqual(api.detectType(['name', 'label', 'value', 'selected']), 'option');
    assert.strictEqual(api.detectType(['name', 'label', 'value', 'max']), 'progress');
    assert.strictEqual(api.detectType(['name', 'label', 'value', 'min', 'max', 'low', 'high', 'optimum']), 'meter');
    assert.strictEqual(api.detectType(['name', 'label', 'default_value', 'for']), 'output');
    assert.strictEqual(api.detectType(['name', 'label', 'helper_text', 'order']), 'horizontal_group');
    assert.strictEqual(api.detectType(['name']), null);
});


test('cross-field consistency hides contradictory attributes (issue #18)', () => {
    assert.strictEqual(api.isVisibleByConditionals('input', 'inputmode', { type: 'date' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'inputmode', { type: 'email' }), true);
    assert.strictEqual(api.isVisibleByConditionals('input', 'pattern', { type: 'number' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'maxlength', { type: 'checkbox' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'aria_valuemin', { type: 'text' }), false);
    assert.strictEqual(api.isVisibleByConditionals('input', 'aria_valuemin', { type: 'range' }), true);
    assert.deepStrictEqual(api.INPUTMODE_BY_TYPE.email, ['email']);
});

test('form action is hidden in the editor but kept (issue #24)', () => {
    assert.strictEqual(api.isHiddenField('form', 'action'), true);
    assert.strictEqual(api.isHiddenField('input', 'action'), false);
});

test('structured constraints round-trip through the JSON storage format (issue #17)', () => {
    const parsed = api.parseConstraintsJson('[{"type":"NotBlank"},{"type":"Email"},{"type":"Length","min":2,"max":100},{"type":"Regex","pattern":"/^[A-Z]+$/"}]');
    assert.strictEqual(parsed.checks.NotBlank, true);
    assert.strictEqual(parsed.checks.Email, true);
    assert.strictEqual(parsed.lengthMin, '2');
    assert.strictEqual(parsed.lengthMax, '100');
    assert.strictEqual(parsed.regex, '/^[A-Z]+$/');
    assert.strictEqual(api.serializeStructuredConstraints(parsed), '[{"type":"NotBlank"},{"type":"Email"},{"type":"Length","min":2,"max":100},{"type":"Regex","pattern":"/^[A-Z]+$/"}]');
    assert.strictEqual(api.serializeStructuredConstraints({ checks: {}, lengthMin: '', lengthMax: '', rangeMin: '', rangeMax: '', regex: '', raw: [] }), '[]');
    // Unknown constraints survive verbatim.
    const withRaw = api.parseConstraintsJson('[{"type":"Luhn"}]');
    assert.deepStrictEqual(withRaw.raw, [{ type: 'Luhn' }]);
    assert.strictEqual(api.serializeStructuredConstraints(withRaw), '[{"type":"Luhn"}]');
});

let failed = 0;
for (const [name, fn] of tests) {
    try { fn(); console.log('✓', name); }
    catch (e) { failed++; console.error('✗', name, '-', e.message); }
}
process.exit(failed ? 1 : 0);
