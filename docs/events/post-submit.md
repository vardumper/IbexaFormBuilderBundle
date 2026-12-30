# Post-submit (`POST_SUBMIT`)

Dispatched after `PRE_SUBMIT` passes. The bundle's own store and email
listeners act on this event. Use it for side effects that should run
for every accepted submission, whether or not it is stored or emailed.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PostSubmitEvent`
- **Cancellable:** No — fired only when `PRE_SUBMIT` was not cancelled

## Available data



| Method | Returns |
|---|---|
| `getContentId()` | `int` — content ID of the form |
| `getContent()` | `Content` — the form content item |
| `getData()` | `array` — cleaned submitted data (as possibly mutated by `PRE_SUBMIT`) |
| `getIpAddress()` | `?string` — client IP address |
| `getSubmissionAction()` | `?string` — `store`, `email`, `both`, or `null` (defaults to `store`) |
| `getRequestUri()` | `?string` — `REQUEST_URI` the form was submitted from |

## Example: log every accepted submission

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PostSubmitEvent};

#[AsEventListener(event: FormBuilderEvents::POST_SUBMIT)]
final class SubmissionLoggerListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function __invoke(PostSubmitEvent $event): void
    {
        $this->logger->info('Form submission accepted', [
            'form_id' => $event->getContentId(),
            'action' => $event->getSubmissionAction(),
            'ip' => $event->getIpAddress(),
            'request_uri' => $event->getRequestUri(),
        ]);
    }
}
```

See [Events](/events/) for the full list.