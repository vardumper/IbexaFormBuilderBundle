# Pre-store submission (`PRE_STORE_SUBMISSION`)

Dispatched just before `persist()` + `flush()` on the `FormSubmission`
entity. Use it to skip the DB write for a submission you don't want
stored. The email action still proceeds — cancelling here only
suppresses storage.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PreStoreSubmissionEvent`
- **Cancellable:** Yes — cancelling skips the DB write; the email action still proceeds

## Available data



| Method | Returns |
|---|---|
| `getSubmission()` | `FormSubmission` — the entity about to be stored (content ID, data, IP address, request URI, submitted-at timestamp) |

## Example: don't store test submissions

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreStoreSubmissionEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_STORE_SUBMISSION)]
final class TestSubmissionListener
{
    public function __invoke(PreStoreSubmissionEvent $event): void
    {
        $data = $event->getSubmission()->getData();

        if (($data['test_submission'] ?? null) === '1') {
            $event->cancel(); // email still goes out, but nothing is stored
        }
    }
}
```

See [Events](/events/) for the full list.