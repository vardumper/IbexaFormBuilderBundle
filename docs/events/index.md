# Events

The bundle dispatches six events throughout the submission lifecycle,
so you can hook into a form without overriding any services. All event
names are constants on `FormBuilderEvents`
(`vardumper\IbexaFormBuilderBundle\Event\FormBuilderEvents`).

| Event | Dispatched | Cancellable | Page |
|---|---|---|---|
| `PRE_VALIDATION` | After `handleRequest()`, before `isValid()` is evaluated | Yes | [Pre-validation](/events/pre-validation) |
| `PRE_SUBMIT` | After POST data is cleaned, before any storage or email action | Yes | [Pre-submit](/events/pre-submit) |
| `PRE_STORE_SUBMISSION` | Before `persist()` + `flush()` | Yes | [Pre-store submission](/events/pre-store-submission) |
| `POST_STORE_SUBMISSION` | After `flush()`; entity carries its auto-generated ID | No | [Post-store submission](/events/post-store-submission) |
| `PRE_SEND_EMAIL` | After the `Email` object is built, before sending | Yes | [Pre-send email](/events/pre-send-email) |
| `POST_SUBMIT` | After `PRE_SUBMIT` passes (store/email listeners act on it) | No | [Post-submit](/events/post-submit) |

Cancellable events expose `cancel()` and `isCancelled()`. Calling
`cancel()` does **not** call `stopPropagation()`, so subsequent
listeners on the same event still receive it.

## Listening to an event



Use the `#[AsEventListener]` attribute — the listener class is picked
up automatically:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreSubmitEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_SUBMIT)]
final class MyListener
{
    public function __invoke(PreSubmitEvent $event): void
    {
        // ...
    }
}
```

Or register a service explicitly in `config/services.yaml`:

```yaml
App\EventListener\MyListener:
    tags:
        - { name: kernel.event_listener, event: 'ibexa_form_builder.pre_submit' }
```

Each event page documents what data the event carries and shows an
example listener. The submission pipeline, in order:

1. `PRE_VALIDATION` — gate before validation
2. `PRE_SUBMIT` — gate before storage/email
3. `POST_SUBMIT` — store and email listeners act on this
4. `PRE_STORE_SUBMISSION` / `POST_STORE_SUBMISSION` — around the DB write
5. `PRE_SEND_EMAIL` — just before the notification email is sent