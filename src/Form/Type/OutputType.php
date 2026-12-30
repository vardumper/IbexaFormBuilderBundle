<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Form\Type;

use Symfony\Component\Form\Extension\Core\Type\TextType;

/** Native <output> element (issue #20): displays a value, submits nothing. */
final class OutputType extends TextType
{
    public function configureOptions(\Symfony\Component\OptionsResolver\OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(['mapped' => false, 'required' => false]);
    }

    public function getBlockPrefix(): string
    {
        return 'output';
    }
}
