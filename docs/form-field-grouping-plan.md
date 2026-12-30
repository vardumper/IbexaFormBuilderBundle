# Form field grouping plan

![Editing a Form in the Admin UI — the grouped field editor](/screenshots/form-edit.png)

Status: **plan, agreed 2026-12-29** (grill-with-docs session). No editor code
has been written yet. Phase 1 (dead-attribute fix) is done but unpushed —
see §2. Implementation order: **`ibexa-5` first, then port to `ibexa-6`**
with a written per-tree delta list, per `AGENTS.md`.

## 1. Problem

Editing a field in the Ibexa Admin UI renders one flat, position-ordered
list of field definitions — up to 84 fields for `input`, 62 for `textarea`,
55 for `button` — with no grouping, no tabs, no columns, and no conditional
visibility. The list is mostly repeated shared blocks (identity, `role` +
up to 26 `aria_*`, global HTML attributes, `data_attributes` /
`alpine_attributes` matrices), so the fields an editor actually touches are
buried under accessibility and escape-hatch fields. Some fields only make
sense for a specific value of another field (e.g. `accept` only for
`input[type=file]`), and many `aria_*` fields duplicate native HTML
attributes (`hidden`/`aria-hidden`, `disabled`/`aria-disabled`, …).

Facts that shape this plan (verified against the code, branch `ibexa-6`
@ `6c45102`):

- **13 content types = 1 form + 12 field types**, not 13 field types:
  `form`, `input`, `textarea`, `select`, `option`, `optgroup`, `fieldset`,
  `horizontal_group`, `button`, `datalist`, `output`, `progress`, `meter`.
  (`form_builder_choice` in README/listeners is stale.)
- There is **no custom field-edit form**. Editing is Ibexa Admin UI driven
  entirely by field definitions created by
  `src/Command/InstallContentTypesCommand.php::getContentTypeDefinitions()`.
  The only Symfony `AbstractType` in the bundle is the submissions filter.
  The bundle ships **no JS/CSS assets**.
- The frontend form is built dynamically in
  `src/Service/ContentFormFactory.php`, not from a `FormType`.
- Field definitions are identical on `ibexa-5` and `ibexa-6`; grouping is
  therefore portable, with the delta list confined to the factory/theme.

## 2. Phase 1 — dead-attribute audit (done, unpushed)

Commit `6c8bd5e` ("chore: add missing atributes") added ~1,875 lines of
field definitions without wiring them into `ContentFormFactory`, so many
editable attributes were silently dropped at render. Fixed, kept, unpushed:

| Branch | Commit | What |
|---|---|---|
| `ibexa-5` | `c901241` | wire dead editor attributes through `ContentFormFactory` |
| `ibexa-6` | `6c45102` | cherry-pick of `c901241` (delta: none in the fix itself) |

Covered: 8 dropped field attributes (`accesskey`, `autocapitalize`,
`contenteditable`, `spellcheck`, `alt`, `src`, `height`, `width`);
form-level attributes threaded through `getFormStructure()` → `createForm()`
(`enctype`, `novalidate`, `target`, `accept-charset`, `autocomplete`,
`autocorrect`, `id/class/style/…`, `data_attributes`/`alpine_attributes`,
form `aria_*`); `isOptionContent()` fixed (`'option'` → `form_builder_option`,
choices were skipped entirely); option `disabled` → `choice_attr`,
`selected` → form `data`; `optgroup` children recurse into grouped choices;
`input type=image|month|week|datetime-local` mapped to `TextType` with
`attr[type]` preserved (previously `InvalidArgumentException` — the form
could not render at all).

**Deliberately left (still open, tracked in §8):** `form_builder_action`
(overridden by the generated route URL by design), `optgroup.disabled` and
option `aria_*` (no `ChoiceType` channel), the unreachable `expanded` match
arm (no content type defines an `expanded` field), `OrderSyncListener`'s
stale `form_builder_choice` entry, and non-text rendering for
`datalist`/`output`/`progress`/`meter` (currently `TextType`/compound
fallbacks).

