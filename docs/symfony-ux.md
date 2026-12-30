# Symfony UX compatibility

The bundle is plain Symfony Forms rendered through Twig, so it plays
well with Symfony UX in principle. The verdict per feature, based on
how the bundle actually renders and submits forms:

| Feature | What | Verdict | Why |
|---|---|---|---|
| Turbo Drive | Turns link clicks and form submits into AJAX calls, replacing the page `<body>` with the response — no full reloads. | ⚠️ Likely unsuitable | Invalid returns **422**, success redirects **303**. But `render_form()` returns a bare fragment, so Drive replaces the whole page — use a Turbo Frame for in-place updates. |
| Turbo Frames | A `<turbo-frame>` section that only replaces its own contents with the matching frame from the response. | ✅ Recommended | The fragment response fits a frame; wrap the form in a `<turbo-frame>` with a stable `id`. |
| Turbo Streams | Server-sent `<turbo-stream>` messages (append, replace, remove, …) that update specific page parts. | ⚠️ Via events only | The controller always redirects or re-renders — no `TurboStreamResponse` built in. Use a `POST_STORE_SUBMISSION` listener. |
| Mercure | Real-time hub that broadcasts updates to every open tab subscribed to a topic. | ✅ Via events | Publish from a `POST_STORE_SUBMISSION` listener; `FormSubmission` has no automatic subscriber. |
| Live Components | PHP/Twig components that re-render themselves as the user types, bound to `#[LiveProp]` state. | ❌ Not suitable | Our fields are content items, not component props — nothing to re-render per keystroke. |

