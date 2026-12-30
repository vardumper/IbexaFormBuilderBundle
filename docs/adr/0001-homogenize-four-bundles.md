# Homogenize the four Ibexa bundles against a per-dimension canonical standard

![Forms container in the Admin UI](/screenshots/forms-container.png)

See `IbexaAutomaticMigrationsBundle/docs/adr/0001-homogenize-four-bundles.md`
for the shared decision. For this bundle the Phase 1 consequences are:

- Symfony standard layout: `src/Resources/config/` and `src/Resources/views/`
  (moved from top-level `config/` and `templates/`; extension Twig
  registration, services paths and the Flex route recipe updated).
- `phpmd.xml` renamed to `ruleset.xml`; git hooks install via
  `core.hooksPath` (`composer run git-hooks-init`), not composer-git-hooks.
- Generated artifacts stay tracked (`sbom.json`, `coverage.svg`, `clover.xml`);
  MIT LICENSE (Erik Pöhler), `CHANGELOG.md`, `AGENTS.md`, `GLOSSARY.md`.
- CI: `actions/cache@v5`, ECS without `--ansi`; DTrack per-tree child
  projects (Trivy `v0.77.0`, CycloneDX 1.7), latest-release badge.

**Status**: accepted (2026-12-29)
