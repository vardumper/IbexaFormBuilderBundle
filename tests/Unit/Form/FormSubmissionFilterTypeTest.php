<?php

declare(strict_types=1);

use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Forms;
use vardumper\IbexaFormBuilderBundle\Form\Type\FormSubmissionFilterType;

$factory = Forms::createFormFactory();

it('builds form with expected fields', function () use ($factory) {
    $form = $factory->create(FormSubmissionFilterType::class);

    expect($form->has('contentId'))->toBeTrue()
        ->and($form->has('dateFrom'))->toBeTrue()
        ->and($form->has('dateTo'))->toBeTrue()
        ->and($form->has('filter'))->toBeTrue();
});

it('contentId field is a ChoiceType dropdown of form names, not required', function () use ($factory) {
    $form = $factory->create(FormSubmissionFilterType::class, null, [
        'form_choices' => ['3-Step Checkout' => 74, 'Contact' => 81],
    ]);
    $config = $form->get('contentId')->getConfig();

    expect($config->getType()->getInnerType())->toBeInstanceOf(ChoiceType::class)
        ->and($config->getOption('required'))->toBeFalse()
        ->and($config->getOption('placeholder'))->toBe('All forms')
        ->and($config->getOption('choices'))->toBe(['3-Step Checkout' => 74, 'Contact' => 81]);
});

it('dateFrom and dateTo fields are DateType with single_text widget', function () use ($factory) {
    $form = $factory->create(FormSubmissionFilterType::class);

    foreach (['dateFrom', 'dateTo'] as $field) {
        $config = $form->get($field)->getConfig();
        expect($config->getType()->getInnerType())->toBeInstanceOf(DateType::class)
            ->and($config->getOption('widget'))->toBe('single_text')
            ->and($config->getOption('required'))->toBeFalse();
    }
});

it('filter field is SubmitType', function () use ($factory) {
    $form = $factory->create(FormSubmissionFilterType::class);
    $config = $form->get('filter')->getConfig();

    expect($config->getType()->getInnerType())->toBeInstanceOf(SubmitType::class);
});

it('configures method GET and disables csrf protection', function () use ($factory) {
    $form = $factory->create(FormSubmissionFilterType::class);
    $config = $form->getConfig();

    expect($config->getMethod())->toBe('GET')
        ->and($config->getOption('csrf_protection'))->toBeFalse();
});
