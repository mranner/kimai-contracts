<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Form\API;

use App\Form\API\ApiFormInterface;
use KimaiPlugin\ContractsBundle\Form\ContractEditForm;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContractApiEditForm extends AbstractType implements ApiFormInterface
{
    public function getParent(): string
    {
        return ContractEditForm::class;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // only via API: keep data from an import
        $builder
            ->add('createdAt', DateTimeType::class, [
                'required' => false,
                'widget' => 'single_text',
                'html5' => false,
                'format' => $options['datetime_format'],
                'documentation' => [
                    'type' => 'string',
                    'format' => 'date-time',
                    'example' => '2026-12-27T10:00:00',
                    'description' => 'Creation date, defaults to now',
                ],
            ])
            ->add('externalId', TextType::class, [
                'required' => false,
                'documentation' => [
                    'description' => 'Unique ID in the source system, used to repeat an import without duplicates',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'include_license' => true,
            'require_details' => false,
            'datetime_format' => "yyyy-MM-dd'T'HH:mm:ss",
        ]);
    }
}
