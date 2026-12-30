# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.7.3] - 2026-12-31

### Added

- Screenshots (taken in Cohesivo / Ibexa 6) on every VitePress page:
  Admin UI editing, frontend rendering, horizontal groups,
  validation errors, and the Form Submissions admin.
- "Security & Form Abuse Protection" documentation (`docs/security/`):
  overview, CAPTCHA (local GD provider first, then Friendly Captcha /
  Cap), rate limiting, honeypot, other protections, and a phased
  development plan. All features are WIP / not yet implemented; the
  section is kept out of the VitePress navigation until they ship.

### Fixed

- A Button field with an empty `form_builder_type` selection no
  longer crashes form rendering with "Unknown error" — it falls back
  to `SubmitType`, like a missing field.

## [2.7.2] - 2026-12-30

### Added

- Symfony UX compatibility page in the VitePress docs (Turbo Drive,
  Frames, Streams, Mercure, Live Components).
- Ibexa 5 / Cohesivo 6 badges on the VitePress home page.

### Fixed

- Turbo Drive support: invalid submissions now return 422 and a
  successful submission redirects with 303 (previously 200 and 302).

## [2.7.1] - 2026-12-30

### Added

- Stored form submissions now record the `REQUEST_URI` the form was
  submitted from (including the query string) in a new nullable
  `request_uri` column on the `form_submission` table, shown in the
  Form Submissions admin list and detail view. New migration
  `Version20261230120000`; existing installs pick it up via
  `doctrine:migrations:migrate`.
- `vardumper_ibexa_form_builder.render_form_as_content` config option
  (default `true`): set it to `false` to stop rendering forms on their
  front-end content URL and only embed them via `render_form()` or the
  Page Builder block.

### Changed

- Flex recipe config files renamed to match the bundle alias
  (`vardumper_ibexa_form_builder`): `config/packages/ibexa_form_builder.yaml`
  → `vardumper_ibexa_form_builder.yaml` and
  `ibexa_form_builder_admin_ui.yaml` → `vardumper_ibexa_form_builder_admin_ui.yaml`,
  so they no longer collide with Ibexa's own Form Builder files. The
  `Configuration` tree root node uses the same alias.

## [2.7.0] - 2026-12-30

### Added

- Form Submissions admin: sortable Form Name, Submitted At and IP
  Address columns (click a header to toggle direction), and a Reset
  button clearing the saved filter and sort state.
- Guides in `docs/`: server-side validation (including required
  checkboxes) and horizontal groups with sample CSS.

### Fixed

- Checkbox inputs now render as real checkboxes (`CheckboxType`)
  instead of text inputs with an invalid `type="1"` attribute, and
  their `value` is submitted correctly.
- Publishing a child field now invalidates the parent form's cached
  structure, so newly added fields appear immediately.
- The front-end form view no longer hijacks the admin content view
  when opening a form from the structure browser.
- The Forms menu item stays a clickable link (Submissions is now a
  sibling item, not a child).
- The submissions route no longer carries a duplicate `/admin`
  prefix.
- Filter bar controls align to the 40px `ids-*` heights; the Filter
  button renders as `ids-btn--primary`.

## [2.6.0] - 2026-12-30

### Added

- Form Submissions admin: filter by form name via a dropdown
  instead of a raw content ID, and a Form Name column in the
  listing instead of the content ID.

### Fixed

- Submission detail view now renders one row per leaf field
  (flattened nested data) and shows the form name as a link to
  the form instead of the content ID.
- Nested submission data (multi-step / grouped fields) crashed
  the submissions list, detail view, and email with "Array to
  string conversion"; a recursive `fb_stringify` filter now
  flattens values safely.
- The CSRF `_token` is stripped recursively from submission data
  before storage, so it no longer appears in stored submissions.
- Submissions pagination only rendered past 25 rows and its
  links dropped the active filter; links now preserve the
  filter query.
- Submissions filter form now uses the Ibexa form theme
  (styled dropdown/date inputs), and the filter bar is aligned:
  date inputs match the dropdown/submit height and the Filter
  button sizes to its label.
