# Pre-validation (`PRE_VALIDATION`)

Dispatched after `handleRequest()`, before `isValid()` is evaluated.
Use it to abort the submission pipeline before validation runs — the
form is re-rendered as if nothing was submitted, and no storage or
email action happens.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PreValidationEvent`
- **Cancellable:** Yes — cancelling prevents `SubmissionHandler` from running at all

## Available data



| Method | Returns |
|---|---|
| `getForm()` | `FormInterface` — the built Symfony form, with submitted values |
| `getContentId()` | `int` — content ID of the form |

## Example: reject submissions from a disposable email domain

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreValidationEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_VALIDATION)]
final class DisposableEmailListener
{
    public function __invoke(PreValidationEvent $event): void
    {
        $data = $event->getForm()->getData();
        $email = \is_array($data) ? ($data['email'] ?? null) : null;

        if (\is_string($email) && str_ends_with($email, '@mailinator.com')) {
            $event->cancel();
        }
    }
}
```

See [Events](/events/) for the full list.