Sources: [Symfony UX Turbo](https://symfony.com/bundles/ux-turbo/current/index.html),
[Live Components](https://ux.symfony.com/live-component).

## Turbo Drive

![The bare form fragment that `render_form()` returns](/screenshots/frontend-form.png)


Turbo Drive turns form submits into AJAX calls and replaces the page
`<body>` with the response. `FormController` already speaks its
protocol:

1. **Invalid submissions return 422.** The controller renders through
   `$this->render()`, so Symfony sets 422 for a submitted-but-invalid
   form — Turbo Drive re-renders with the errors instead of treating
   it as a success.
2. **Success redirects with 303** (`Response::HTTP_SEE_OTHER`), as
   Turbo Drive expects after a form POST.

One structural caveat remains: `render_form()` renders an inline
fragment. A Turbo Drive submit goes to the form's `action` URL
(`/form/{identifier}`), whose response is only
`form/form.html.twig` — no layout, no `<body>`. Turbo Drive would
replace the entire page with the form. For in-place updates, wrap the
form in a Turbo Frame instead (below); for full-page rendering, link
to `/form/{identifier}` directly.

## Turbo Frames

Frames are the natural fit. A `<turbo-frame>` with a stable `id`
keeps link clicks and form submits inside that section:

```twig
<twig:Turbo:Frame id="contact_form">
    {{ render_form('Contact Form') }}
</twig:Turbo:Frame>
```

The response only needs to contain a `<turbo-frame>` with the same
`id` — exactly what our fragment response gives you, once the form
template output is wrapped in a matching frame. The rest of the page
is untouched, and the form still posts to `/form/{identifier}` as
usual. Lazy-loading a frame also works, since the action renders the
form on its own:

```twig
<twig:Turbo:Frame id="contact_form" src="{{ path('render_form', { identifier: 'Contact Form' }) }}" />
```

## Turbo Streams

Stream messages (`append`, `replace`, `update`, …) are sent as the
response to a form submission or broadcast in real time. Our
controller never returns a `TurboStreamResponse`, so there is no
built-in stream support. But the submission lifecycle is event-driven:
a `POST_STORE_SUBMISSION` listener can inspect the persisted
`FormSubmission` and return stream messages (or publish them, see
below) after a valid submission.

### Flash message after submission, without reloading the page

The bundle currently shows a success flash after a 303 redirect.
With Turbo, the submit response can carry the flash itself — no
redirect, no reload. Two ways:

Turbo Stream (recommended for a flash): the POST returns a
`TurboStreamResponse` instead of a redirect — append a flash message
element (e.g. `#flashes`) and replace the form with a fresh empty
one. One response, no page reload, and the flash is targeted
precisely. This is the cleanest fit for "show a message after
submission."

**Turbo Stream (recommended).** Return a `TurboStreamResponse` from
the submit handling instead of redirecting: append a flash message
and replace the form with a fresh, empty one. The flash is rendered
into the stream message itself (e.g. from a
`POST_STORE_SUBMISSION` listener), not read from the session:

```php
// src/Controller/CheckoutController.php
use Symfony\UX\Turbo\TurboBundle;
use Symfony\UX\Turbo\TurboStreamResponse;

if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
    return (new TurboStreamResponse())
        ->append('#flashes', $this->renderView('flash/success.html.twig', [
            'message' => 'Your submission has been received. Thank you!',
        ]))
        ->replace('form[name=' . $formName . ']', $this->renderView(
            '@VardumperIbexaFormBuilderBundle/form/form.html.twig',
            ['form' => $freshForm, 'contentId' => $contentId],
        ));
}

return $this->redirectToRoute('render_form', ['identifier' => $identifier], [], Response::HTTP_SEE_OTHER);
```

**Turbo Frame.** Also works: the response contains the same
`<turbo-frame>` with the flash and a fresh form inside it, and only
the frame's contents swap. Simpler if the form already lives in a
frame, but the whole frame re-renders — a Stream updates just the
flash area and just the form.

### Reloading a form when an editor publishes a change

Yes — this is the classic Turbo Streams + Mercure use case. The bundle
already invalidates the form's cached structure on
`PublishVersionEvent` (a label change or a newly added field takes
effect on the next render). A Turbo Stream broadcast makes that
immediate for visitors already viewing the page:

1. **Subscribe the page** to a topic when the form is rendered:

   ```twig
   <twig:Turbo:Stream:From topics="form_54" />
   ```

2. **Broadcast on publish.** Listen to `PublishVersionEvent` (the same
   event `FormCacheInvalidationSubscriber` uses), check the published
   content is a form or a field below one, and publish a stream
   message to the Mercure hub:

   ```php
   $hub->publish(new Update(
       'form_54',
       '<turbo-stream action="refresh" request-id="form_54"></turbo-stream>',
   ));
   ```

   The `refresh` action makes Turbo re-fetch the page (debounced by
   `request-id`), so the visitor sees the new label or field without
   reloading manually. A more surgical option is `replace` targeting
   the form's wrapper element — but the form's HTML id is generated
   from the form name, so wrap `render_form()` in a stable
   `<div id="form_54">` first and replace that instead.

Caveat: a refresh re-fetches the whole page, not just the form — fine
for a contact page, heavy for a long article. Prefer `replace` when
the form is embedded in a larger page.

## Mercure

Mercure broadcasts updates to every open tab. Nothing in the bundle
publishes automatically — `FormSubmission` has no Doctrine/Mercure
subscriber. Wire it yourself in a `POST_STORE_SUBMISSION` listener
with `HubInterface::publish(new Update('form_submissions', …))` and
subscribe pages with `<twig:Turbo:Stream:From topics="form_submissions" />`.
That gives you a live "new submission" feed in the Admin UI or on a
dashboard without touching the bundle.

## Live Components

Not suitable. Live Components re-render a PHP component class as the
user types, bound to `#[LiveProp]` properties. Our fields are Ibexa
content items turned into a Symfony form at render time — there is no
component class to own the state, and dependent-field logic (e.g. a
field that appears when another changes) would need the form builder
to be re-run per keystroke. Keep Live Components for purpose-built
UI; keep content-managed forms for everything else.

## Future demo ideas

Two scenarios worth building as demos once the basics are in place:

### Reloading a form on publish (experimental)

When an editor publishes a change to a form — a new label, an added
field — a Turbo Stream broadcast via Mercure could reload the form in
every visitor's browser the moment the publish hits. The bundle
already invalidates the form's cached structure on
`PublishVersionEvent`, so the only missing piece is publishing a
`refresh` (or `replace`) stream message to a per-form topic from the
same event. Worth a demo; not wired up yet.

### Price changes during checkout

On an e-commerce site with fast-moving prices (flights, DRAM,
precious metals), a customer may start checkout at one price and pay
at another. A Turbo Stream could notify the customer the moment a
price update hits the product: listen to the price change, publish a
stream message to a per-product topic, and have the checkout page
subscribe — the price element in the checkout form is replaced in
place, so the customer sees the new price before submitting. The same
`POST_STORE_SUBMISSION`-style event hook applies; the price source
itself (product, feed, external API) lives outside this bundle.

## Next steps

* [Rendering a form](/getting-started/rendering) — `render_form()`, `render()` / `render_esi()`
* [Events](/events/) — hook into the submission lifecycle