- Submission view buttons used the nonexistent
  `ibexa-btn--ghost-danger` class; Back to list and Delete now
  use real secondary buttons (Delete in red), with `ids-btn-*`
  classes on Ibexa 6.

## [2.5.4] - 2026-12-30

### Fixed

- Page Builder block renamed to "Form Builder Form" and its icon
  fixed: the thumbnail path lacked a leading slash, so the raw
  `<use xlink:href>` resolved against the admin edit URL and 404d.
- Front-end URLs of `form_builder_form` content (e.g.
  `/forms/3-step-checkout`) rendered Ibexa's generic field dump.
  A `content_view` full view now renders the actual form through
  the normal `render_form` action, like the Page Builder block.

## [2.5.3] - 2026-12-30

### Fixed

- Page Builder block preview (and standalone rendering) crashed with
  `The option "data" does not exist` for `SubmitType` whenever a
  button had a `value`/`default_value`: `buildFieldOptions()` set the
  `data` option unconditionally, which button types do not accept.
  Buttons now skip `data` and fall back to using the value as their
  label, matching the explicit-label behaviour.

## [2.5.2] - 2026-12-30

### Fixed

- Opening a dropdown (e.g. Submission Action) in the content editor
  wiped all form elements from the page: `groupRows()` removed the
  existing layout wrapper before capturing the insertion anchor, so
  re-grouping threw `NotFoundError` after detaching every row.
  The anchor is now captured before removal, with a fallback append
  when the anchor is stale. Verified with Playwright against
  `ibexa5-experience`.

## [2.5.0] - 2026-12-30

### Added

