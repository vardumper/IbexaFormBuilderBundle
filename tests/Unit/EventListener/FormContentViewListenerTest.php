<?php

declare(strict_types=1);

use Ibexa\Core\MVC\Symfony\Event\PreContentViewEvent;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Ibexa\Core\MVC\Symfony\SiteAccessGroup;
use Ibexa\Core\MVC\Symfony\View\ContentView;
use Ibexa\Core\MVC\Symfony\View\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use vardumper\IbexaFormBuilderBundle\EventListener\FormContentViewListener;

function makeFormViewContentStub(string $contentTypeIdentifier): object
{
    return new class($contentTypeIdentifier) {
        public function __construct(public readonly object $contentType) {}
    };
}

function makeFormContentStub(string $contentTypeIdentifier): object
{
    $contentType = new class($contentTypeIdentifier) {
        public function __construct(public readonly string $identifier) {}
    };

    return new class($contentType) {
        public function __construct(public readonly object $contentType) {}
    };
}

function makeFormViewFor(string $contentTypeIdentifier, string $viewType = 'full'): View
{
    $view = new ContentView(null, ['content' => makeFormContentStub($contentTypeIdentifier)], $viewType);

    return $view;
}

function makeFormListenerForGroup(?string $group, bool $renderFormAsContent = true): FormContentViewListener
{
    $stack = new RequestStack();
    if ($group !== null) {
        $request = new Request();
        $request->attributes->set('siteaccess', new SiteAccess('site', 'default', null, null, [new SiteAccessGroup($group)]));
        $stack->push($request);
    }

    return new FormContentViewListener($stack, $renderFormAsContent);
}

it('swaps the template for form_builder_form outside the admin group', function (): void {
    $view = makeFormViewFor('form_builder_form');
    $view->setTemplateIdentifier('@ibexadesign/content/full.html.twig');

    makeFormListenerForGroup('site_group')->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe('@VardumperIbexaFormBuilderBundle/content/full.html.twig');
});

it('leaves the content view untouched when render_form_as_content is disabled', function (): void {
    $view = makeFormViewFor('form_builder_form');
    $view->setTemplateIdentifier('@ibexadesign/content/full.html.twig');

    makeFormListenerForGroup('site_group', false)->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe('@ibexadesign/content/full.html.twig');
});

it('leaves the admin content view untouched in admin_group', function (): void {
    $view = makeFormViewFor('form_builder_form');
    $view->setTemplateIdentifier('@ibexadesign/content/location_view.html.twig');

    makeFormListenerForGroup('admin_group')->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe('@ibexadesign/content/location_view.html.twig');
});

it('ignores other content types and non-full view types', function (): void {
    $other = makeFormViewFor('article');
    $other->setTemplateIdentifier('@ibexadesign/content/full.html.twig');
    makeFormListenerForGroup('site_group')->onPreContentView(new PreContentViewEvent($other));
    expect($other->getTemplateIdentifier())->toBe('@ibexadesign/content/full.html.twig');

    $embed = makeFormViewFor('form_builder_form', 'embed');
    $embed->setTemplateIdentifier('@ibexadesign/content/embed.html.twig');
    makeFormListenerForGroup('site_group')->onPreContentView(new PreContentViewEvent($embed));
    expect($embed->getTemplateIdentifier())->toBe('@ibexadesign/content/embed.html.twig');
});
