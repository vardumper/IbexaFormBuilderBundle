# Other protections

::: warning WIP — planned, not implemented yet
Items marked 🚧 are planned; items marked ✅ already exist. See the
[Development plan](development-plan) for sequencing.
:::

CAPTCHA, rate limiting and honeypots cover the common cases. This
page collects everything else that belongs in a form-abuse defence
in depth, so the first release does not pretend to be the last word.

## Already in place — keep, don't regress

- ✅ **CSRF protection.** Symfony's `FormType` enables
  `csrf_protection` by default, and `ContentFormFactory::createForm()`
  does not disable it. Phase 0 of the plan makes this explicit
  (`'csrf_protection' => true` in the form options) and adds a test,
  so a future refactor cannot silently turn it off. Note the admin
  delete-submission forms already use explicit `csrf_token()` calls.
- ✅ **Server-side validation.** Constraints resolved by
  `ConstraintResolver` and enforced via `$form->isValid()` before
  storage/email — see [Server-side validation](/server-side-validation).
- ✅ **Submission audit data.** Stored submissions already record the
  client IP and `request_uri`, which is what makes post-hoc abuse
  analysis (and IP blocklists) possible.

## Planned / recommended

| Protection | Idea | Where it hooks in | Status |
|---|---|---|---|
| **Submission deduplication** | Hash the cleaned payload + IP; reject/ignore an identical submission within a short window (e.g. 60 s) using the cache. Stops double-clicks and replay loops without a CAPTCHA. | `SubmissionHandler` before `PRE_SUBMIT`, or a `PreSubmitEvent` listener shipped with the bundle | 🚧 Phase 5 |
| **Adaptive CAPTCHA escalation** | Only challenge when risk signals accumulate: rate-limit near-miss, honeypot hit from the same IP, or N failed submissions. Normal visitors never see a CAPTCHA. | Risk counter in cache, checked in `FormController` before appending `CaptchaType` | 🚧 Phase 5 (needs field data from Phases 1–3) |
| **Disposable-email / content heuristics** | Reject known disposable domains, link-stuffed messages, or payloads matching spam signatures. Ship as *example* `PreValidationEvent` / `PreSubmitEvent` listeners in the docs, not as bundle behaviour — domain lists are site policy. | Events — see [Events](/events/) | ✅ Documented pattern, no bundle code |
| **File-upload restrictions** | `FileType` / `File` constraints (allowed MIME types, max size) via the existing `ConstraintResolver` JSON constraints editor; reject executable uploads at the form layer, not just in storage. | `ConstraintResolver` + field constraints | 🚧 Phase 4 (verify existing coverage first) |
| **IP allow/deny lists** | Config-level `security.ip_allowlist` / `security.ip_denylist` (CIDR) checked in `FormController` before `handleRequest()`. Deny → 403; allowlist → everything else 403. | Bundle config + controller | 🚧 Phase 4 |
| **Notification-email throttling** | Rate-limit *emails* separately from submissions (e.g. max 5 notifications / form / minute) so a flood cannot DoS the mail provider even if submissions slip through. | `SendNotificationEmailListener` + cache counter | 🚧 Phase 4 |
| **GET-form guard** | Forms with `method: get` cannot be rate-limited by POST logic and leak data into URLs/logs. Warn in the editor (JS conditional) and document that GET forms are for search, not submissions. | Editor JS + docs | 🚧 Phase 0 (docs only) |
| **Security logging & monitoring** | All abuse decisions (honeypot hit, 429, CAPTCHA failure, IP deny) go to a dedicated `security` Monolog channel with content ID + IP, never payloads or secrets. Admin "recent abuse" view is deferred until log volume justifies it. | `logger` service, channel config in prepend | 🚧 Phase 1 |
| **Moderation queue** | Hold submissions from flagged IPs for admin review instead of storing/emitting immediately. | New `submission_action` value + admin UI | ⏸ Deferred — needs a product decision, not just code |

## Outside this bundle (but part of the defence)

- **WAF / CDN** (Cloudflare, etc.): bot management, JS challenge,
  geo rules, DDoS absorption. The bundle's protections assume the
  site is reachable; a WAF is the right place for volumetric attacks.
- **Reverse-proxy limits:** body-size limits and connection limits
  in front of PHP-FPM.
- **Database / cache sizing:** `cache.rate_limiter` must be a shared
  pool on multi-node setups (see [Rate limiting](rate-limiting)).

## What not to do

- Do not trust client-side checks (JS honeypots alone, `required`
  attributes, `novalidate` games) as a security layer.
- Do not store CAPTCHA secrets, tokens or honeypot state in the
  cached form structure or in stored submissions.
- Do not return distinct error messages for "honeypot filled" vs
  "valid submission" — silent success is the point.
- Do not add firewall rules to rate-limit forms (see
  [Rate limiting](rate-limiting)).
