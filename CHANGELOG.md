# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
