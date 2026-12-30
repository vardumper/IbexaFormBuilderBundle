/**
 * Form Builder field-editor grouping.
 *
 * Post-processes the Ibexa Admin UI content-edit form for form_builder_*
 * content types: splits the flat field list into a main column (Identity,
 * Presentation, type-specific, Validation) and a sidebar column of
 * <details> blocks (Validation, HTML, Accessibility, Advanced), hides
 * fields that only make sense for a specific value of another field
 * (preserving their values), suppresses aria_* rows whose native HTML
 * attribute is set, and remembers <details> open/close state in
 * localStorage. Pure logic is exported for Node tests; the DOM part only
 * runs in a browser.
 */
(function (global) {
    'use strict';

    var STORAGE_PREFIX = 'form_builder_editor:';

    // Sections in fixed order. "main" sections render in the main column,
    // the rest in the sidebar as <details> blocks.
    var SECTIONS = [
        { id: 'identity', label: 'Identity', main: true },
        { id: 'presentation', label: 'Presentation', main: true },
        { id: 'type', label: 'Type-specific', main: true },
        { id: 'validation', label: 'Validation', main: true },
        { id: 'html', label: 'HTML attributes', main: false },
        { id: 'accessibility', label: 'Accessibility (ARIA)', main: false },
        { id: 'advanced', label: 'Advanced', main: false },
    ];

    var IDENTITY = ['name', 'label', 'helper_text', 'order'];
    var PRESENTATION = ['hide_label', 'label_wrap', 'label_after'];
    var GLOBAL_HTML = ['id', 'class', 'style', 'title', 'lang', 'dir', 'tabindex', 'accesskey', 'hidden', 'draggable', 'translate', 'slot'];
    var ADVANCED = ['data_attributes', 'alpine_attributes'];

    // Type-specific main fields per content type (plan §7). Validation
    // fields are listed separately so they can move to the sidebar when
    // they are not the type's main concern.
    var TYPE_MAIN = {
        form: ['method', 'submission_action', 'notification_email', 'notification_email_cc', 'notification_email_bcc', 'email_subject'],
        input: ['type', 'value', 'placeholder', 'pattern', 'required', 'disabled', 'readonly', 'checked', 'multiple', 'autocomplete', 'autocorrect', 'maxlength', 'minlength', 'size', 'min', 'max', 'step'],
        textarea: ['placeholder', 'autocomplete', 'required', 'disabled', 'readonly', 'rows', 'cols'],
        select: ['autocomplete', 'disabled', 'multiple', 'required', 'size', 'expanded'],
        option: ['disabled', 'selected'],
        optgroup: ['disabled'],
        fieldset: ['disabled'],
        horizontal_group: [],
        button: ['type', 'value', 'disabled'],
        datalist: [],
        output: ['default_value', 'for', 'form_owner'],
        progress: ['value', 'max'],
        meter: ['value', 'min', 'max', 'low', 'high', 'optimum', 'form_owner'],
    };
    var TYPE_VALIDATION = {
        form: [],
        input: ['constraints'],
        textarea: ['maxlength', 'minlength', 'constraints'],
        select: ['constraints'],
        option: [], optgroup: [], fieldset: [], horizontal_group: [],
        button: [], datalist: [], output: [], progress: [], meter: [],
    };
    // HTML attributes that are type-specific rather than global.
    var TYPE_HTML = {
        form: ['action', 'enctype', 'autocomplete', 'novalidate', 'target', 'accept_charset', 'autocorrect'],
        input: ['accept', 'alt', 'src', 'height', 'width', 'list', 'dirname', 'form_owner', 'formaction', 'formenctype', 'formmethod', 'formnovalidate', 'formtarget', 'popovertarget', 'popovertargetaction', 'autocapitalize', 'autofocus', 'contenteditable', 'inputmode', 'spellcheck'],
        textarea: ['wrap', 'autocorrect', 'dirname', 'form_owner', 'autocapitalize', 'autofocus', 'contenteditable', 'inputmode', 'spellcheck', 'popover'],
        select: ['autocorrect', 'form_owner', 'autocapitalize', 'autofocus', 'contenteditable', 'inputmode', 'spellcheck', 'popover'],
        option: ['autocapitalize', 'contenteditable', 'inputmode', 'spellcheck', 'popover'],
        optgroup: ['autocapitalize', 'contenteditable', 'inputmode', 'spellcheck', 'popover'],
        fieldset: ['autocorrect', 'form_owner', 'autocapitalize', 'autofocus', 'contenteditable', 'inputmode', 'spellcheck', 'popover'],
        horizontal_group: [],
        button: ['autofocus', 'autocorrect', 'form_owner', 'formaction', 'formenctype', 'formmethod', 'formnovalidate', 'formtarget', 'popovertarget', 'popovertargetaction', 'command', 'commandfor', 'autocapitalize', 'contenteditable', 'inputmode', 'spellcheck'],
        datalist: ['id', 'class', 'style', 'hidden'],
        output: ['id', 'class', 'style', 'hidden'],
        progress: ['id', 'class', 'style', 'hidden'],
        meter: ['id', 'class', 'style', 'hidden'],
    };

    // Explicit main-column order for types where the section order alone
    // does not match the desired flow (e.g. input: type right after
    // Internal Name, placeholder right after Label).
    var MAIN_ORDER = {
        input: ['name', 'type', 'label', 'placeholder', 'helper_text', 'order', 'hide_label', 'label_wrap', 'label_after', 'value', 'pattern', 'required', 'disabled', 'readonly', 'checked', 'multiple', 'autocomplete', 'autocorrect', 'maxlength', 'minlength', 'size', 'min', 'max', 'step', 'constraints'],
    };

    function classify(type, field) {
        if (IDENTITY.indexOf(field) !== -1) return 'identity';
        if (PRESENTATION.indexOf(field) !== -1) return 'presentation';
        if ((TYPE_MAIN[type] || []).indexOf(field) !== -1) return 'type';
        if ((TYPE_VALIDATION[type] || []).indexOf(field) !== -1) return 'validation';
        if (field === 'role' || field.indexOf('aria_') === 0) return 'accessibility';
        if (ADVANCED.indexOf(field) !== -1) return 'advanced';
        if (GLOBAL_HTML.indexOf(field) !== -1 || (TYPE_HTML[type] || []).indexOf(field) !== -1) return 'html';
        return 'advanced'; // unknown fields: never lose them, park in Advanced
    }

    // Conditional visibility: hide dependent fields unless the controller
    // field has one of the allowed values. Values are preserved (rows are
    // hidden with CSS, never removed or cleared).
    var CONDITIONALS = [
        { controller: 'type', field: 'accept', allowed: ['file'] },
        // Cross-field consistency (issue #18): hide attributes that are
        // meaningless for the selected input type. Values are preserved.
        { controller: 'type', field: 'inputmode', allowed: ['text', 'search', 'email', 'url', 'tel', 'number', 'password'] },
        { controller: 'type', field: 'pattern', allowed: ['text', 'search', 'email', 'url', 'tel', 'password'] },
        { controller: 'type', field: 'maxlength', allowed: ['text', 'search', 'email', 'url', 'tel', 'password'] },
        { controller: 'type', field: 'minlength', allowed: ['text', 'search', 'email', 'url', 'tel', 'password'] },
        { controller: 'type', field: 'aria_valuemin', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'aria_valuemax', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'aria_valuenow', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'alt', allowed: ['image'] },
        { controller: 'type', field: 'src', allowed: ['image'] },
        { controller: 'type', field: 'height', allowed: ['image'] },
        { controller: 'type', field: 'width', allowed: ['image'] },
        { controller: 'type', field: 'checked', allowed: ['checkbox', 'radio'] },
        { controller: 'type', field: 'multiple', allowed: ['email', 'file'] },
        { controller: 'type', field: 'min', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'max', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'step', allowed: ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'] },
        { controller: 'type', field: 'formaction', allowed: ['submit', 'image'] },
        { controller: 'type', field: 'formenctype', allowed: ['submit', 'image'] },
        { controller: 'type', field: 'formmethod', allowed: ['submit', 'image'] },
        { controller: 'type', field: 'formnovalidate', allowed: ['submit', 'image'] },
        { controller: 'type', field: 'formtarget', allowed: ['submit', 'image'] },
        { controller: 'submission_action', field: 'notification_email', allowed: ['email', 'both'] },
        { controller: 'submission_action', field: 'notification_email_cc', allowed: ['email', 'both'] },
        { controller: 'submission_action', field: 'notification_email_bcc', allowed: ['email', 'both'] },
        { controller: 'submission_action', field: 'email_subject', allowed: ['email', 'both'] },
    ];

    // Fields hidden unconditionally in the editor (issue #24): the
    // bundle generates the form action itself, so `action` is kept in
    // the definition for existing content but never shown. Value kept.
    var HIDDEN_FIELDS = { form: ['action'] };

    function isHiddenField(type, field) {
        return (HIDDEN_FIELDS[type] || []).indexOf(field) !== -1;
    }

    // inputmode values that make sense per input type (issue #18).
    // `none` is always allowed; stored values stay visible.
    var INPUTMODE_BY_TYPE = {
        text: ['text', 'search', 'password', 'decimal', 'numeric', 'tel'],
        search: ['search', 'text'],
        email: ['email'],
        url: ['url'],
        tel: ['tel'],
        number: ['decimal', 'numeric'],
        password: ['text'],
    };

    function filterInputmodeOptions(row, inputType) {
        var select = row.querySelector('select[name*="[form_builder_inputmode]"]');
        if (!select || !inputType) return;
        var allowed = INPUTMODE_BY_TYPE[inputType] || [];
        Array.prototype.forEach.call(select.options, function (option) {
            if (option.value === '' || option.value === 'none' || option.selected) return;
            option.disabled = allowed.indexOf(option.value) === -1;
        });
    }

    // --- Editor-friendly constraints (issue #17) ---
    // The stored value stays the JSON array ConstraintResolver reads.
    // These pure functions map between that JSON and a structured
    // representation the DOM panel edits; anything unrecognised is
    // kept verbatim in `raw` so round-tripping never loses data.
    var CONSTRAINT_CHECKBOXES = ['NotBlank', 'Email', 'Url', 'Uuid', 'Ip', 'Hostname', 'Positive', 'Negative'];
    var CONSTRAINT_REGEX_PRESETS = {
        '': 'Custom pattern',
        '/^[A-Z0-9]+$/i': 'Uppercase letters and digits',
        '/^[a-z0-9._%+-]+@[a-z0-9.-]+\\.[a-z]{2,}$/i': 'E-mail address',
        '/^\\+?[0-9 ()-]+$/': 'Phone number',
        '/^[A-Za-z0-9_-]{3,}$/': 'Slug / handle',
    };

    function parseConstraintsJson(json) {
        var structured = { checks: {}, lengthMin: '', lengthMax: '', rangeMin: '', rangeMax: '', regex: '', raw: [] };
        if (!json || !String(json).trim()) return structured;
        var decoded;
        try { decoded = JSON.parse(json); } catch (e) { structured.raw = [{ type: 'InvalidJson', value: String(json) }]; return structured; }
        if (!Array.isArray(decoded)) { structured.raw = [{ type: 'InvalidJson', value: String(json) }]; return structured; }
        decoded.forEach(function (def) {
            if (!def || typeof def !== 'object' || !def.type) { structured.raw.push(def); return; }
            if (CONSTRAINT_CHECKBOXES.indexOf(def.type) !== -1 && Object.keys(def).length === 1) {
                structured.checks[def.type] = true;
            } else if (def.type === 'Length') {
                structured.lengthMin = def.min !== undefined ? String(def.min) : '';
                structured.lengthMax = def.max !== undefined ? String(def.max) : '';
            } else if (def.type === 'Range') {
                structured.rangeMin = def.min !== undefined ? String(def.min) : '';
                structured.rangeMax = def.max !== undefined ? String(def.max) : '';
            } else if (def.type === 'Regex' && def.pattern) {
                structured.regex = def.pattern;
            } else {
                structured.raw.push(def);
            }
        });
        return structured;
    }

    function serializeStructuredConstraints(structured) {
        var out = [];
        CONSTRAINT_CHECKBOXES.forEach(function (name) {
            if (structured.checks && structured.checks[name]) out.push({ type: name });
        });
        if (structured.lengthMin !== '' || structured.lengthMax !== '') {
            var length = { type: 'Length' };
            if (structured.lengthMin !== '') length.min = Number(structured.lengthMin);
            if (structured.lengthMax !== '') length.max = Number(structured.lengthMax);
            out.push(length);
        }
        if (structured.rangeMin !== '' || structured.rangeMax !== '') {
            var range = { type: 'Range' };
            if (structured.rangeMin !== '') range.min = Number(structured.rangeMin);
            if (structured.rangeMax !== '') range.max = Number(structured.rangeMax);
            out.push(range);
        }
        if (structured.regex) out.push({ type: 'Regex', pattern: structured.regex });
        (structured.raw || []).forEach(function (def) { out.push(def); });
        return JSON.stringify(out);
    }

    function buildConstraintsPanel(row) {
        var input = row.querySelector('input[name*="[form_builder_constraints]"], textarea[name*="[form_builder_constraints]"]');
        if (!input || row.querySelector('.fb-constraints-panel')) return;
        var panel = document.createElement('div');
        panel.className = 'fb-constraints-panel';
        var structured = parseConstraintsJson(input.value);
        var sync = function () {
            var next = { checks: {}, lengthMin: '', lengthMax: '', rangeMin: '', rangeMax: '', regex: '', raw: structured.raw };
            panel.querySelectorAll('input[data-fb-constraint]').forEach(function (el) {
                if (el.type === 'checkbox' && el.checked) next.checks[el.getAttribute('data-fb-constraint')] = true;
                if (el.type === 'number' && el.value !== '') next[el.getAttribute('data-fb-constraint')] = el.value;
            });
            var regexInput = panel.querySelector('[data-fb-constraint="regex"]');
            if (regexInput) next.regex = regexInput.value;
            input.value = serializeStructuredConstraints(next);
            structured = next;
        };
        CONSTRAINT_CHECKBOXES.forEach(function (name) {
            var labelEl = document.createElement('label');
            var checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.setAttribute('data-fb-constraint', name);
            checkbox.checked = !!structured.checks[name];
            checkbox.addEventListener('change', sync);
            labelEl.appendChild(checkbox);
            labelEl.appendChild(document.createTextNode(' ' + name));
            panel.appendChild(labelEl);
        });
        [['lengthMin', 'Min length'], ['lengthMax', 'Max length'], ['rangeMin', 'Min value'], ['rangeMax', 'Max value']].forEach(function (pair) {
            var numberInput = document.createElement('input');
            numberInput.type = 'number';
            numberInput.setAttribute('data-fb-constraint', pair[0]);
            numberInput.placeholder = pair[1];
            numberInput.value = structured[pair[0]];
            numberInput.addEventListener('input', sync);
            panel.appendChild(numberInput);
        });
        var regexInput = document.createElement('input');
        regexInput.setAttribute('data-fb-constraint', 'regex');
        regexInput.placeholder = 'Regex pattern, e.g. /^[A-Z0-9]+$/i';
        regexInput.value = structured.regex;
        regexInput.addEventListener('input', sync);
        panel.appendChild(regexInput);
        row.appendChild(panel);
    }

    function isVisibleByConditionals(type, field, values) {
        var rules = CONDITIONALS.filter(function (r) { return r.field === field; });
        if (!rules.length) return true;
        var controllerValue = values[rules[0].controller];
        if (controllerValue === undefined || controllerValue === '') return true; // no selection yet: show
        return rules[0].allowed.indexOf(controllerValue) !== -1;
    }

    // Native HTML attribute -> aria_* field suppressed when the native
    // attribute is set (plan §5). Native wins; never auto-sync.
    var ARIA_SUPPRESSION = {
        hidden: 'aria_hidden',
        disabled: 'aria_disabled',
        readonly: 'aria_readonly',
        required: 'aria_required',
        checked: 'aria_checked',
        selected: 'aria_selected',
    };

    function isSuppressedByNative(field, values) {
        for (var native in ARIA_SUPPRESSION) {
            if (ARIA_SUPPRESSION[native] === field && isTruthy(values[native])) return true;
        }
        return false;
    }

    function isTruthy(v) {
        return v === true || v === '1' || v === 'true' || v === 'on';
    }

    function storageKey(type, sectionId) {
        return STORAGE_PREFIX + type + ':' + sectionId;
    }

    function loadOpenState(storage, type, sectionId) {
        try {
            var v = storage.getItem(storageKey(type, sectionId));
            return v === null ? null : v === '1';
        } catch (e) { return null; }
    }

    function saveOpenState(storage, type, sectionId, open) {
        try { storage.setItem(storageKey(type, sectionId), open ? '1' : '0'); } catch (e) { /* storage unavailable */ }
    }

    // Per-type role allowlist (plan §5.1). Mirrors ContentFormFactory::ROLE_ALLOWLIST.
    // Non-allowed options are disabled, never removed, so a stored value stays visible.
    var ROLE_ALLOWLIST = {
        form_builder_form: ['form', 'search'],
        form_builder_input: ['combobox', 'switch', 'textbox', 'slider', 'spinbutton'],
        form_builder_textarea: ['textbox'],
        form_builder_select: ['combobox', 'listbox'],
        form_builder_option: ['option'],
        form_builder_optgroup: ['group'],
        form_builder_fieldset: ['group'],
        form_builder_horizontal_group: ['group'],
        form_builder_button: ['button', 'link'],
        form_builder_datalist: [],
        form_builder_output: ['status', 'alert'],
        form_builder_progress: ['progressbar'],
        form_builder_meter: ['meter'],
    };

    function filterRoleOptions(row, type) {
        var select = row.querySelector('select[name*="[form_builder_role]"]');
        if (!select) return;
        var allowed = ROLE_ALLOWLIST['form_builder_' + type] || [];
        Array.prototype.forEach.call(select.options, function (option) {
            if (option.value === '' || option.selected) return; // keep placeholder and stored value
            option.disabled = allowed.indexOf(option.value) === -1;
        });
    }

    // --- DOM layer (browser only) ---
    // Real input names look like
    //   ezplatform_content_forms_content_edit[fieldsData][form_builder_name][value]
    // i.e. a single form_builder_<field> segment and no type segment.
    function fieldFromName(name) {
        var m = /\[form_builder_([a-z_0-9]+)\]/.exec(name || '');
        return m ? m[1] : null;
    }
    // Field identifier for a row: first input with a form_builder_* name.
    // Matrix fields (data_attributes, alpine_attributes) render no named
    // inputs inside the row shell, so fall back to the label's `for`
    // attribute, which encodes it as ..._form_builder_<field>_value.
    function fieldFromRow(row) {
        var inputs = row.querySelectorAll('input, select, textarea');
        for (var i = 0; i < inputs.length; i++) {
            var f = fieldFromName(inputs[i].name);
            if (f) return f;
        }
        var label = row.querySelector('label[for]');
        if (label) {
            var m = /_form_builder_([a-z_0-9]+)_value$/.exec(label.getAttribute('for') || '');
            if (m) return m[1];
        }
        return null;
    }
    // The content type is not in the input names, so detect it from the
    // set of field identifiers present. Decision tree, not signatures:
    // fields hydrate at different times, so requiring several distinctive
    // fields mis-detects (e.g. rows/cols appear before accept/pattern).
    function detectType(fieldNames) {
        var present = {};
        fieldNames.forEach(function (f) { present[f] = true; });
        var has = function () {
            for (var i = 0; i < arguments.length; i++) if (present[arguments[i]]) return true;
            return false;
        };
        if (present.submission_action) return 'form';
        if (has('low', 'high', 'optimum')) return 'meter';
        if (present.type) {
            return has('accept', 'pattern', 'checked', 'min', 'max', 'step', 'maxlength', 'minlength', 'list', 'dirname', 'placeholder', 'multiple', 'size')
                ? 'input'
                : 'button';
        }
        if (has('rows', 'cols', 'wrap')) return 'textarea';
        if (present.value && present.max) return 'progress';
        if (has('default_value', 'for')) return 'output';
        if (present.value && present.selected) return 'option';
        if (has('multiple', 'size')) return 'select';
        if (present.hide_label && present.disabled) return 'fieldset';
        if (present.label && present.disabled) return 'optgroup';
        if (present.id && present.hidden) return 'datalist';
        if (present.name && present.label && present.helper_text && present.order) return 'horizontal_group';
        return null;
    }
    function readValue(row, field) {
        var input = row.querySelector('input[name*="[form_builder_' + field + ']"], select[name*="[form_builder_' + field + ']"], textarea[name*="[form_builder_' + field + ']"]');
        if (!input) return undefined;
        if (input.type === 'checkbox') return input.checked;
        return input.value;
    }
    function collectValues(rows) {
        var values = {};
        rows.forEach(function (row) {
            var f = fieldFromRow(row);
            if (f) values[f] = readValue(row, f);
        });
        return values;
    }
    function applyConditionalsAndSuppression(rows, type) {
        var values = collectValues(rows);
        rows.forEach(function (row) {
            var f = fieldFromRow(row);
            if (!f) return;
            var hide = isHiddenField(type, f) || !isVisibleByConditionals(type, f, values) || isSuppressedByNative(f, values);
            row.style.display = hide ? 'none' : '';
            row.setAttribute('data-fb-hidden', hide ? '1' : '0');
            if (f === 'inputmode') filterInputmodeOptions(row, values.type);
            if (f === 'constraints') buildConstraintsPanel(row);
        });
    }
    function groupRows(form) {
        // Collect rows first: removing an existing wrapper detaches them.
        var rows = Array.prototype.slice.call(form.querySelectorAll('.ibexa-field-edit.ibexa-form-field'));
        if (!rows.length) return;
        var existing = form.querySelector('.fb-editor-layout');
        // Capture the anchor BEFORE removing the existing wrapper: after
        // removal the rows are still children of the detached wrapper, so
        // rows[0].parentNode would be the wrapper itself and
        // insertBefore(wrapper, rows[0].nextSibling) throws NotFoundError,
        // leaving every row detached from the document.
        var anchorParent = existing ? existing.parentNode : rows[0].parentNode;
        var anchorNext = existing ? existing.nextSibling : rows[0].nextSibling;
        if (existing) existing.remove();
        var fieldNames = rows.map(function (row) {
            return fieldFromRow(row);
        }).filter(Boolean);
        var type = detectType(fieldNames);
        if (!type) return;
        var bySection = {};
        rows.forEach(function (row) {
            var f = fieldFromRow(row);
            if (!f) return;
            (bySection[classify(type, f)] = bySection[classify(type, f)] || []).push(row);
        });
        var wrapper = document.createElement('div');
        wrapper.className = 'fb-editor-layout';
        var main = document.createElement('div'); main.className = 'fb-editor-main';
        var sidebar = document.createElement('div'); sidebar.className = 'fb-editor-sidebar';
        // Main column: all main sections together, sorted by MAIN_ORDER
        // when defined (so type/placeholder can interleave with Identity).
        var mainRows = [];
        SECTIONS.forEach(function (section) {
            if (section.main) mainRows = mainRows.concat(bySection[section.id] || []);
        });
        if (MAIN_ORDER[type]) {
            mainRows.sort(function (a, b) {
                var ia = MAIN_ORDER[type].indexOf(fieldFromRow(a));
                var ib = MAIN_ORDER[type].indexOf(fieldFromRow(b));
                return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
            });
        }
        mainRows.forEach(function (r) { main.appendChild(r); });
        SECTIONS.forEach(function (section) {
            var sectionRows = bySection[section.id] || [];
            if (!sectionRows.length || section.main) return;
            {
                var details = document.createElement('details');
                details.className = 'fb-editor-section';
                details.dataset.fbSection = section.id;
                var saved = loadOpenState(window.localStorage, type, section.id);
                details.open = saved === null ? false : saved;
                details.addEventListener('toggle', function () {
                    saveOpenState(window.localStorage, type, section.id, details.open);
                });
                var summary = document.createElement('summary');
                summary.textContent = section.label;
                details.appendChild(summary);
                sectionRows.forEach(function (r) { details.appendChild(r); });
                sidebar.appendChild(details);
            }
        });
        wrapper.appendChild(main); wrapper.appendChild(sidebar);
        if (!anchorParent || (anchorNext && anchorNext.parentNode !== anchorParent)) {
            form.appendChild(wrapper);
        } else {
            anchorParent.insertBefore(wrapper, anchorNext);
        }
        rows.forEach(function (row) {
            var f = fieldFromRow(row);
            if (f === 'role') filterRoleOptions(row, type);
        });
        applyConditionalsAndSuppression(rows, type);
        form.addEventListener('change', function () { applyConditionalsAndSuppression(rows, type); });
    }
    function init() {
        var lastSignature = '';
        var timer = null;
        var regroup = function () {
            // Rows and their inputs hydrate at different times (matrix
            // widgets render inputs late), so key on both counts.
            var signature = document.querySelectorAll('.ibexa-field-edit.ibexa-form-field').length + ':'
                + document.querySelectorAll('.ibexa-field-edit input, .ibexa-field-edit select, .ibexa-field-edit textarea').length;
            if (signature === lastSignature) return;
            lastSignature = signature;
            document.querySelectorAll('form').forEach(function (form) {
                if (form.querySelector('[name*="[form_builder_"]')) groupRows(form);
            });
        };
        regroup();
        // Ibexa hydrates most field widgets via JS after DOMContentLoaded,
        // so re-group whenever new field rows appear.
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(function () {
                clearTimeout(timer);
                timer = setTimeout(regroup, 300);
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    var api = {
        SECTIONS: SECTIONS, CONDITIONALS: CONDITIONALS, ARIA_SUPPRESSION: ARIA_SUPPRESSION,
        ROLE_ALLOWLIST: ROLE_ALLOWLIST, HIDDEN_FIELDS: HIDDEN_FIELDS, INPUTMODE_BY_TYPE: INPUTMODE_BY_TYPE,
        CONSTRAINT_CHECKBOXES: CONSTRAINT_CHECKBOXES, CONSTRAINT_REGEX_PRESETS: CONSTRAINT_REGEX_PRESETS,
        classify: classify, isVisibleByConditionals: isVisibleByConditionals,
        isSuppressedByNative: isSuppressedByNative, isTruthy: isTruthy, isHiddenField: isHiddenField,
        parseConstraintsJson: parseConstraintsJson, serializeStructuredConstraints: serializeStructuredConstraints,
        storageKey: storageKey, loadOpenState: loadOpenState, saveOpenState: saveOpenState,
        fieldFromName: fieldFromName, detectType: detectType, init: init,
    };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    global.FormBuilderFieldEditor = api;
    if (typeof document !== 'undefined' && document.addEventListener) {
        document.addEventListener('DOMContentLoaded', init);
    }
})(typeof window !== 'undefined' ? window : globalThis);
