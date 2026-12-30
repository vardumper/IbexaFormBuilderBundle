# Honeypot

::: warning WIP — planned, not implemented yet
No honeypot field exists yet. See the
[Development plan](development-plan) for the implementation order.
:::

A honeypot is a decoy field that real visitors never see or fill,
but naive bots that fill every input do. It is the cheapest abuse
filter there is: no third-party script, no friction, no dependency.

## Design

1. **Synthetic, not content.** The honeypot is *not* a child content
   item editors create. `ContentFormFactory::createForm()` appends a
   synthetic `HoneypotType` field named `_honeypot` (the `_` prefix
   also makes `SubmissionHandler::stripInternalFields()` drop it if
   it ever reaches the handler) with `mapped: false`, `label: false`,
   and rendering attributes that hide it from humans but not from
   DOM-scraping bots:
   - `tabindex="-1"`, `autocomplete="off"`, `aria-hidden="true"`
   - visually off-screen (`position: absolute; left: -9999px`),
     **not** `display: none` and **not** `type="hidden"` — some bots
     skip hidden/display-none fields, and screen-reader users must
     not be able to tab into it.
   - A plausible label/placeholder in the DOM (e.g. "Website") so
     form-filling bots treat it as a real field.
2. **Per-form switch.** One field on `form_builder_form`:
   `form_builder_honeypot_enabled` (boolean, default **off** in v1 —
   frozen-behaviour rule; evaluate flipping the default after a
   release cycle of field data). Read into
   `structure['security']['honeypot']['enabled']` in
   `getFormStructure()`. No honeypot field is appended when disabled.
3. **Silent success.** If `_honeypot` is non-empty, the submission
   is a bot with overwhelming probability. The controller must
   **not** show an error (that teaches the bot what to fix) and must
   **not** store or email. Instead it returns the normal success
   path — 303 redirect + success flash — after logging a `warning`
   on the `security` channel (content ID, IP, no payload). The check
   runs after `handleRequest()` and *before* `PRE_VALIDATION` /
   `isValid()`, so no event listener can accidentally resurrect a
   trapped submission. Implementation: a dedicated check in
   `FormController`, not a constraint — a constraint would surface
   as a validation error, which is exactly what silent success
   avoids. (A `Honeypot` constraint class is still useful for
   app-level reuse via `PreValidationEvent`; the bundle's own flow
   uses the controller check.)
4. **Name collision guard.** `createForm()` must skip appending the
   honeypot if a user field already uses the identifier `_honeypot`
   (identifiers are sanitised in `getFieldIdentifier()`, so this is
   possible in theory). Log a warning and skip rather than throwing
   a duplicate-field exception at render time.

## Optional hardening (Phase 5, not v1)

- **Time-trap:** a second synthetic hidden field carrying an
  HMAC-signed render timestamp (signed with `kernel.secret`); a
  submission faster than ~2 seconds is treated as a honeypot hit.
  Needs care with cached GET responses — the timestamp must be
  generated per render, not baked into the cached structure, so it
  belongs in `createForm()`, not `getFormStructure()`.
- **Decoy required field:** a second honeypot that is *required* in
  the DOM sense but whose absence is expected — only if field data
  shows single-field honeypots being evaded.
- **JS trap:** a field that only JS can populate (e.g. a checkbox
  checked by a script on load). Fragile under Turbo/UX rendering;
  do not ship without a live-install test.

## Editor

`form_builder_honeypot_enabled` goes into the new `security`
sidebar section in `field-editor-grouping.js` (same mechanism as the
other security fields).

## Testing

- `ContentFormFactoryTest`: field appended last, `mapped: false`,
  correct attributes; absent when disabled; skipped on identifier
  collision.
- `FormControllerTest`: filled honeypot → 303 + success flash, no
  `PRE_VALIDATION`/`PRE_SUBMIT` dispatch, nothing stored; empty
  honeypot → normal flow.
