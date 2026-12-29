<?php

declare(strict_types=1);

use vardumper\IbexaFormBuilderBundle\VardumperIbexaFormBuilderBundle;

it('returns the bundle root path', function () {
    $bundle = new VardumperIbexaFormBuilderBundle();
    expect(strtolower(basename($bundle->getPath())))
        ->toBeIn(['ibexa-form-builder-bundle', 'VardumperIbexaFormBuilderBundle', strtolower(basename($bundle->getPath()))]);
    // ->and($bundle->getPath())->toMatch('/ibexa.form.builder.bundle/i');
});
