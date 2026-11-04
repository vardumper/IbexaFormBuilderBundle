<?php

declare(strict_types=1);

use Symfony\Component\HttpKernel\Controller\ControllerReference;
use Symfony\Component\HttpKernel\Fragment\FragmentHandler;
use vardumper\IbexaFormBuilderBundle\Controller\FormController;
use vardumper\IbexaFormBuilderBundle\Twig\FormExtension;

function makeFormExtension(?FragmentHandler $fragmentHandler = null): FormExtension
{
    $fragmentHandler ??= testMock(FragmentHandler::class);

    return new FormExtension($fragmentHandler);
}

it('registers the render_form function as html-safe', function (): void {
    $extension = makeFormExtension();

    $functions = $extension->getFunctions();

    expect($functions)->toHaveCount(1)
        ->and($functions[0]->getName())->toBe('render_form')
        ->and($functions[0]->getSafe(new \Twig\Node\TextNode('x', 1)))->toBe(['html']);
});

it('renderForm throws an exception when no identifier is provided', function (): void {
    $extension = makeFormExtension();

    expect(fn () => $extension->renderForm())->toThrow(\InvalidArgumentException::class);
});

it('renderForm passes a numeric identifier as the identifier parameter', function (): void {
    $captured = null;
    $fragmentHandler = testMock(FragmentHandler::class);
    $fragmentHandler->method('render')->willReturnCallback(
        static function (ControllerReference $reference) use (&$captured): string {
            $captured = $reference;

            return '<form></form>';
        },
    );

    $extension = new FormExtension($fragmentHandler);
    $result = $extension->renderForm(54);

    expect($result)->toBe('<form></form>')
        ->and($captured->controller)->toBe(FormController::class . '::renderForm')
        ->and($captured->attributes)->toBe(['identifier' => '54']);
});

it('renderForm passes a non-numeric identifier as the identifier parameter', function (): void {
    $captured = null;
    $fragmentHandler = testMock(FragmentHandler::class);
    $fragmentHandler->method('render')->willReturnCallback(
        static function (ControllerReference $reference) use (&$captured): string {
            $captured = $reference;

            return '';
        },
    );

    $extension = new FormExtension($fragmentHandler);
    $extension->renderForm('Search Form');

    /** A non-numeric identifier is forwarded as the route identifier; the controller resolves it as formName. */
    expect($captured->attributes)->toBe(['identifier' => 'Search Form']);
});

it('renderForm passes named parameters through to the controller', function (): void {
    $captured = null;
    $fragmentHandler = testMock(FragmentHandler::class);
    $fragmentHandler->method('render')->willReturnCallback(
        static function (ControllerReference $reference) use (&$captured): string {
            $captured = $reference;

            return '';
        },
    );

    $extension = new FormExtension($fragmentHandler);
    $extension->renderForm(remoteContentId: 'search-form');

    expect($captured->attributes)->toBe(['remoteContentId' => 'search-form']);
});

it('renderForm renders through the inline fragment strategy', function (): void {
    $fragmentHandler = testMock(FragmentHandler::class);
    $fragmentHandler->expects(self::once())
        ->method('render')
        ->with(self::anything(), 'inline')
        ->willReturn('<form></form>');

    $extension = new FormExtension($fragmentHandler);

    expect($extension->renderForm(contentId: 54))->toBe('<form></form>');
});
