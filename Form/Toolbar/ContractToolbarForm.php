<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Form\Toolbar;

use App\Form\Toolbar\ToolbarFormTrait;
use App\Form\Type\CustomerType;
use App\Form\Type\DatePickerType;
use KimaiPlugin\ContractsBundle\Entity\License;
use KimaiPlugin\ContractsBundle\Repository\Query\ContractQuery;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContractToolbarForm extends AbstractType
{
    use ToolbarFormTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addSearchTermInputField($builder);
        $builder->add('customer', CustomerType::class, [
            'required' => false,
        ]);
        $this->addVisibilityChoice($builder, 'contracts.visible');
        $builder->add('due', ChoiceType::class, [
            'label' => 'contracts.due',
            'required' => false,
            'choices' => [
                'contracts.due_open' => ContractQuery::DUE_OPEN,
                'contracts.due_this_month' => ContractQuery::DUE_THIS_MONTH,
                'contracts.due_next_month' => ContractQuery::DUE_NEXT_MONTH,
            ],
        ]);
        $builder->add('dueUntil', DatePickerType::class, [
            'label' => 'contracts.due_until',
            'required' => false,
        ]);
        $builder->add('termMonths', IntegerType::class, [
            'label' => 'contracts.term_months',
            'required' => false,
        ]);
        if ($options['include_license']) {
            $builder->add('license', EntityType::class, [
                'label' => 'contracts.license',
                'class' => License::class,
                'choice_label' => 'name',
                'required' => false,
            ]);
        }
        $this->addPageSizeChoice($builder);
        $this->addHiddenPagination($builder);
        $this->addOrder($builder);
        $this->addOrderBy($builder, ContractQuery::ORDER_ALLOWED);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContractQuery::class,
            'csrf_protection' => false,
            'include_license' => false,
        ]);
    }
}