## 3. Decisions (settled in the grill)

| # | Decision |
|---|---|
| D1 | **Scope:** grouping + dead-field audit first. Group only what renders. |
| D2 | **Mechanism:** custom editor as target, native-only interim first (§6). |
| D3 | **Taxonomy:** universal skeleton, type-specific fill (§4). Same section order and names everywhere; sections with no applicable fields are omitted. |
| D4 | **ARIA:** full block kept — but governed by the native-vs-ARIA rules in §5. No silent deletion of existing field definitions. |
| D5 | **Layout:** two columns — bigger **main column** (minimal/most-common settings) + smaller **sidebar column** with `<details>`/`<summary>` for all other groups. No tabs. |
| D6 | **Conditional visibility:** JS hides irrelevant groups on change, **preserving values** (fields stay in the DOM, not cleared); a "show hidden fields" fallback exists. Server rendering must tolerate stale values from a previous type. |
| D7 | **Form settings:** *Submission & notifications* is a first-class, visible main-column section for the `form` type (§7). |
| D8 | **Sidebar:** non-sticky; `<details>` open/close state persisted in `localStorage`, per field type, surviving page reload. |
| D9 | **Branches/deliverable:** branch-agnostic plan; implement `ibexa-5` first, then port to `ibexa-6` with a delta list. This file + `GLOSSARY.md` + ADR 0003. |
| D10 | **Phase 1 commits kept** (unpushed); push only on explicit instruction. |

## 4. Universal skeleton

Every field type uses the same section order. A section appears in the main
column only if it is "most common" for that type; everything else goes to
the sidebar as a `<details>` block, in this fixed order:

**Main column (always visible, single column)**

1. **Identity** — `name`, `label`, `helper_text`, `order`
2. **Presentation** — `hide_label`, `label_wrap`, `label_after` (where defined)
3. **Type-specific main** — the 5–10 fields a typical editor touches for
   this type (see §7 tables). For `form`: *Submission & notifications*.
4. **Validation** — only where it is the type's main concern
   (`constraints`, `required`, `maxlength`/`minlength`, `pattern`).

**Sidebar column (non-sticky; `<details>` blocks, fixed order)**

1. **Validation & constraints** (when not in main)
2. **HTML attributes** — global block + type-specific HTML attributes
3. **Accessibility (ARIA)** — full `aria_*` block, governed by §5
4. **Advanced / escape hatches** — `data_attributes`, `alpine_attributes`,
   `role`, exotic attributes (`popover*`, `command*`, `form*` overrides)

Rules:

- `name`/`label`/`helper_text`/`order` are Identity on every type that has
  them — never buried in the sidebar.
- `data_attributes` and `alpine_attributes` are always sidebar/Advanced,
  never main. They are escape hatches, not everyday settings.
- `role` lives in Accessibility (it is an ARIA concept), not in HTML.
- A `<details>` block with no fields for a type is omitted entirely.
- The native interim (§6) approximates this by reordering field definitions
  into Identity → Type-specific main → Validation → HTML → ARIA → Advanced,
  and by renaming/clarifying labels. It cannot do columns, `<details>`, or
  conditional hiding — that is what the custom editor is for.

## 5. Native HTML vs ARIA — rendering contract

**Governing principle:** native HTML wins; ARIA is a fallback for
non-native/custom widgets, never a duplicate of a native state. ARIA never
changes behaviour, focusability, submission, or validation — native
attributes do. Setting ARIA to a value matching implicit native semantics
is not recommended (WAI-ARIA in HTML, "Rules for Use of ARIA in HTML";
Using ARIA, Rule 1).

