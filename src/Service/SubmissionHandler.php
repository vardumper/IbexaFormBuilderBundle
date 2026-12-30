<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Service;

use Ibexa\Contracts\Core\Repository\ContentService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PostSubmitEvent, PreSubmitEvent};

class SubmissionHandler
{
    public function __construct(
        private readonly ContentService $contentService,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function handle(int $contentId, array $postData, ?string $ipAddress, ?string $requestUri = null): void
    {
        $content = $this->contentService->loadContent($contentId);

        $submissionAction = null;
        foreach ($content->getFields() as $field) {
            if ($field->fieldDefIdentifier === 'submission_action' && !empty($field->value->selection)) {
                $submissionAction = $field->value->selection[0] ?? null;
                break;
            }
        }

        /** Strip Symfony internal fields (e.g. _token) at every nesting
         *  level — submitted data is nested under the form name, so a
         *  top-level filter alone would keep the CSRF token. */
        $cleanData = self::stripInternalFields($postData);

        $preSubmit = new PreSubmitEvent($contentId, $cleanData, $ipAddress, $requestUri);
        $this->eventDispatcher->dispatch($preSubmit, FormBuilderEvents::PRE_SUBMIT);

        if ($preSubmit->isCancelled()) {
            return;
        }

        $this->eventDispatcher->dispatch(
            new PostSubmitEvent($contentId, $content, $preSubmit->getData(), $ipAddress, $submissionAction, $requestUri),
            FormBuilderEvents::POST_SUBMIT,
        );
    }

    /** @param array<array-key, mixed> $data */
    private static function stripInternalFields(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (\is_string($key) && \str_starts_with($key, '_')) {
                continue;
            }
            $clean[$key] = \is_array($value) ? self::stripInternalFields($value) : $value;
        }

        return $clean;
    }
}
