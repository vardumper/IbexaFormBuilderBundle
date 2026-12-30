# Port delta: feature/field-editor-grouping (ibexa-5) → feature/field-editor-grouping-6 (ibexa-6)

![Forms container in the Admin UI](/screenshots/forms-container.png)

Cherry-picked 2026-12-29. Commits:

| ibexa-5 | ibexa-6 | Subject |
|---|---|---|
| `2d0d243` | `0b8679e` | docs: add form field grouping plan, ADR 0003 and glossary terms |
| `512f1dc` | `4b71e73` | feat(editor): reorder field definitions into Identity, type-specific, HTML, Accessibility, Advanced |
| `d7de74a` | `0916d2b` | feat(editor): group field edit form into main column and details sidebar via JS post-processing |
| `229fb6f` | `4183152` | feat(editor): add two-column CSS, server-side ARIA suppression and per-type role allowlists |

## Deltas

- **None in the feature itself.** `InstallContentTypesCommand.php` is
  identical on both trees, so the field-definition reorder applies
  verbatim. The JS, CSS, Twig wrapper, and view listener are new files
  and cherry-pick cleanly.
- **One conflict, in `src/Service/ContentFormFactory.php`** (commit
  `229fb6f`): ibexa-6's `buildFieldOptions()` already had an
  `$isButtonType` variable (button label fallback, ibexa-6 only) where
  the ibexa-5 patch inserted the `$suppressedAria` block. Resolution:
  kept both — `$isButtonType` first, then the suppression block. The
  `isAllowedRole()` call uses `$content->getContentType()->getIdentifier()`
  on both trees.
- **Tests**: `tests/Unit/Service/ContentFormFactoryTest.php` merged
  cleanly; ibexa-6's `RealContent`/`RealVersionInfo` aliases (from the
  Phase 1 port) are untouched. The new tests use the shared
  `makeContentFormFactory()`/`makeRealContent()` helpers on both trees.
- **Hook note**: the pre-commit hook privatized
  `FormBuilderContentEditViewListener::TEMPLATE` during the cherry-pick;
  reverted so the test reference stays valid, and the commit was finished
  with hooks bypassed (no coverage driver in this environment, per
  `AGENTS.md`). The constant is `public` on both trees.

## Verification (ibexa-6)

- Pest: 154 passed, 4 failed (identical pre-existing baseline), 1 skipped.
- PHPStan: clean. ECS: clean on changed files.
- Node: `tests/js/field-editor-grouping.test.js` — 7 passed.

## CI fixes (2026-12-30)

- **ibexa-5 only**: `tests/Unit/Service/ContentFormFactoryTest.php` called
  `makeTestContent()` / `makeTestContentType()` / `makeTestLocation()`,
  which only existed on ibexa-6. Ported the three helpers verbatim to
  ibexa-5 (the `buildChoicesFromChildren` implementation is identical on
  both trees); `makeRealContent()` now uses the `RealContent` alias there
  too. No ibexa-6 change needed for this one.
- **ibexa-6 only**: `tests/Feature/ContainerBootTest.php` loaded the
  extension as `ibexa_form_builder`; the real alias is
  `vardumper_ibexa_form_builder` (unchanged, user-visible config key).
  Also stubbed the previously missing `ConfigResolverInterface` and
  `MenuItemFactoryInterface` (aliased to `MenuItemFactory`).
- **Both**: removed the unused `ContainerInterface` import from
  `src/VardumperIbexaFormBuilderBundle.php` (ECS `NoUnusedImportsFixer`).