**Therefore: never auto-set `aria-*` from a native attribute.** Auto-syncing
creates two writers that diverge, and for `aria-hidden` it actively creates
focus traps. Instead, when the native attribute is set, the corresponding
`aria_*` editor field is **hidden/disabled with an explanatory note** and
any stored value is **stripped on render** (value preserved in the editor,
not emitted). The full ARIA block stays in the editor (D4) for discovery
and for custom-widget use — it is just not emitted redundantly.

| Native | ARIA twin | Editor behaviour when native is set | Notes |
|---|---|---|---|
| `hidden` | `aria-hidden` | Hide/disable `aria-hidden`; strip `aria-hidden=true` on render | `hidden` already removes the element from the accessibility tree *and* focus. `aria-hidden` alone leaves it visible and focusable — a trap. Warn/block `aria-hidden` on or above focusable elements; legitimate use is decorative, non-focusable content only. |
| `disabled` | `aria-disabled` | Hide/disable `aria-disabled`; strip on render | Native also excludes from submission and blocks validation. Keep `aria-disabled` only for custom widgets / explicit "focusable-but-disabled" mode, with a warning that it still focuses and submits unless JS/CSS suppresses it. |
| `readonly` | `aria-readonly` | Hide/disable; strip on render | `readonly` ≠ `disabled`: still focusable and submitted. |
| `required` | `aria-required` | Hide/disable; strip on render | Native blocks submission and announces via `:required`. Warn if `aria-required` is used without JS submit-blocking, and if the label already says "(required)". |
| `checked` (checkbox/radio) | `aria-checked` | Hide/disable; strip on render | Spec: `aria-checked` **must not** be used on elements supporting `checked`. Keep for custom `role=checkbox/radio/switch` only. |
| `selected` (`<option>`) | `aria-selected` | Hide/disable; strip on render | `aria-selected` is for `role=option/tab/…` composite widgets. |
| — (no native) | `aria-pressed` | Always visible for `button` | Toggle state; JS must toggle it. Warn on `type=submit/reset`. |
| — (no native) | `aria-live` | Visible on containers/message areas, not plain fields | Default `polite`; warn on `assertive`. Prefer implicit `role=status`/`role=alert` where possible. |
| `<label>` present | `aria-labelledby` | Hide/disable (or lock to generated label id) | `aria-labelledby` *overrides* `<label>` in the accessible-name calculation — never auto-sync a separate one. |
| visible label | `aria-label` | Hide/disable; warn if both set | Keep only for icon-only controls with no visible label. Never auto-copy `title` or `placeholder` into it. |
| helper text | `aria-describedby` | **Auto-populate** from helper-text id (one-way, safe) | The correct wiring for helper/error text. Allow multiple ids (helper + error). |
| — (no native) | `aria-invalid` | Keep, but **runtime-derived** | No `invalid` attribute exists; validity is computed. Do not let authors hard-code `aria-invalid=true` on a pristine field; generate from validation state. |
| `tabindex` | — (no ARIA equivalent) | Restrict to `0`/`-1`; warn/block `>0` | Auto-suggest `0` when a custom interactive `role` is set on a non-focusable element. |
| `title` | — | Keep as tooltip-only, with warning | Not an accessible name; never auto-copy to `aria-label`. |

