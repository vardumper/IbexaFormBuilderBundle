<?php

declare(strict_types=1);

use vardumper\IbexaFormBuilderBundle\Twig\FbStringifyExtension;

it('registers the fb_stringify filter', function (): void {
    $filters = (new FbStringifyExtension())->getFilters();

    expect($filters)->toHaveCount(1)
        ->and($filters[0]->getName())->toBe('fb_stringify');
});

it('stringify flattens nested submission values without array-to-string errors', function (): void {
    expect(FbStringifyExtension::stringify('plain'))->toBe('plain')
        ->and(FbStringifyExtension::stringify(['a', 'b']))->toBe('a, b')
        ->and(FbStringifyExtension::stringify(['street' => 'Main 1', 'city' => 'Berlin']))->toBe('street: Main 1, city: Berlin')
        ->and(FbStringifyExtension::stringify(['Step_1' => ['name' => 'Erik', 'tags' => ['x', 'y']]]))->toBe('Step_1: name: Erik, tags: x, y')
        ->and(FbStringifyExtension::stringify(true))->toBe('true')
        ->and(FbStringifyExtension::stringify(null))->toBe('')
        ->and(FbStringifyExtension::stringify(42))->toBe('42');
});
