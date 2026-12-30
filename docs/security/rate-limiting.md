# Rate limiting

::: warning WIP — planned, not implemented yet
No rate limiter is configured by this bundle yet. See the
[Development plan](development-plan) for the implementation order.
:::

Rate limiting caps how often one client may submit one form, which
stops floods and notification-email abuse without any friction for
normal visitors. It is the cheapest effective layer after the
honeypot.

## Clarification: no firewall rule is involved

Symfony's `RateLimiter` component is **not** part of the security
firewall. Firewall rules decide *who may access a URL* (authentication,
authorization, access control). Rate limiting decides *how often* an
allowed request may repeat. A public form needs no firewall change at
all — the limiter is configured under `framework.rate_limiter` and
consumed from PHP code (or, on Symfony 8.1+, via the `#[RateLimit]`
attribute). Do not add a firewall rule for this feature; if a form
should only be submittable by logged-in users, that is a separate
access-control decision.

## Policies

Symfony offers three strategies; the bundle ships presets for the
two that fit forms:

| Preset | Strategy | Default | Why |
|---|---|---|---|
| `strict` | `sliding_window` | 3 / 1 minute | Login-like / high-value forms. Sliding window avoids the fixed-window boundary burst (full quota at the end of one window + full quota at the start of the next). |
| `normal` | `sliding_window` | 10 / 1 minute | Default for public contact / enquiry forms. |
| `relaxed` | `fixed_window` | 30 / 1 minute | High-traffic forms where the boundary burst is acceptable and the simpler state is preferable. |

`token_bucket` (steady refill, burst allowance) is deliberately not
exposed as a preset in v1 — it is the right tool for APIs, and
exposing its `rate`/`amount` pair to editors adds complexity without
a form use-case. The bundle's limiter definitions are plain
`framework.rate_limiter` entries, so a site can define its own
`token_bucket` limiter and reference it by name if it really wants
one (see "Custom limiters" below).

## Configuration

The bundle **prepends** default limiters in
`IbexaFormBuilderExtension::prepend()` (prepended config is the
lowest priority, so any site-level `framework.rate_limiter` entry
with the same name overrides the bundle's):

```yaml
# prepended by the bundle (illustrative)
framework:
    rate_limiter:
        ibexa_form_builder_strict:
            policy: sliding_window
            limit: 3
            interval: '1 minute'
        ibexa_form_builder_normal:
            policy: sliding_window
            limit: 10
            interval: '1 minute'
        ibexa_form_builder_relaxed:
            policy: fixed_window
            limit: 30
            interval: '1 minute'
```

Storage defaults to the `cache.rate_limiter` pool (already provided
by FrameworkBundle). Sites with multiple PHP-FPM / load-balanced
nodes must use a shared cache adapter for that pool, otherwise each
node counts independently — document this in the installation notes
when the feature ships.

Per-form fields on `form_builder_form` (Security sidebar section):

| Field | Type | Meaning |
|---|---|---|
| `form_builder_rate_limit_enabled` | boolean | Enable rate limiting on this form |
| `form_builder_rate_limit_preset` | selection | `strict` \| `normal` \| `relaxed` (default `normal`) |

Numeric limit/interval editing is deferred: presets keep the editor
surface small and the limiter definitions in one auditable place.
A site that needs different numbers defines its own limiter and
extends the preset map (see below).

## Wiring into the form

1. **Structure.** `getFormStructure()` reads the two fields into
   `structure['security']['rate_limit']` (boolean + preset name only).
2. **Consume on POST only.** `FormController::renderForm()` is the
   single entry point (direct URL, Page Builder block and
   `render_form_as_content` all funnel through it). Before
   `handleRequest()`, on POST only, resolve the preset to a limiter
   factory and `consume()` with key
   `form:{contentId}:{clientIp}`. GET requests are never limited —
   they are cacheable and must not be throttled by a form limiter.
3. **429 contract.** When the limit is exceeded, return
   `429 Too Many Requests` with a `Retry-After` header (from the
   reservation's retry delay) and a minimal re-render / plain message
   — do **not** dispatch `PRE_VALIDATION` or store anything, and log
   the hit (content ID, IP, preset) on the `security` channel. The
   response must not leak whether the limit was hit by IP or by
   form; the key is internal.
4. **Symfony version delta.** The `#[RateLimit]` attribute exists
   only on Symfony 8.1 (Ibexa 6). On Ibexa 5 / Symfony 7.4 the
   controller injects `limiter.ibexa_form_builder_<preset>` factories
   directly. The v1 implementation therefore uses **manual factory
   injection on both trees** (uniform code, no attribute-only path);
   the attribute is an optional Ibexa-6-only convenience noted in the
   port delta, not a requirement.
5. **Custom limiters.** A site can add its own
   `framework.rate_limiter` entries and map preset names to them via
   bundle config:

   ```yaml
   vardumper_ibexa_form_builder:
       security:
           rate_limit:
               presets:
                   strict: 'ibexa_form_builder_strict'
                   normal: 'ibexa_form_builder_normal'
                   relaxed: 'ibexa_form_builder_relaxed'
                   # 'contact' => 'app_contact_form'  # site-defined limiter
   ```

   The preset *names* shown in the editor stay fixed; only the
   underlying limiter names are remappable. Unknown preset in
   structure → fall back to `normal` (never silently disable).

## Editor

Both fields go into the new `security` sidebar section in
`field-editor-grouping.js`; `form_builder_rate_limit_preset` is
hidden unless `form_builder_rate_limit_enabled` is on.

## Testing

- Unit: `FormControllerTest` with a stub limiter factory — POST over
  the limit → 429 + `Retry-After`, no events dispatched, no storage;
  GET never consumes; disabled form never consumes.
- `ConfigurationTest` / `IbexaFormBuilderExtensionTest`: prepended
  limiter definitions present, site config overrides bundle defaults.
- Integration note: `cache.rate_limiter` is not cleared between
  tests on Symfony < 8.2 — tests must use a dedicated limiter name
  or reset the pool in `setUp()`.
