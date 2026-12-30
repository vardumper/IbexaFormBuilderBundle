<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Native <datalist> element (issue #20). Not a data field: it renders
 * <option> suggestions for an input's `list` attribute. The theme
 * block `datalist_widget` renders it from the `native_options` view var.
 */
final class DatalistType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['native_options'] = $options['native_options'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'compound' => false,
            'required' => false,
            // @phpstan-ignore argument.type (FormType option 'label' accepts false)
            'label' => false,
            'native_options' => [],
        ]);
        $resolver->setAllowedTypes('native_options', 'array');
    }

    public function getBlockPrefix(): string
    {
        return 'datalist';
    }
}
