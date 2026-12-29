<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\EventListener;

use Ibexa\ContentForms\Content\View\ContentEditView;
use Ibexa\Core\MVC\Symfony\Event\PreContentViewEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Swaps the content-edit template for form_builder_* content types to a
 * wrapper that includes the stock template plus the field-editor grouping
 * script. All other content types are untouched.
 */
final class FormBuilderContentEditViewListener implements EventSubscriberInterface
{
    public const TEMPLATE = '@VardumperIbexaFormBuilderBundle/content_edit.html.twig';

    public static function getSubscribedEvents(): array
    {
        return [
            PreContentViewEvent::class => 'onPreContentView',
        ];
    }

    public function onPreContentView(PreContentViewEvent $event): void
    {
        $view = $event->getContentView();

        if (!$view instanceof ContentEditView) {
            return;
        }

        $identifier = $view->getContent()->getContentType()->getIdentifier();

        if (!str_starts_with($identifier, 'form_builder_')) {
            return;
        }

        $view->setTemplateIdentifier(self::TEMPLATE);
    }
}
