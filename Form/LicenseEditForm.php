<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Form;

use App\Form\Type\DatePickerType;
use KimaiPlugin\ContractsBundle\Entity\License;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CurrencyType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LicenseEditForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dateOptions = ['required' => false];
        if ($options['date_format'] !== null) {
            $dateOptions['format'] = $options['date_format'];
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'name',
                'attr' => [
                    'autofocus' => 'autofocus',
                ],
            ])
            ->add('vendor', TextType::class, [
                'label' => 'contracts.vendor',
                'required' => false,
            ])
            ->add('purchasePrice', NumberType::class, [
                'label' => 'contracts.purchase_price',
                'required' => false,
                'scale' => 2,
            ])
            ->add('currency', CurrencyType::class, [
                'label' => 'currency',
                'preferred_choices' => ['EUR', 'USD'],
            ])
            ->add('termMonths', IntegerType::class, [
                'label' => 'contracts.term_months',
                'required' => false,
                'help' => 'contracts.license_term.help',
            ])
            ->add('renewalDate', DatePickerType::class, array_merge($dateOptions, [
                'label' => 'contracts.renewal_date',
            ]))
            ->add('cancelledDate', DatePickerType::class, array_merge($dateOptions, [
                'label' => 'contracts.cancelled_date',
            ]))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => License::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'contracts_license_edit',
            'date_format' => null,
            'attr' => [
                'data-form-event' => 'kimai.contractLicenseUpdate',
            ],
        ]);
    }
}
