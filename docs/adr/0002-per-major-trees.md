# One long-lived branch per Ibexa major, newest green major as `main`

![Forms container in the Admin UI](/screenshots/forms-container.png)

See `IbexaAutomaticMigrationsBundle/docs/adr/0002-per-major-trees.md` for the
shared decision. This bundle applies it as:

| Tree | Ibexa | Symfony | PHP | Test stack |
|---|---|---|---|---|
| `ibexa-5` | `^5.0` | `^7.4` | `>=8.3` | Pest `>=4.4` / PHPUnit 12 |
| `ibexa-6` | `^6.0` | `^8.1` | `>=8.5` | Pest `>=4.4` / PHPUnit 12 |

Ibexa 4.x and Symfony 5.4.x are dropped. `main` is fast-forwarded to
`ibexa-6` only when its CI and a real Ibexa 6.0 smoke test pass. Versioning:
`ibexa-5` = 1.x, `ibexa-6` = 2.0.0. Behavior is frozen (production use);
internal refactoring is allowed.

## Per-tree deltas (5 → 6)

- `php >=8.3` → `>=8.5` (platform 8.3.0 → 8.5.0); CI PHP 8.3/8.4/8.5 → 8.5 only.
- `ibexa/* ^5.0` → `^6.0`; `symfony/* ^7.4` → `^8.1`; `twig ^3.30` → `^3.30|^4.0`;
  `doctrine/doctrine-bundle ^2.7` → `^2.7|^3.1`; `phpmd ^2.15` → `^3.0`
  (hook: `phpmd analyze --format=text --ruleset=ruleset.xml`, no `ddev`).
- `ibexa-6` keeps its 6.0-only code (e.g. `Twig\FormExtension`,
  `ContainerBootTest`); mechanical changes are ported, not overwritten.

**Status**: accepted (2026-12-29)
