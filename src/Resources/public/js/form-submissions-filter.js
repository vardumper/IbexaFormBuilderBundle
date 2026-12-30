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

    function init() {
        var form = document.querySelector('form.fb-filter');
        if (!form) return;
        var fields = Array.prototype.slice.call(form.querySelectorAll('[data-fb-filter-field]'));
        if (new URLSearchParams(window.location.search).toString()) {
            save(window.localStorage, fields.map(function (f) { return [f.getAttribute('data-fb-filter-field'), f.value]; }));
            return;
        }
        var saved = load(window.localStorage);
        if (!saved) return;
        fields.forEach(function (f) {
            var entry = saved.find(function (e) { return e[0] === f.getAttribute('data-fb-filter-field'); });
            if (entry && entry[1]) f.value = entry[1];
        });
    }

    var api = { KEY: KEY, load: load, save: save, init: init };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    global.FormBuilderSubmissionsFilter = api;
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('DOMContentLoaded', init);
    }
})(typeof window !== 'undefined' ? window : globalThis);
