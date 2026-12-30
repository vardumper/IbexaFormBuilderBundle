# CAPTCHA

::: warning WIP — planned, not implemented yet
The CAPTCHA abstraction, the Friendly Captcha and Cap verifiers and the
widget rendering described here do not exist yet. See the
[Development plan](development-plan) for the implementation order.
:::

A CAPTCHA is the last resort, not the first: it adds a third-party
script and friction for every visitor, so it should be enabled per form
only where honeypot + rate limiting are not enough (e.g. a public
contact form that is actively targeted). The bundle supports two
providers behind one interface; both use the same shape — a widget
inside the form posts a token, the server verifies the token
server-side before anything is stored or emailed.

## Providers

### Local (GD) — first step, no third-party dependency

The easiest provider, and the one to ship first: a distorted text
image generated on the server with PHP's GD extension. No external
script, no API keys, no network call, nothing to configure beyond
enabling it. It stops naive bots and casual form spam; it is not a
replacement for a real CAPTCHA against determined attackers, but it
costs the visitor nothing but reading one word.

Symfony has no built-in CAPTCHA component, so this provider builds on
the pre-made [Gregwar/Captcha](https://github.com/gregwar/captcha)
library (`composer require gregwar/captcha`, GD-based, distorted text
with bundled fonts) — **not** its Symfony bundle, which ships its own
`CaptchaType` and routing that would fight this bundle's synthetic
`_captcha` field. Only the library's `CaptchaBuilder` is used, behind
our own verifier seam.

How it works:

- **Challenge.** `CaptchaBuilder` generates a random phrase and a
  distorted image (wave interpolation, random lines, background
  noise, bundled TTF fonts). The phrase is stored as a hash in the
  session (`security.captcha.local` key) with a TTL (default 600 s)
  and is single-use.
- **Image endpoint.** `GET /captcha/{contentId}` (route
  `ibexa_form_builder.captcha_image`) generates the image on the fly
  and returns it with `Cache-Control: no-store`. The widget is an
  `<img>` plus a text input — no JavaScript required.
- **Verification.** `LocalCaptchaVerifier` compares the submitted
  text case-insensitively with `hash_equals()` against the session
  hash, then deletes the challenge. A wrong answer rejects; there is
  no transport failure mode, so `fail_mode` does not apply.
- **Configuration.** `provider: local` (the default when CAPTCHA is
  enabled). Tunables: `local.length` (5), `local.width` (220),
  `local.height` (60), `local.ttl` (600). Requires `ext-gd` — add it
  to `composer.json` `require` on both trees; if GD is missing,
  enabling `local` fails fast at container compile with a clear
  message instead of at request time.

The local provider uses the same `CaptchaType` / `captcha_widget`
seam as the remote providers: the widget block switches on
`provider` (`<img>` + input for `local`, the third-party widget
otherwise), and verification goes through the same
`CaptchaVerifierInterface` + `Captcha` constraint.

### Friendly Captcha (v2)

- Widget: `@friendlycaptcha/sdk` — `<div class="frc-captcha"
  data-sitekey="…">` (or `createWidget()` via the SDK). The widget
  injects a hidden `frc-captcha-response` field into the form.
- Verification: `POST https://global.frcapi.com/api/v2/captcha/siteverify`
  (EU: `https://eu.frcapi.com/api/v2/captcha/siteverify`) with
  `secret`, `response` and optionally `sitekey`. HTTP 200 does **not**
  mean valid — the JSON `success` field decides. A response may only
  be verified once.
- PHP SDK: `friendlycaptcha/sdk` (`composer require friendlycaptcha/sdk`).
  The bundle may use it, or call `siteverify` directly via
  `symfony/http-client` — decide in Phase 3; direct HTTP keeps the
  bundle free of a hard SDK dependency and makes the Cap verifier
  symmetric. Either way the verifier must distinguish *invalid token*
  from *transport error* (see Fail modes below).
- Do **not** depend on the third-party Symfony bundles
  (`cors-gmbh/friendly-captcha-bundle`, its `elma` fork): they target
  the v1 API and a form-field integration this bundle does not use.
  The bundle implements its own thin verifier instead.

### Cap (trycap.dev)

- Self-hosted: a `capd` container (Docker) issues challenges and
  verifies tokens; the widget talks to capd directly from the
  visitor's browser, so capd needs a public HTTPS URL.
- Widget: `<script src="https://cdn.jsdelivr.net/npm/cap-widget@…"></script>`
  then `<cap-widget data-cap-api-endpoint="https://cap.example.com/<site-key>/">`.
  The widget adds a `cap-token` field to the form. Self-hosting the
  widget is possible (jsDelivr may be blocked in parts of China).
- Verification: `POST <cap-api-endpoint>/siteverify` with the same
  field names as reCAPTCHA (`secret`, `response`, optional `action`).
  `success: false` / 403 / 404 means reject; tokens expire after
  ~2 hours and are single-use.
- No third-party PHP bundle exists to depend on; the verifier is a
  direct `siteverify` call, identical in shape to Friendly Captcha's.

### Later, via the same interface

reCAPTCHA v3, hCaptcha and Cloudflare Turnstile all expose a
`siteverify`-style endpoint and a JS widget. They are *not* in the
first release; adding one is a new `*Verifier` + widget template only.

## Configuration

Bundle configuration (global provider + credentials; per-form enable
only — editors must never see or edit secrets):

```yaml
# config/packages/vardumper_ibexa_form_builder.yaml
vardumper_ibexa_form_builder:
    security:
        captcha:
            enabled: true                 # master switch
            provider: local               # local | friendlycaptcha | cap
            # local provider only:
            local:
                length: 5                 # characters in the challenge
                width: 220
                height: 60
                ttl: 600                  # seconds the challenge stays valid
            # remote providers only:
            sitekey: '%env(FRC_SITEKEY)%' # public, also rendered
            secret: '%env(FRC_API_KEY)%'  # server-side only, never cached
            endpoint: 'https://global.frcapi.com/api/v2/captcha/siteverify'
            fail_mode: reject             # reject | accept_and_log
            timeout: 5                    # seconds, HttpClient timeout
```

For Cap, `sitekey` is the capd site key and `endpoint` is the capd
base URL (`https://cap.example.com/<site-key>/`); the verifier appends
`siteverify`. Secrets come from environment variables, never from
content. `enabled: false` (the default) means: no widget, no script,
no verification — exactly today's behaviour.

Per-form fields on `form_builder_form` (added by
`InstallContentTypesCommand`, grouped in the editor's Security
sidebar section):

| Field | Type | Meaning |
|---|---|---|
| `form_builder_captcha_enabled` | boolean | Enable CAPTCHA on this form |
| `form_builder_captcha_required` | boolean | Require a solved token (default `true`); `false` = widget shown, missing token tolerated (graceful degradation) |

## Wiring into the form

1. **Structure.** `ContentFormFactory::getFormStructure()` reads the
   two fields into `structure['security']['captcha']` (booleans only).
   The sitekey/endpoint are *not* read from content; `createForm()`
   merges them from the injected configuration at build time.
2. **Synthetic field.** In `createForm()`, after
   `buildFormFromStructure()`, append a `CaptchaType` field named
   `_captcha` with `mapped: false`, `required` from the form setting,
   and options `sitekey` / `endpoint` / `provider`. Because it is
   appended after user fields it renders last, just before the submit
   button row, and because it is `mapped: false` its value never
   reaches `SubmissionHandler`.
3. **Widget rendering.** `CaptchaType` renders through a
   `captcha_widget` block in
   `src/Resources/views/form_themes/custom_form_theme.html.twig`
   (the theme `form.html.twig` already applies). The block emits an
   `<img>` + text input for `local`, `<div class="frc-captcha"
   data-sitekey="…">` for Friendly Captcha, or
   `<cap-widget data-cap-api-endpoint="…">` for Cap, depending on
   `provider`. The remote provider script must be included **once per
   page**, not once per widget: load it via a small Twig function
   backed by a service that tracks "already emitted" per request (a
   static flag or `RequestStack`-scoped state), called from the
   widget block. The `local` widget needs no script at all.
4. **Verification.** A `Captcha` constraint + `CaptchaValidator`
   (attached to `CaptchaType`) calls the injected
   `CaptchaVerifierInterface::verify(token, remoteIp, action)` and
   adds a violation on failure. Validation therefore runs in the
   existing `$form->isValid()` gate in `FormController` — no new
   pipeline step, and `PRE_VALIDATION` listeners still run first.
   The validator receives the client IP from the request via a
   `RequestStack` argument (verifiers pass it through as `remoteip`).
5. **Fail modes.** The verifier returns a result object
   (`success`, `errorCode`, `unavailable: bool`). Explicit failure
   (`success: false`) always rejects. `unavailable: true` (timeout,
   5xx, malformed response) follows `fail_mode`: `reject` adds a
   violation with a generic message; `accept_and_log` lets the
   submission through and logs a `warning` on the `security` channel
   (never log the secret or the raw token).

## Editor

The two fields are classified into a new `security` sidebar section
in `src/Resources/public/js/field-editor-grouping.js` (add a
`SECTIONS` entry with `main: false`, and a `TYPE_MAIN`-adjacent
`TYPE_SECURITY` map for `form` only; unknown-field fallback already
parks anything unclassified in Advanced, so this is additive).
Conditional visibility: `form_builder_captcha_required` is hidden
unless `form_builder_captcha_enabled` is on (values preserved, as
with all conditionals).

## Testing

- Unit: `CaptchaValidatorTest` with a fake verifier (success /
  invalid / unavailable × both fail modes); `LocalCaptchaVerifierTest`
  with a mocked session (case-insensitive match, single-use, expiry,
  hash comparison); `FriendlyCaptchaVerifierTest` and
  `CapVerifierTest` with mocked `HttpClientInterface` (assert
  endpoint, payload, `success`-field handling, single-use semantics
  are the provider's job — do not retry). The image endpoint is
  tested for "returns an image of the configured size" only — the
  challenge text itself is asserted through the verifier, not by
  OCR-ing the image.
- `ContentFormFactoryTest`: structure carries only booleans; no
  `_captcha` field when disabled globally or per form; field appended
  last with `mapped: false` when enabled.
- `FormControllerTest`: invalid token → 422 re-render, nothing stored;
  valid token → normal 303 flow.
