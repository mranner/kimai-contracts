<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Form;

use App\Form\Type\CustomerType;
use App\Form\Type\DatePickerType;
use App\Form\Type\YesNoType;
use KimaiPlugin\ContractsBundle\Entity\Contract;
use KimaiPlugin\ContractsBundle\Entity\License;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class ContractEditForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $contract = $options['data'] ?? null;
        $dateOptions = ['required' => false];
        if ($options['date_format'] !== null) {
            $dateOptions['format'] = $options['date_format'];
        }
        // the form requires these fields, the database allows empty values for imported contracts
        $required = $options['require_details'] ? ['required' => true, 'constraints' => [new NotNull()]] : ['required' => false];

        $builder
            ->add('customer', CustomerType::class, [
                'required' => false,
                'customers' => $contract instanceof Contract ? $contract->getCustomer() : null,
                'help' => 'contracts.customer.help',
            ])
            ->add('customerName', TextType::class, [
                'label' => 'contracts.customer_name',
                'required' => false,
            ])
            ->add('name', TextType::class, [
                'label' => 'contracts.contract',
                'attr' => [
                    'autofocus' => 'autofocus',
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'contracts.comment',
                'required' => false,
            ])
            ->add('start', DatePickerType::class, array_merge($dateOptions, $required, [
                'label' => 'contracts.start',
            ]))
            ->add('end', DatePickerType::class, array_merge($dateOptions, [
                'label' => 'contracts.end',
            ]))
            ->add('visible', YesNoType::class, [
                'label' => 'contracts.visible',
            ])
            ->add('price', MoneyType::class, array_merge($required, [
                'label' => 'contracts.price',
                'currency' => 'EUR',
            ]))
            ->add('termMonths', IntegerType::class, array_merge($required, [
                'label' => 'contracts.term_months',
                'help' => 'contracts.term_months.help',
            ]))
            ->add('lastInvoiceDate', DatePickerType::class, array_merge($dateOptions, [
                'label' => 'contracts.last_invoice_date',
            ]))
            ->add('invoiceByEmail', YesNoType::class, [
                'label' => 'contracts.invoice_by_email',
            ])
        ;

        if ($options['include_license']) {
            $builder->add('license', EntityType::class, [
                'label' => 'contracts.license',
                'class' => License::class,
                'choice_label' => 'name',
                'required' => false,
                'documentation' => [
                    'type' => 'integer',
                    'description' => 'License ID',
                ],
            ]);
        }

        $builder->add('allowDuplicate', CheckboxType::class, [
            'label' => 'contracts.allow_duplicate',
            'mapped' => false,
            'required' => false,
            'documentation' => [
                'description' => 'Save even if a contract with the same customer, name and comment exists',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contract::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'contracts_edit',
            'include_license' => false,
            'require_details' => true,
            'date_format' => null,
            'attr' => [
                'data-form-event' => 'kimai.contractUpdate',
            ],
        ]);
    }
}
