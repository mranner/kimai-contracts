<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Repository\Query;

use App\Entity\Customer;
use App\Repository\Query\BaseQuery;
use App\Repository\Query\VisibilityInterface;
use App\Repository\Query\VisibilityTrait;
use KimaiPlugin\ContractsBundle\Entity\License;

class ContractQuery extends BaseQuery implements VisibilityInterface
{
    use VisibilityTrait;

    /**
     * Label => field, as used by the toolbar and the repository.
     */
    public const ORDER_ALLOWED = [
        'customer' => 'customer',
        'name' => 'name',
        'description' => 'comment',
        'contracts.start' => 'start',
        'contracts.end' => 'end',
        'contracts.price' => 'price',
        'contracts.term_months' => 'term_months',
        'contracts.last_invoice_date' => 'last_invoice_date',
        'contracts.due_date' => 'due_date',
        'created_at' => 'created_at',
    ];

    public const DUE_OPEN = 'open';
    public const DUE_THIS_MONTH = 'this_month';
    public const DUE_NEXT_MONTH = 'next_month';

    private ?Customer $customer = null;
    private ?License $license = null;
    private ?\DateTime $dueUntil = null;
    private ?string $due = null;
    private ?int $termMonths = null;
    private ?string $externalId = null;

    public function __construct()
    {
        $this->setDefaults([
            'orderBy' => 'customer',
            'visibility' => VisibilityInterface::SHOW_VISIBLE,
            'customer' => null,
            'license' => null,
            'dueUntil' => null,
            'due' => null,
            'termMonths' => null,
            'externalId' => null,
        ]);
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): void
    {
        $this->customer = $customer;
    }

    public function getLicense(): ?License
    {
        return $this->license;
    }

    public function setLicense(?License $license): void
    {
        $this->license = $license;
    }

    public function getDueUntil(): ?\DateTime
    {
        return $this->dueUntil;
    }

    public function setDueUntil(?\DateTime $dueUntil): void
    {
        $this->dueUntil = $dueUntil;
    }

    public function getDue(): ?string
    {
        return $this->due;
    }

    public function setDue(?string $due): void
    {
        $this->due = $due;
    }

    public function getTermMonths(): ?int
    {
        return $this->termMonths;
    }

    public function setTermMonths(?int $termMonths): void
    {
        $this->termMonths = $termMonths;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function setExternalId(?string $externalId): void
    {
        $this->externalId = $externalId;
    }
}