Sources: [WAI-ARIA in HTML](https://www.w3.org/TR/html-aria/#rules-wd),
[Using ARIA](https://www.w3.org/TR/using-aria/#rule1),
[MDN aria-hidden](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-hidden),
[MDN aria-disabled](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-disabled),
[MDN aria-required](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-required),
[MDN aria-checked](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-checked),
[MDN aria-live](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-live),
[MDN aria-describedby](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-describedby),
[MDN aria-labelledby](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-labelledby),
[WHATWG HTML — interaction](https://html.spec.whatwg.org/dev/interaction.html).

Consequences for the editor: §5 is a **rendering contract**, not just UI
polish. `ContentFormFactory` must strip suppressed `aria_*` values even if
the editor (or a stale stored value) contains them, and the custom editor
must apply the same suppression rules client-side. `progress`/`meter`:
`aria-valuemin/max/now/text` are derived from `value`/`min`/`max` at render
time, not authored statically.

### 5.1 `role` — category and allowed values

`role` belongs to the sidebar **Accessibility** section (it is an ARIA
concept, not HTML), never the main column. The current field definition
offers the same 34 values (`alert`, `application`, `article`, `banner`,
`button`, … `tooltip`) on every type — most of which can never be correct
on a form field. Since `ContentFormFactory` renders native Symfony
controls, native elements already carry **implicit roles**; an explicit
`role` that merely repeats the implicit one is redundant, and one that
differs overrides the native semantics. The default must therefore be
**empty (implicit)**, with a per-type allowlist of roles that change
semantics or are needed for a custom (non-native) rendering:

| Type | Implicit role (native rendering) | Allowlist (explicit `role` only when…) |
|---|---|---|
| `form` | `form` (landmark, only when labelled) | `form`, `search` (search forms). No `role` field exists today — add it here only. |
| `input` | `textbox` (text-like), `searchbox` (`search`), `spinbutton` (`number`), `slider` (`range`), `checkbox`, `radio`, `button` (`submit`/`reset`/`button`) | `combobox` (datalist/autocomplete custom widget), `switch` (custom toggle), `textbox`/`slider`/`spinbutton` only for custom rendering |
| `textarea` | `textbox` | `textbox` only for custom rendering |
| `select` | `combobox` (single), `listbox` (`multiple`/`size>1`) | `listbox`/`combobox` only for custom rendering |
| `option` | `option` | `option` only for custom rendering |
| `optgroup` | `group` | `group` only |
| `fieldset` | `group` | `group` only |
| `horizontal_group` | `group` (div wrapper) | `group` only |
| `button` | `button` | `button` only; `link` only if ever rendered as `<a>` |
| `datalist` | none | none (omit the `role` field) |
| `output` | `status` | `status`, `alert` (assertive variant) |
| `progress` | `progressbar` | `progressbar` only |
| `meter` | `meter` | `meter` only |

Never offered on field types: document/landmark roles (`banner`,
`complementary`, `contentinfo`, `main`, `navigation`, `region`,
`article`, `heading`, `list`, `listitem`, `tooltip`, `dialog`,
`application`) and composite-widget roles (`grid`, `tab`, `tablist`,
`tabpanel`, `menu`, `menubar`, `menuitem*`, `toolbar`, `tree*`) — none of
these field types render such a widget. `none`/`presentation` should be
warned against on focusable fields (see §5, `aria-hidden` row). The
current list also misses values that *are* relevant (`searchbox`,
`combobox`, `spinbutton`, `switch`, `option`, `progressbar`, `meter`,
`radiogroup`) — the allowlist above replaces the generic list per type.
Sources: [WAI-ARIA in HTML](https://www.w3.org/TR/html-aria/),
[MDN ARIA Roles](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Roles),
[MDN form role](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Roles/form_role).

## 6. Native interim (before the custom editor)

Doable with field-definition changes only, on `ibexa-5` first:

1. Reorder every type's field definitions into the §4 skeleton order
   (Identity → Type-specific main → Validation → HTML → ARIA → Advanced).
2. Clarify labels where the current name is opaque (e.g. distinguish
   native `hidden` from `aria-hidden`, `disabled` from `aria-disabled`).
3. Keep the full ARIA block (D4) — the interim cannot hide it, so ordering
   + labelling is the improvement.
4. Do **not** delete field definitions in the interim. Deletions are a
   separate, flagged decision (existing content may already use them).

## 7. Per-type grouping

Field lists below are the current definitions in
`InstallContentTypesCommand.php` (verified 2026-12-29). "Main" = main
column; "Sidebar" = `<details>` block(s). Global HTML block
(`id, class, style, title, lang, dir, tabindex, accesskey, hidden,
draggable, translate, slot`) always goes to sidebar **HTML attributes**
unless noted. `data_attributes` + `alpine_attributes` always go to sidebar
**Advanced**. `role` always goes to sidebar **Accessibility**.

### 7.1 `form` (36 fields) — the form itself

| Main | Sidebar |
|---|---|
| Identity: `name`, `method` | HTML: `action`*, `enctype`, `autocomplete`, `novalidate`, `target`, `accept_charset`, `autocorrect` + global block |
| **Submission & notifications**: `submission_action`, `notification_email`, `notification_email_cc`, `notification_email_bcc`, `email_subject` | Accessibility: full `aria_*` block (8 fields) |
| | Advanced: `data_attributes`, `alpine_attributes` |

\* `action` is overridden by the generated route URL in `FormController` —
keep the field (it documents intent) but label it as such in the interim;
decide in the custom editor whether to keep, hide, or remove it.

Conditional: `notification_email*` / `email_subject` are relevant only when
`submission_action` is `email` or `both`; hide them (preserving values)
when it is `store`. `enctype` is relevant only for `multipart/form-data`
(file uploads) — hide otherwise.

### 7.2 `input` (84 fields) — the largest form

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `helper_text`, `order` | Validation: `constraints` |
| Presentation: `hide_label`, `label_wrap`, `label_after` | HTML: `accept`, `alt`, `src`, `height`, `width`, `list`, `dirname`, `form_owner`, `form*` overrides, `popovertarget*`, `autocapitalize`, `autofocus`, `contenteditable`, `inputmode`, `spellcheck` + global block |
| Type-specific: `type`, `value`, `placeholder`, `pattern`, `required`, `disabled`, `readonly`, `checked`, `multiple`, `autocomplete`, `autocorrect`, `maxlength`, `minlength`, `size`, `min`, `max`, `step` | Accessibility: full `aria_*` block (26 fields), §5 suppression |
| | Advanced: `data_attributes`, `alpine_attributes` |

Conditional (hide, preserve values): `accept` → `type=file`; `alt/src/height/width` → `type=image`; `checked` → `type=checkbox|radio`; `multiple` → `type=email|file`; `min/max/step` → `type=number|range|date|time|datetime-local|month|week`; `form*` overrides → `type=submit|image`; `list` → `type` with a `datalist` (any type, but only meaningful when a datalist exists); `pattern`/`maxlength`/`minlength` → text-like types. `aria-valuemin/max/now/text` → numeric/date types only; `aria-checked` → checkbox/radio (and suppressed by §5 when `checked` is set); `aria-pressed` → `type=button`.

### 7.3 `textarea` (62 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `helper_text`, `order` | Validation: `constraints`, `maxlength`, `minlength` |
| Presentation: `hide_label`, `label_wrap`, `label_after` | HTML: `wrap`, `autocorrect`, `dirname`, `form_owner`, `autocapitalize`, `autofocus`, `contenteditable`, `inputmode`, `spellcheck`, `popover` + global block |
| Type-specific: `placeholder`, `autocomplete`, `required`, `disabled`, `readonly`, `rows`, `cols` | Accessibility: full `aria_*` block (23 fields), §5 suppression |
| | Advanced: `data_attributes`, `alpine_attributes` |

### 7.4 `select` (58 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `helper_text`, `order` | Validation: `constraints` |
| Presentation: `hide_label`, `label_wrap`, `label_after` | HTML: `autocorrect`, `form_owner`, `autocapitalize`, `autofocus`, `contenteditable`, `inputmode`, `spellcheck`, `popover` + global block |
| Type-specific: `autocomplete`, `disabled`, `multiple`, `required`, `size` | Accessibility: full `aria_*` block (25 fields), §5 suppression |
| | Advanced: `data_attributes`, `alpine_attributes` |

Note: children are `option`/`optgroup` content items, not fields on this
type. The custom editor should surface "options are edited as child
content" prominently in the main column (link/action), rather than leaving
it implicit. `aria-multiselectable` is suppressed when `multiple` is set
(§5 pattern).

### 7.5 `option` (41 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `value`, `order` | HTML: `autocapitalize`, `contenteditable`, `inputmode`, `spellcheck`, `popover` + global block |
| Type-specific: `disabled`, `selected` | Accessibility: full `aria_*` block (14 fields), §5 suppression (`aria-selected` suppressed by `selected`) |
| | Advanced: `data_attributes`, `alpine_attributes` |

### 7.6 `optgroup` (35 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `order` | HTML: `autocapitalize`, `contenteditable`, `inputmode`, `spellcheck`, `popover` + global block |
| Type-specific: `disabled` | Accessibility: full `aria_*` block (11 fields) |
| | Advanced: `data_attributes`, `alpine_attributes` |

`disabled` is currently not rendered (no `ChoiceType` channel) — see §8.

### 7.7 `fieldset` (42 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label` (legend), `helper_text`, `order` | HTML: `autocorrect`, `form_owner`, `autocapitalize`, `autofocus`, `contenteditable`, `inputmode`, `spellcheck`, `popover` + global block |
| Presentation: `hide_label` (hide legend) | Accessibility: full `aria_*` block (13 fields), §5 suppression |
| Type-specific: `disabled` | Advanced: `data_attributes`, `alpine_attributes` |

Children are nested fields; surface that in the main column as for `select`.

### 7.8 `horizontal_group` (4 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `helper_text`, `order` | — (none) |

No sidebar. Children are nested fields; surface that in the main column.

### 7.9 `button` (55 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `helper_text`, `order` | HTML: `autocorrect`, `form_owner`, `form*` overrides, `popovertarget*`, `command`, `commandfor`, `autocapitalize`, `autofocus`, `contenteditable`, `inputmode`, `spellcheck` + global block |
| Type-specific: `type`, `value`, `disabled` | Accessibility: full `aria_*` block (16 fields), §5 suppression |
| | Advanced: `data_attributes`, `alpine_attributes` |

Conditional: `form*` overrides → `type=submit`; `aria-pressed` → toggle
buttons only (warn on `submit`/`reset`); `aria-checked` → only with a
custom `role`.

### 7.10 `datalist` (8 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `order` | HTML: `id`, `class`, `style`, `hidden` |
| | Advanced: `data_attributes`, `alpine_attributes` |

No label/helper_text. Children are presumably `option` items; the custom
editor should surface that, and rendering as `<datalist>` is an open item
(§8).

### 7.11 `output` (20 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `order` | HTML: `id`, `class`, `style`, `hidden` |
| Type-specific: `default_value`, `for`, `form_owner` | Accessibility: `aria_*` block (8 fields) |
| | Advanced: `data_attributes`, `alpine_attributes` |

Rendering as `<output>` (currently `TextType` fallback) is an open item (§8).

### 7.12 `progress` (18 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `order` | HTML: `id`, `class`, `style`, `hidden` |
| Type-specific: `value`, `max` | Accessibility: `aria_*` block (8 fields) — `aria-valuemin/max/now/text` derived from `value`/`max` at render (§5) |
| | Advanced: `data_attributes`, `alpine_attributes` |

Rendering as `<progress>` is an open item (§8).

### 7.13 `meter` (23 fields)

| Main | Sidebar |
|---|---|
| Identity: `name`, `label`, `order` | HTML: `id`, `class`, `style`, `hidden` |
| Type-specific: `value`, `min`, `max`, `low`, `high`, `optimum`, `form_owner` | Accessibility: `aria_*` block (8 fields) — derived at render (§5) |
| | Advanced: `data_attributes`, `alpine_attributes` |

Rendering as `<meter>` is an open item (§8).

## 8. Open items (not decided by this plan)

- **Native rendering for `datalist` / `output` / `progress` / `meter`** —
  currently `TextType`/compound fallbacks. Decide whether to render real
  HTML elements; grouping above assumes the fields stay, rendering may change.
- **`optgroup.disabled` and option `aria_*`** — no `ChoiceType` channel in
  the current implementation. Decide: accept the loss, or find a channel.
- **`expanded`** — match arm exists in `ContentFormFactory` but no content
  type defines the field. Define it (for `select`/`choice` expanded
  rendering) or remove the arm.
- **`OrderSyncListener`** — stale `form_builder_choice` entry; missing
  `button`, `datalist`, `meter`, `output`, `progress`, `optgroup`.
- **`form_builder_action`** — keep, hide, or remove in the custom editor
  (currently overridden by the generated route URL).
- **Field-definition deletions** — none in the interim or custom editor
  without a separate decision; existing content may use them.
- **Custom editor integration** — how it hooks into Ibexa Admin UI content
  editing (replace the edit view for these types vs. overlay), and whether
  it edits field definitions only or also the content values. Out of scope
  for this plan; needs its own design pass.
- **JS framework** — the bundle ships no JS. The custom editor's
  conditional-hide + `localStorage` persistence needs a decision (vanilla
  JS vs. the host app's framework). No framework is assumed here.
- **Forms menu structure bug (unrelated, follow-up):** clicking the Forms
  main-menu item opens the structure with the root Forms folder; opening a
  form makes the root folder disappear from the structure view until the
  Forms menu item is clicked again. Reported to be fixable with a YAML
  config — investigate which one.
- **Editor-friendly validation constraints (follow-up):** `constraints`
  is currently a JSON string, unpracticable for non-coders. Replace with
  structured, editor-friendly controls (e.g. checkboxes/selects for
  common constraints — required, min/max length, email/URL, regex
  presets — with an advanced JSON escape hatch), while keeping the
  existing JSON format readable for stored content. See GitHub issue.
- **Cross-field consistency validation (follow-up):** some attribute
  combinations are meaningless, e.g. `input[type=date]` with
  `inputmode=email`. Options, in increasing strictness: (a) hide
  irrelevant `inputmode` values per `type` (extend the conditional-hide
  rules — `inputmode` only for text-like types, and restrict its options
  to `text`/`decimal`/`numeric`/`tel`/`search`/`url`/`email`); (b) JS
  warning on save when an inconsistent pair is set (non-blocking, value
  preserved); (c) server-side validation in `ContentFormFactory` that
  drops inconsistent attributes at render (e.g. ignore `inputmode` for
  date/time/number/range/checkbox/radio/file types). Prefer (a) + (c):
  hide what can't apply, and never render a contradictory pair even from
  stale stored values. Same treatment for other pairs: `autocomplete`
  tokens vs `type`, `pattern`/`maxlength` on non-text types,
  `aria-valuemin/max/now` vs `type`, `popover` on non-interactive types.

## 9. Implementation & verification

1. **Interim (§6)** on `ibexa-5`: reorder + relabel field definitions.
   Verify: `pest --min=50`, PHPStan, ECS; reinstall content types in a
   test install and eyeball the edit forms.
2. **Custom editor** on `ibexa-5`: two-column layout, `<details>` sidebar
   with `localStorage` persistence (key per field type, e.g.
   `form_builder_editor:<type>:<details-id>`), conditional hide/show
   preserving values, §5 suppression client-side and in
   `ContentFormFactory`.
3. **Port to `ibexa-6`** with a written per-tree delta list; re-run
   Pest/PHPStan/ECS on both trees. `main` is fast-forwarded only after
   release, per `AGENTS.md`.
4. Tests: conditional-visibility rules and §5 suppression belong in
   `ContentFormFactoryTest` (rendering) and editor JS tests (hide/show,
   persistence); field-definition order is covered by asserting the
   `getContentTypeDefinitions()` order in a unit test.
