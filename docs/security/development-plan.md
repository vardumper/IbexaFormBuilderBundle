# Development plan: Security & Form Abuse Protection

::: warning WIP — plan for an upcoming release, not yet implemented
This plan is written so an agent (or a human) can implement it
without re-deriving the design. Work on the **`ibexa-5`** branch
first (PHP ≥ 8.3, Symfony 7.4, Pest ≥ 4.4), then port to
**`ibexa-6`** (PHP ≥ 8.5, Symfony 8.1) with the delta list in §8.
Do not release without explicit user confirmation (`AGENTS.md`).
:::

## 0. Ground rules

- **Behaviour is frozen.** With all security features disabled,
  rendered HTML, the submission pipeline and stored data must be
  identical to today. Every phase ships with a test proving the
  disabled path.
- Verify every phase with Pest (`--min=50`), PHPStan and ECS
  before pushing. Git hooks need a coverage driver; use
  `--no-verify` without one.
- New content-type fields are **additive only** and installed via
  `vardumper:form-builder:install-content-types --overwrite-existing`
  (the command patches existing types). Existing installs must be
  told to re-run it; no data migration is needed (new fields default
  to off / `normal`).
- Secrets only via environment variables. Never in content, never
  in the cached form structure, never in logs.
- No new hard dependencies on third-party Symfony bundles for
  CAPTCHA providers (see [CAPTCHA](captcha)). New dependencies:
  `gregwar/captcha` + `ext-gd` (local provider) and
  `symfony/http-client` (remote verifiers); both must be added to
  `composer.json` `require` on both trees.

## 1. Phase 0 — Audit & foundations (no behaviour change)

1. Make CSRF explicit: `'csrf_protection' => true` in
   `ContentFormFactory::createForm()` options + a test asserting a
   `_token` field is present and a token-less POST is invalid.
2. Add the `security` sidebar section to
   `src/Resources/public/js/field-editor-grouping.js` (`SECTIONS`
   entry, `main: false`, label `Security`) with a `TYPE_SECURITY`
   map for `form` only; add JS tests in
   `tests/js/field-editor-grouping.test.js`. Unknown fields already
   fall back to Advanced, so this is safe before any field exists.
3. Add the `security` Monolog channel via prepended `monolog`
   config in `IbexaFormBuilderExtension::prepend()` (guarded: only
   prepend if the extension exists — prepended config for an
   unregistered extension is ignored by Symfony, as with
   `ibexa_fieldtype_page`).
4. Document the GET-form warning (see
   [Other protections](other-protections)).

**Acceptance:** all existing tests pass unchanged; editor JS tests
pass; no rendered form changes.

## 2. Phase 1 — Honeypot (no external dependency, lowest risk)

1. `InstallContentTypesCommand`: add `form_builder_honeypot_enabled`
   (boolean) to the `form` definition.
2. `ContentFormFactory::getFormStructure()`: add
   `security.honeypot.enabled`. `createForm()`: append synthetic
   `HoneypotType` (`src/Form/Type/HoneypotType.php`, `mapped: false`,
   off-screen attributes) last, skipping on identifier collision.
   Render via a `honeypot_widget` block in
   `custom_form_theme.html.twig`.
3. `FormController::renderForm()`: after `handleRequest()`, before
   `PRE_VALIDATION`, if `_honeypot` is non-empty → log `warning`
   (content ID, IP) on `security`, return the normal 303 success
   path. No events, no storage.
4. Editor: classify `honeypot_enabled` into `security`.
5. Tests: `ContentFormFactoryTest` (append/absent/collision),
   `FormControllerTest` (filled → fake success, no dispatch;
   empty → normal flow).

**Acceptance:** disabled by default; enabled forms trap filled
honeypots silently; disabled forms are byte-identical to before.

## 3. Phase 2 — Rate limiting

1. `Configuration`: `security.rate_limit.presets` (map preset name →
   limiter service name, defaults as in [Rate limiting](rate-limiting)).
