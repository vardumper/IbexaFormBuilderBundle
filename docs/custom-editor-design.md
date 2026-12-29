# Custom editor design (field grouping)

Status: implemented as a JS post-processing layer on `feature/field-editor-grouping`
(ibexa-5). See `docs/form-field-grouping-plan.md` for the grouping decisions
(D1–D10) and per-type tables.

## How Ibexa renders content editing (verified against vendor code)

Content editing is **not** a React app and not a per-content-type form: it is
a Symfony form (`ContentEditType`) rendered through a Twig form theme
(`@ibexadesign/content/form_fields.html.twig`), with one edit template per
field *type* (`ui/field_type/edit/ibexa_string.html.twig`, …). Each field
definition becomes a `.ibexa-field-edit.ibexa-form-field` row; the field
definition identifier is recoverable from the input name
(`content_edit[fields][form_builder_input][form_builder_type][first]`).
There is no hook to replace the form or its theme for one content type.

## Approach taken: post-process, don't replace

Replacing the edit form would duplicate Ibexa's save/validation/publish
flow. Instead:

1. `FormBuilderContentEditViewListener` subscribes to `PreContentViewEvent`
   and, only for `ContentEditView` of `form_builder_*` content types, swaps
   the template identifier to the bundle's `content_edit.html.twig`.
2. That template `{% include %}`s the stock widget and appends
   `src/Resources/public/js/field-editor-grouping.js` (served as
   `bundles/vardumperibexaformbuilder/js/field-editor-grouping.js`).
3. The script finds `.ibexa-field-edit` rows, classifies each field into
   Identity / Presentation / Type-specific / Validation / HTML /
   Accessibility / Advanced, moves main sections into a `.fb-editor-main`
   column and the rest into `.fb-editor-sidebar` `<details>` blocks,
   hides conditional fields (values preserved via `display:none`, never
   removed), suppresses `aria_*` rows whose native attribute is set, and
   persists `<details>` open state in `localStorage`
   (`form_builder_editor:<type>:<section>`).

The pure logic (classification, conditionals, ARIA suppression, storage)
is exported and covered by `tests/js/field-editor-grouping.test.js`
(`node tests/js/field-editor-grouping.test.js`); the listener by
`tests/Unit/EventListener/FormBuilderContentEditViewListenerTest.php`.

## Trade-offs / known limits

- **Template swap via event** depends on `ContentEditView` and
  `PreContentViewEvent` staying stable across Ibexa majors; the listener
  is a no-op for all other views, so a break degrades to the stock editor.
- **DOM grouping** depends on the `.ibexa-field-edit` row markup and input
  name shape; if Ibexa changes them, grouping silently no-ops (rows stay
  in the original flat order, which the interim reorder already improves).
- **No CSS shipped yet**: `.fb-editor-layout` / `.fb-editor-main` /
  `.fb-editor-sidebar` / `.fb-editor-section` need styles (two-column
  grid, sidebar collapsibles). Add `src/Resources/public/css/field-editor-grouping.css`
  and load it from the same wrapper template.
- **Per-type `role` allowlists** (§5.1 of the plan) are not yet enforced
  in the editor; the generic 34-value list remains. Enforce in a follow-up
  by filtering the `role` selection options per type in the JS layer
  (hide invalid options) or in field definitions.
- **Server-side §5 suppression** (stripping suppressed `aria_*` values in
  `ContentFormFactory`) is not yet implemented; the JS hides the rows,
  but a stale stored value would still render. Next step.
- **On-the-fly / embedded editing** (`layout_content_after.html.twig`)
  does not go through this template swap; grouping applies to the full
  edit view only.
