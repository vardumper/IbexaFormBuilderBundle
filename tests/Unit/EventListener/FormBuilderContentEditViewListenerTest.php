<?php

declare(strict_types=1);

use Ibexa\ContentForms\Content\View\ContentCreateView;
use Ibexa\ContentForms\Content\View\ContentEditView;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\MVC\Symfony\Event\PreContentViewEvent;
use Ibexa\Core\MVC\Symfony\View\BaseView;
use vardumper\IbexaFormBuilderBundle\EventListener\FormBuilderContentEditViewListener;

function formBuilderEditView(string $contentTypeIdentifier): ContentEditView
{
    $contentType = testMock(ContentType::class);
    $contentType->method('getIdentifier')->willReturn($contentTypeIdentifier);

    $content = testMock(Content::class);
    $content->method('getContentType')->willReturn($contentType);

    $view = new ContentEditView();
    $view->setTemplateIdentifier('@ibexadesign/content/widget/content_edit.html.twig');
    $view->setContent($content);

    return $view;
}

it('subscribes to the ezpublish.pre_content_view event name, not the class', function (): void {
    expect(FormBuilderContentEditViewListener::getSubscribedEvents())->toBe([
        \Ibexa\Core\MVC\Symfony\MVCEvents::PRE_CONTENT_VIEW => 'onPreContentView',
    ]);
});

it('swaps the edit template for form_builder_* content types', function (): void {
    $view = formBuilderEditView('form_builder_input');

    (new FormBuilderContentEditViewListener())->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe(FormBuilderContentEditViewListener::EDIT_TEMPLATE);
});

it('swaps the template for form_builder_* content types on the create view', function (): void {
    $contentType = testMock(ContentType::class);
    $contentType->method('getIdentifier')->willReturn('form_builder_input');

    $view = new ContentCreateView();
    $view->setTemplateIdentifier('@ibexadesign/content/create/create.html.twig');
    $view->setContentType($contentType);

    (new FormBuilderContentEditViewListener())->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe(FormBuilderContentEditViewListener::CREATE_TEMPLATE);
});

it('leaves other content types on the stock template', function (): void {
    $view = formBuilderEditView('article');

    (new FormBuilderContentEditViewListener())->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBe('@ibexadesign/content/widget/content_edit.html.twig');
});

it('ignores non-edit views', function (): void {
    $view = testMock(BaseView::class);
    $view->expects($this->never())->method('setTemplateIdentifier');

    (new FormBuilderContentEditViewListener())->onPreContentView(new PreContentViewEvent($view));

    expect($view->getTemplateIdentifier())->toBeNull();
});
