# Security & Form Abuse Protection

::: warning WIP — planned, not implemented yet
None of the protections described on this page exist in the bundle yet.
This section is the specification and development plan for an upcoming
release. Every sub-page is marked WIP until its feature ships. When a
feature lands, remove the warning from that page and date the change in
the [CHANGELOG](https://github.com/vardumper/IbexaFormBuilderBundle/blob/main/CHANGELOG.md).
:::

Spam and malicious submissions (injected markup, credential-stuffing
probes, notification-email flooding, storage abuse) are a different
problem from *validity*: a submission can be perfectly valid HTML-form
data and still be abuse. This section covers the layers that sit
**around** the existing server-side validation, in order of increasing
cost to legitimate visitors:

| Layer | What it stops | Cost to humans | Status |
|---|---|---|---|
| CSRF token | Forged cross-site POSTs | None | ✅ Already on (Symfony default — made explicit in the plan) |
| Server-side validation | Browser-bypassing crafted POSTs | None | ✅ Already implemented — see [Server-side validation](/server-side-validation) |
| Honeypot | Naive bots that fill every field | None | 🚧 WIP — [Honeypot](honeypot) |
| Rate limiting | Submission floods, email flooding | None until the limit is hit | 🚧 WIP — [Rate limiting](rate-limiting) |
| CAPTCHA | Sophisticated bots / AI agents | Friction, third-party script | 🚧 WIP — [CAPTCHA](captcha) |
| Adaptive escalation | Everything above, combined | Only after repeated failures | 🚧 WIP — [Other protections](other-protections) |

## Threat model (what this does and does not promise)

In scope: unauthenticated, public, front-end forms rendered by
`FormController::renderForm()` (the single route, `render_form`, also
used by the Page Builder block and `render_form_as_content`).
Out of scope: admin-UI forms, authenticated-only forms, and
application-level attacks (SQL injection, XSS in stored data — the
latter is handled by Twig auto-escaping, not by this section).

## Design principles

1. **Form-level, editor-driven.** Security settings live on the
   `form_builder_form` content type, next to `method`, `enctype` and
   `novalidate`, and are read in
   `ContentFormFactory::getFormStructure()`. Editors toggle protection
   per form; no code change, no redeploy. The new fields appear in a
   **Security** section of the right-hand sidebar in the custom editor
   (see [Development plan](development-plan)).
2. **Off by default, zero behaviour change when off.** This bundle is
   in production use. With every security feature disabled, the
   rendered HTML, the submission pipeline and the stored data must be
   byte-for-byte what they are today. All security fields are
   `mapped: false` and synthetic (appended in `createForm()`, never
   child content), so they can never leak into stored submissions —
   `SubmissionHandler::stripInternalFields()` already strips
   `_`-prefixed keys as a second line of defence.
3. **Secrets never enter the form structure cache.** `getFormStructure()`
   is cached for 3600 s with tag `form_{id}`. Only public values
   (sitekey, widget endpoint, preset names, booleans) go into the
   structure; API secrets live in bundle configuration / environment
   variables and are injected into the verifier services only.
4. **Fail closed for abuse, fail open only for outages.** An explicitly
   *invalid* CAPTCHA token always rejects. A *transport* failure
   (provider unreachable) follows the configured `fail_mode`
   (`reject` default, or `accept_and_log` for providers whose outage
   should not take the site's forms down).
5. **Provider-agnostic CAPTCHA.** A local GD provider (distorted text
   image, no third-party dependency) ships first, followed by Friendly
   Captcha and Cap (trycap.dev) — all behind one
   `CaptchaVerifierInterface`; reCAPTCHA / hCaptcha / Cloudflare
   Turnstile plug into the same seam later without touching the form
   factory or the editor.
6. **Ibexa 5 first, then Ibexa 6.** Per `AGENTS.md`, implement on the
   `ibexa-5` branch (Symfony 7.4) and port to `ibexa-6` (Symfony 8.1)
   with a written delta list — see [Development plan](development-plan).

## Sub-pages

- [CAPTCHA](captcha) — local GD provider first, then Friendly Captcha
  (v2) and Cap (trycap.dev): provider abstraction, widget rendering,
  verification, fail modes.
- [Rate limiting](rate-limiting) — Symfony `RateLimiter` presets,
  per-form selection, why no firewall rule is involved, the 429 contract.
- [Honeypot](honeypot) — synthetic decoy field, silent-success handling,
  optional time-trap.
- [Other protections](other-protections) — CSRF hardening, dedup,
  disposable-email / content heuristics, upload restrictions, adaptive
  escalation, WAF/CDN, observability.
- [Development plan](development-plan) — phased, agent-implementable
  task list with file paths, acceptance criteria and tests.
