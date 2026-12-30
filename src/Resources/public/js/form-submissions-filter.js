/**
 * Form Submissions filter persistence (issue #27): restores the last
 * filter values from localStorage on a bare page load (no query
 * string), so a reload keeps the filter. A submitted filter wins and
 * is stored for the next load. No framework: vanilla JS only.
 */
(function (global) {
    'use strict';
    var KEY = 'form_builder_submissions:filter';

    function load(storage) {
        try { var v = storage.getItem(KEY); return v ? JSON.parse(v) : null; } catch (e) { return null; }
    }
    function save(storage, values) {
        try { storage.setItem(KEY, JSON.stringify(values)); } catch (e) { /* storage unavailable */ }
    }
    function clear(storage) {
        try { storage.removeItem(KEY); } catch (e) { /* storage unavailable */ }
    }

    function init() {
        var form = document.querySelector('form.fb-filter');
        if (!form) return;
        var reset = form.querySelector('[data-fb-filter-reset]');
        if (reset) {
            reset.addEventListener('click', function () {
                clear(window.localStorage);
                window.location.replace(window.location.pathname);
            });
        }
        var fields = Array.prototype.slice.call(form.querySelectorAll('[data-fb-filter-field]'));
        var params = new URLSearchParams(window.location.search);
        if (params.toString()) {
            save(window.localStorage, {
                fields: fields.map(function (f) { return [f.getAttribute('data-fb-filter-field'), f.value]; }),
                sort: params.get('sort') || null,
                direction: params.get('direction') || null,
            });
            return;
        }
        var saved = load(window.localStorage);
        if (!saved) return;
        // Restore filter values in place, but sort/direction only take
        // effect via a request, so redirect with them (and the filter
        // values) when a non-default sort was saved.
        if (saved.sort && saved.sort !== 'submittedAt') {
            var next = new URLSearchParams();
            (saved.fields || []).forEach(function (entry) {
                if (entry[1]) next.set('form_submission_filter[' + entry[0] + ']', entry[1]);
            });
            next.set('sort', saved.sort);
            if (saved.direction) next.set('direction', saved.direction);
            window.location.replace(window.location.pathname + '?' + next.toString());
            return;
        }
        (saved.fields || []).forEach(function (entry) {
            var field = fields.find(function (f) { return f.getAttribute('data-fb-filter-field') === entry[0]; });
            if (field && entry[1]) field.value = entry[1];
        });
    }

    var api = { KEY: KEY, load: load, save: save, clear: clear, init: init };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    global.FormBuilderSubmissionsFilter = api;
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('DOMContentLoaded', init);
    }
})(typeof window !== 'undefined' ? window : globalThis);
