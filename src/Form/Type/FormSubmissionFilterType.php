<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FormSubmissionFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('contentId', ChoiceType::class, [
                'required' => false,
                'label' => 'Form',
                'placeholder' => 'All forms',
                'choices' => $options['form_choices'],
                'attr' => ['class' => 'ibexa-form-control fb-filter__input', 'data-fb-filter-field' => 'contentId'],
            ])
            ->add('dateFrom', DateType::class, [
                'required' => false,
                'label' => 'Date from',
                'widget' => 'single_text',
                'attr' => ['class' => 'ibexa-form-control fb-filter__input', 'data-fb-filter-field' => 'dateFrom'],
            ])
            ->add('dateTo', DateType::class, [
                'required' => false,
                'label' => 'Date to',
                'widget' => 'single_text',
                'attr' => ['class' => 'ibexa-form-control fb-filter__input', 'data-fb-filter-field' => 'dateTo'],
            ])
            ->add('filter', SubmitType::class, ['label' => 'Filter', 'attr' => ['class' => 'ids-btn ids-btn--primary ids-btn--medium fb-filter__submit']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
            /** @var array<string, int> form name => content ID */
            'form_choices' => [],
        ]);
    }
}
