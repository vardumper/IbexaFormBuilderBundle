# Post-store submission (`POST_STORE_SUBMISSION`)

Dispatched after `flush()`. The `FormSubmission` entity carries its
auto-generated ID. Use it to push the stored submission somewhere
else — a CRM, a webhook, an analytics system.

- **Event class:** `vardumper\IbexaFormBuilderBundle\Event\PostStoreSubmissionEvent`
- **Cancellable:** No — the submission is already stored

## Available data



| Method | Returns |
|---|---|
| `getSubmission()` | `FormSubmission` — the persisted entity, including its ID |

## Example: push every stored submission to an external CRM

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use GuzzleHttp\ClientInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PostStoreSubmissionEvent};

#[AsEventListener(event: FormBuilderEvents::POST_STORE_SUBMISSION)]
final class CrmIntegrationListener
{
    public function __construct(private readonly ClientInterface $httpClient)
    {
    }

    public function __invoke(PostStoreSubmissionEvent $event): void
    {
        $submission = $event->getSubmission();

        $this->httpClient->request('POST', 'https://crm.example.com/api/leads', [
            'json' => [
                'source_id' => $submission->getId(),
                'form_id'   => $submission->getContentId(),
                'data'      => $submission->getData(),
            ],
        ]);
    }
}
```

See [Events](/events/) for the full list.