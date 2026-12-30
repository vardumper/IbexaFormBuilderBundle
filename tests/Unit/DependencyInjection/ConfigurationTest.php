<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Processor;
use vardumper\IbexaFormBuilderBundle\DependencyInjection\Configuration;

it('has empty from_email by default', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [[]]);
    expect($config['from_email'])->toBe('');
});

it('accepts a custom from_email', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [['from_email' => 'noreply@example.com']]);
    expect($config['from_email'])->toBe('noreply@example.com');
});

it('has forms_location_id 55 by default', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [[]]);
    expect($config['forms_location_id'])->toBe(55);
});

it('accepts a custom forms_location_id', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [['forms_location_id' => 54]]);
    expect($config['forms_location_id'])->toBe(54);
});

it('rejects a non-positive forms_location_id', function () {
    $processor = new Processor();
    $processor->processConfiguration(new Configuration(), [['forms_location_id' => 0]]);
})->throws(\Symfony\Component\Config\Definition\Exception\InvalidConfigurationException::class);

it('renders forms as content by default', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [[]]);
    expect($config['render_form_as_content'])->toBeTrue();
});

it('accepts disabling front-end rendering of forms as content', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [['render_form_as_content' => false]]);
    expect($config['render_form_as_content'])->toBeFalse();
});

it('last config wins on multi-config merge', function () {
    $processor = new Processor();
    $config = $processor->processConfiguration(new Configuration(), [
        ['from_email' => 'first@example.com'],
        ['from_email' => 'last@example.com'],
    ]);
    expect($config['from_email'])->toBe('last@example.com');
});