- Page Builder block "Form Builder form" for Enterprise installs:
  prepended `ibexa_fieldtype_page` block definition (ignored on
  OSS installs) rendering a selected form in place via the normal
  `render_form` action (#28).

## [2.4.0] - 2026-12-30

### Added

- Native rendering for `datalist`, `output`, `progress` and `meter`
  (`<datalist>`, `<output>`, `<progress>`, `<meter>`) instead of
  `TextType`/compound fallbacks; progress/meter derive
  `aria-valuemin`/`max`/`now` from `value`/`min`/`max` (#20).
- Editor-friendly validation constraints: the `constraints` JSON is
  edited via structured checkboxes (NotBlank, Email, Url, Uuid, Ip,
  Hostname, Positive, Negative), length/range numbers and a regex
  field in the field editor; storage stays the JSON array
  `ConstraintResolver` reads, unknown entries round-trip verbatim (#17).
- "Submissions" sub-menu item under Forms in the main navigation
  (Administration entry kept), a Submitted Data preview column in
  the submissions list, working date-from/date-to filtering, a
  styled filter bar and `localStorage` persistence of filter
  settings (#27).

### Changed

- Cross-field consistency: contradictory attributes are hidden in
  the editor and dropped at render (e.g. `inputmode`/`pattern`/
  length bounds on date/number/checkbox inputs, `aria-valuemin`/
  `max`/`now` on text inputs) (#18).
- The form `action` field is hidden in the editor (the bundle
  generates the action URL itself); the definition and stored
  values are kept (#24). No field definitions were deleted (#25);
  the editor stays a vanilla-JS overlay on the stock Ibexa edit
  view, no framework (#26). See `docs/adr/0004-editor-decisions-2026-12-30.md`.


## [2.3.0] - 2026-12-30

### Changed

- **Breaking:** all console commands now use the `vardumper:form-builder:`
  prefix instead of mixing `ibexa:` and `vardumper:`:
  `vardumper:form-builder:install-content-types` and
  `vardumper:form-builder:sync-order` (previously `ibexa:form-builder:*`).

## [2.2.1] - 2026-12-30

### Documentation

- Verified and corrected the README usage instructions against the code:
  correct `vardumper_ibexa_form_builder` config key, all 13 `form_builder_*`
  field types, all five rendering identifiers (`contentId`, `locationId`,
  `formName`, `remoteContentId`, `remoteLocationId`) and the `render_form()`
  Twig function, and the `POST_SUBMIT` event semantics.
- Added a note on `render()` vs `render_esi()` caching behaviour.

## [2.2.0] - 2026-12-29

### Added

- Grouped field editor: the Admin UI edit form for `form_builder_*` types
  is split into a main column (Identity, Presentation, type-specific,
  Validation) and a sidebar of `<details>` blocks (HTML attributes,
  Accessibility, Advanced), with conditional hiding of irrelevant fields
  (values preserved), `localStorage` persistence of open/closed sections,
  and per-type `role` allowlists. Field definitions are reordered into
  the same skeleton for fresh installs.
- `expanded` field on `form_builder_select` (renders checkboxes/radios
  instead of a dropdown).
- Option `aria_*` attributes are rendered via `choice_attr`, and a
  disabled `optgroup` disables all its child options.

### Fixed

- Dead editor attributes are now wired through `ContentFormFactory`:
  `accesskey`, `autocapitalize`, `contenteditable`, `spellcheck`,
  `alt`, `src`, `height`, `width`, form-level attributes, option
  `disabled`/`selected`, and `optgroup` grouping. Select choices are no
  longer skipped (`isOptionContent` identifier mismatch), and
  `input type=image|month|week|datetime-local` no longer crashes.
- Native HTML attributes take precedence over their `aria_*` twins at
  render time (suppressed when the native attribute is set).
- The Forms menu item keeps the content structure rooted at the Forms
  container; `OrderSyncListener` covers all 12 field types.
- `install-content-types` now syncs labels/descriptions of existing
  field definitions (e.g. the Action URL helptext explaining that the
  bundle handles submission itself).

## [2.1.2] - 2026-12-29

### Added

- "Forms" item in the Admin UI main menu on installations without Ibexa's
  own Form Builder bundle (no duplicate when the core bundle is present),
  plus `vardumper:form-builder:create-forms-container` to create the
  "Forms" container it links to, and a `forms_location_id` bundle config
  option (default 55) for pointing the menu at a different location.

### Fixed

- Content-type icons now render for all 13 `form_builder_*` types: the
  thumbnails are registered for both the `default` and `admin_group`
  scopes in `load()` (previously the core bundle's Flex recipe config
  overwrote them with uninstalled `/bundles/ibexaformbuilder/` paths),
  and all icons are `<symbol>` definitions in one sprite so they scale
  and center in the 20px viewport instead of anchoring top-left at
  `1em`. Strokes thinned by 0.5 to match Ibexa's IDS icons.

## [2.1.1] - 2026-12-29

### Fixed

- Flex recipe route file renamed from `ibexa_form_builder.yaml` to
  `vardumper_ibexa_form_builder.yaml`: it previously overwrote Ibexa's
  own Form Builder route import, leaving its routes (e.g.
  `ibexa.form_builder.field.request_configuration_form`) unloaded.

## [2.1.0] - 2026-12-29

### Changed

- Bundle class renamed from `IbexaFormBuilderBundle` to
  `VardumperIbexaFormBuilderBundle` (extension alias
  `vardumper_ibexa_form_builder`). Can now be installed alongside
  Ibexa's own Form Builder (in Enterprise versions).

## [2.0.0] - 2026-12-29

### Changed

- Homogenized layout: `config/` moved to `src/Resources/config/`,
  `templates/` to `src/Resources/views/` (extension, Twig registration and
  the Flex route recipe updated).
- First Ibexa 6 release: Ibexa `^6.0` / Symfony `^8.1` / PHP `>=8.5`
  (Ibexa 4.x and Symfony 5.4.x dropped; `ibexa-5` stays on 1.x).
- Git hooks now install via `core.hooksPath`; `phpmd.xml` renamed to
  `ruleset.xml`; CI uses `actions/cache@v5` and ECS without `--ansi`;
  DTrack uploads to per-tree child projects (Trivy `v0.77.0`, CycloneDX 1.7).
