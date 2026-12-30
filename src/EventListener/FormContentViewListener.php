<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\EventListener;

use Ibexa\Core\MVC\Symfony\Event\PreContentViewEvent;
use Ibexa\Core\MVC\Symfony\MVCEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Renders form_builder_form content as the actual form on front-end
 * URLs (e.g. /forms/<slug>) instead of Ibexa's generic field dump.
 *
 * Registered as a PreContentViewEvent listener rather than a
 * content_view config entry: a prepended content_view definition
 * also wins in the admin siteaccess, hijacking the admin content
 * view. The template is only swapped outside the admin_group.
 */
final class FormContentViewListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly bool $renderFormAsContent = true,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            MVCEvents::PRE_CONTENT_VIEW => 'onPreContentView',
        ];
    }

    public function onPreContentView(PreContentViewEvent $event): void
    {
        if (!$this->renderFormAsContent) {
            return;
        }

        $view = $event->getContentView();
        if ($view->getViewType() !== 'full' || !$view->hasParameter('content')) {
            return;
        }

        $content = $view->getParameter('content');
        if (($content->contentType->identifier ?? null) !== 'form_builder_form') {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $siteAccess = $request?->attributes->get('siteaccess');
        if ($siteAccess !== null) {
            foreach ($siteAccess->groups ?? [] as $group) {
                if ((string) $group === 'admin_group') {
                    return;
                }
            }
        }

        $view->setTemplateIdentifier('@VardumperIbexaFormBuilderBundle/content/full.html.twig');
    }
}
