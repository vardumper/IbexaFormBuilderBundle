<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\EventListener;

use Ibexa\ContentForms\Content\View\ContentCreateView;
use Ibexa\ContentForms\Content\View\ContentEditView;
use Ibexa\Core\MVC\Symfony\Event\PreContentViewEvent;
use Ibexa\Core\MVC\Symfony\MVCEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Swaps the content-edit template for form_builder_* content types to a
 * wrapper that includes the stock template plus the field-editor grouping
 * script. Handles both the draft-edit view and the create view (which
 * uses a different view class). All other content types are untouched.
 */
final class FormBuilderContentEditViewListener implements EventSubscriberInterface
{
    public const TEMPLATE = '@VardumperIbexaFormBuilderBundle/content_edit.html.twig';

    public static function getSubscribedEvents(): array
    {
        // The event is dispatched under the string name
        // 'ezpublish.pre_content_view' (MVCEvents::PRE_CONTENT_VIEW),
        // not under the event class name — subscribing to the class
        // would never fire.
        return [
            MVCEvents::PRE_CONTENT_VIEW => 'onPreContentView',
        ];
    }

    public function onPreContentView(PreContentViewEvent $event): void
    {
        $view = $event->getContentView();

        $identifier = match (true) {
            $view instanceof ContentEditView => $view->getContent()->getContentType()->getIdentifier(),
            $view instanceof ContentCreateView => $view->getContentType()->getIdentifier(),
            default => null,
        };

        if ($identifier === null || !str_starts_with($identifier, 'form_builder_')) {
            return;
        }

        $view->setTemplateIdentifier(self::TEMPLATE);
    }
}