2. `IbexaFormBuilderExtension::prepend()`: prepend
   `framework.rate_limiter` defaults (`strict` / `normal` /
   `relaxed`); site config overrides by name.
3. `InstallContentTypesCommand`: `form_builder_rate_limit_enabled`
   (boolean) + `form_builder_rate_limit_preset` (selection:
   `strict`/`normal`/`relaxed`).
4. `getFormStructure()`: `security.rate_limit.{enabled,preset}`.
   `FormController`: on POST only, before `handleRequest()`, consume
   `limiter.ibexa_form_builder_<preset>` (resolved via the presets
   map) with key `form:{contentId}:{ip}`; on exceed → 429 +
   `Retry-After`, log, no events. Unknown preset → `normal`.
   **Manual factory injection on both trees** (no `#[RateLimit]`
   attribute — Symfony 8.1 only; see §8).
5. Editor: classify both fields into `security`; hide preset unless
   enabled.
6. Tests: `ConfigurationTest`, `IbexaFormBuilderExtensionTest`
   (prepend + override), `FormControllerTest` (429 contract, GET
   never consumes, disabled never consumes). Reset the
   `cache.rate_limiter` pool / use a dedicated limiter name in tests.

**Acceptance:** a flood of POSTs from one IP is 429'd after the
preset limit; GETs and other IPs are unaffected; disabled forms
never consume.

## 4. Phase 3a — CAPTCHA abstraction + local GD provider (first step)

Ship the abstraction and the local provider first: no external
dependency, no API keys, no network call — the lowest-risk way to
get CAPTCHA protection in front of real forms.

1. `Configuration`: `security.captcha.{enabled,provider,local.*,sitekey,secret,endpoint,fail_mode,timeout}`
   (defaults: disabled, `local`, `reject`, 5 s; `local` defaults:
   length 5, 220×60, ttl 600, bundled font).
