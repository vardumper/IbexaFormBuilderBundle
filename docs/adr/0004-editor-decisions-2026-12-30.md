# ADR 0004 — Editor decisions for issues #24, #25, #26

![Forms container in the Admin UI](/screenshots/forms-container.png)

Status: accepted 2026-12-30 (release 1.5.0 / 2.4.0).

## #24 — `form_builder_action`: hide in the editor

The bundle always posts to its generated `render_form` URL, so the
Action URL field is dead. Decision: **hide** it in the field editor
(`HIDDEN_FIELDS` in `field-editor-grouping.js`), keep the definition
and any stored value. Do not remove the definition: existing content
may carry a value, and removal would need a migration.

## #25 — Field-definition deletions: none

No field definitions are deleted. The 34-value `role` list stays in
the definition (per-type allowlists are enforced in the editor JS and
in `ContentFormFactory`), as do dead-on-arrival attributes not wired
in Phase 1. Deleting a definition would silently drop data from
existing content; if a deletion is ever wanted it needs its own
decision plus a content migration.

## #26 — Custom editor integration and JS framework

Keep the current approach: a **vanilla-JS post-processing overlay**
on the stock Ibexa edit view (template swap via
`FormBuilderContentEditViewListener`, grouping in
`field-editor-grouping.js`). No JS framework, no replacement edit
view: replacing the form would duplicate Ibexa's save/validation/
publish flow, and the overlay degrades to the stock editor if Ibexa
changes its row markup. Revisit only if the overlay breaks.
