# Agent notes

## Branches

- `ibexa-5` — Ibexa 5 line (PHP >= 8.3, Symfony 7.4, Pest >= 4.4).
- `ibexa-6` — Ibexa 6 line (PHP >= 8.5, Symfony 8.1, DBAL 4 / ORM 3).
- `main` — newest green tree; fast-forward it to `ibexa-6` after each release.

## Rules

- Behavior is frozen: this bundle is in production use. Internal refactoring,
  renames and style fixes are OK; user-visible behavior must stay identical.
- Ibexa 4.x and Symfony 5.4.x are dropped everywhere.
- Work on `ibexa-5` first, then port to `ibexa-6` with a written per-tree delta list.
- Verify with Pest (`--min=50`), PHPStan, and ECS before pushing. Git hooks install
  via `core.hooksPath` (`composer run git-hooks-init`); the pre-commit hook needs a
  coverage driver, use `--no-verify` without one.
- Stable tags are immutable on Packagist: fix a released version with a new patch tag.
- Do not release code without explicit user confirmation.

## Releasing

- Stable tags are **immutable on Packagist**: once crawled, a tag's source
  reference is locked. Never move, rewrite, or force-push a published tag —
  Packagist blocks the re-tag, audits it, and emails the maintainer.
- Fix a released version by tagging a **new** version (patch bump), never by
  re-tagging. Date the CHANGELOG entry and drop the `Unreleased` marker before
  tagging.
- GitHub Releases are separate from tags: create one per tag (older-major
  line as pre-release, newest line as latest).
- The pre-commit hook runs `pest --coverage` and fails without xdebug/pcov,
  so use `--no-verify` for commits in environments without a coverage driver.
