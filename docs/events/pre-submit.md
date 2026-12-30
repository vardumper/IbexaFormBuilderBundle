# Pre-submit (`PRE_SUBMIT`)

Dispatched after POST data is cleaned (Symfony internal fields such as
`_token` are stripped at every nesting level), before any storage or
email action. Use it to sanitize data or silently discard a
submission.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PreSubmitEvent`
- **Cancellable:** Yes — cancelling skips both storage and email

## Available data



| Method | Returns |
|---|---|
| `getContentId()` | `int` — content ID of the form |
| `getData()` | `array` — cleaned submitted data |
| `setData(array $data)` | Replace the data used for storage and email |
| `getIpAddress()` | `?string` — client IP address |
| `getRequestUri()` | `?string` — `REQUEST_URI` the form was submitted from |

## Example: reject submissions that appear to be spam

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreSubmitEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_SUBMIT)]
final class SpamFilterListener
{
    public function __invoke(PreSubmitEvent $event): void
    {
        $data = $event->getData();

        if (isset($data['website']) && $data['website'] !== '') {
            $event->cancel(); // honeypot field was filled — silently discard
            return;
        }

        // Strip HTML from all string values before storage
        $event->setData(array_map(
            static fn (mixed $v) => is_string($v) ? strip_tags($v) : $v,
            $data,
        ));
    }
}
```

See [Events](/events/) for the full list.