2. `src/Security/Captcha/CaptchaVerifierInterface.php` +
   `CaptchaVerificationResult` (success / errorCode / unavailable).
   `LocalCaptchaVerifier` (session-backed challenge, `hash_equals`,
   single-use, TTL) generating the image with the
   [Gregwar/Captcha](https://github.com/gregwar/captcha) library
   (`CaptchaBuilder` — GD, distorted text, bundled fonts). Use the
   **library only**, not `gregwar/captcha-bundle`: the bundle ships
   its own `CaptchaType` and routing that conflict with this bundle's
   synthetic `_captcha` field. Symfony has no built-in CAPTCHA
   component. Add `gregwar/captcha` + `ext-gd` to `composer.json`
   `require` on both trees; fail fast at container compile if GD is
   missing and `provider: local` is enabled.
3. `src/Form/Type/CaptchaType.php` + `src/Form/Constraint/Captcha.php`
   + `CaptchaValidator.php` (injected verifier + `RequestStack` for
   the client IP). `mapped: false`.
4. `InstallContentTypesCommand`: `form_builder_captcha_enabled`
   (boolean) + `form_builder_captcha_required` (boolean).
   `getFormStructure()`: booleans only. `createForm()`: append
   `_captcha` last when globally + per-form enabled, merging
   provider options from config.
5. `captcha_widget` block in `custom_form_theme.html.twig`:
   `<img>` + text input for `local` (no script). Image endpoint
   `GET /captcha/{contentId}` (`ibexa_form_builder.captcha_image`)
   returning the PNG with `Cache-Control: no-store`.
6. Editor: classify both fields into `security`; hide `required`
   unless enabled.
7. Tests: local verifier (mocked session: case-insensitive match,
   single-use, expiry), image endpoint (image + configured size),
   validator, factory (no field when disabled, appended last when
   enabled), controller (wrong answer → 422, nothing stored).

**Acceptance:** a form with `provider: local` enabled rejects wrong
answers and accepts correct ones; with CAPTCHA disabled the form is
unchanged.

## 5. Phase 3b — Friendly Captcha provider

1. `FriendlyCaptchaVerifier` using `HttpClientInterface` against
   `siteverify` (v2, global/EU endpoint from config). Decide SDK vs
   direct HTTP here; direct HTTP is the default unless the SDK is
   clearly better in testing.
2. `captcha_widget` block gains the `<div class="frc-captcha">`
   branch + once-per-request script loading via a Twig function/service.
3. Tests: verifier (mocked HttpClient: success / invalid /
   transport error × fail modes), controller (invalid token → 422,
   nothing stored).

**Acceptance:** switching `provider: friendlycaptcha` requires only
config changes; provider outage follows `fail_mode`.

## 6. Phase 4 — Cap (trycap.dev) + IP lists + email throttling

1. `CapVerifier` (same interface; endpoint = capd base URL +
   `siteverify`; `cap-token` field name handled by the widget
   template, which switches on `provider`). Widget template gains
   the `<cap-widget>` branch and its script.
2. `security.ip_allowlist` / `security.ip_denylist` (CIDR) checked
   in `FormController` before `handleRequest()` → 403 on deny.
3. Notification-email throttling in `SendNotificationEmailListener`
   (cache counter per form, configurable limit/interval).
4. Verify file-upload constraints coverage via `ConstraintResolver`;
   add `File`/`FileType` support if missing.
5. Tests as in Phase 3 for `CapVerifier`; controller tests for
   IP lists; listener test for email throttling.

**Acceptance:** switching `provider: cap` requires only config
changes; IP lists and email throttling behave as specified.

## 7. Phase 5 — Adaptive escalation & dedup (needs field data)

Only after Phases 1–4 have run in production:

1. Submission deduplication in `SubmissionHandler` (payload hash +
   IP, short cache window).
2. Adaptive CAPTCHA: risk counter (rate-limit near-miss, honeypot
   hit, failed CAPTCHA) in cache; `createForm()` appends
   `CaptchaType` only when the counter crosses a threshold, even on
   forms with CAPTCHA "optional".
3. Optional honeypot time-trap (see [Honeypot](honeypot)).

## 8. Ibexa 5 → Ibexa 6 port delta

| Item | Ibexa 5 (Symfony 7.4) | Ibexa 6 (Symfony 8.1) |
|---|---|---|
| Rate limiting consumption | Manual `limiter.*` factory injection in controller | Same manual injection (uniform code). `#[RateLimit]` attribute available but **not** required; adopt only if it removes code without changing the 429 contract. |
| `cache.rate_limiter` test reset | Manual pool reset in tests | Automatic reset between tests (Symfony 8.2+ behaviour — verify on the 8.1 tree actually used; if absent, keep the manual reset). |
| `symfony/http-client` | `^7.4` | `^8.1` |
| PHP | `>=8.3` | `>=8.5` |
| Content-type field types | `ibexa_*` via existing `ft()` mapping | Same — no change expected |
| Editor JS / Twig / content-type command | Identical | Identical — copy verbatim |

Port procedure: cherry-pick / re-apply phases in order on
`ibexa-6`, run Pest `--min=50`, PHPStan, ECS, and record any
deviation from this table in `docs/port-delta-ibexa5-to-ibexa6.md`.

## 9. Release checklist

- [ ] All phases' acceptance criteria met on `ibexa-5`, then `ibexa-6`.
- [ ] `CHANGELOG.md`: date the entry, drop the `Unreleased` marker.
- [ ] Remove the WIP warning from each shipped sub-page.
- [ ] Installation docs: re-run
      `vardumper:form-builder:install-content-types --overwrite-existing`;
      shared `cache.rate_limiter` pool on multi-node setups; env vars
      for CAPTCHA credentials.
- [ ] Fast-forward `main` to `ibexa-6` after release; new patch tag
      for any fix (stable tags are immutable).
