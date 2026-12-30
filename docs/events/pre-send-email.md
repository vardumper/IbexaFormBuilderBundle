# Pre-send email (`PRE_SEND_EMAIL`)

Dispatched after the `Email` object is built from the form's
notification settings, before it is sent. Use it to change recipients,
subject or body — or to suppress the send entirely.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PreSendEmailEvent`
- **Cancellable:** Yes — cancelling suppresses the send

## Available data



| Method | Returns |
|---|---|
| `getEmail()` | `Email` — the Symfony Mime email; mutate it directly |
| `getContentId()` | `int` — content ID of the form |
| `getData()` | `array` — cleaned submitted data |

## Example: add a sales CC and prefix the subject

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mime\Address;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreSendEmailEvent};

#[AsEventListener(event: FormBuilderEvents::PRE_SEND_EMAIL)]
final class SalesNotificationListener
{
    public function __invoke(PreSendEmailEvent $event): void
    {
        $email = $event->getEmail();

        $email->addCc(new Address('sales@example.com'));
        $email->subject('[Contact form] ' . $email->getSubject());
    }
}
```

To suppress the send for a specific form, call `$event->cancel()`.

See [Events](/events/) for the full list.