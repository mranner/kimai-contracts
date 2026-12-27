<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Service;

use KimaiPlugin\ContractsBundle\Entity\Contract;
use KimaiPlugin\ContractsBundle\Repository\ContractRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Warns before saving a contract with the same name and comment as an existing one.
 */
final class DuplicateWarning
{
    public function __construct(
        private readonly ContractRepository $repository,
        private readonly TranslatorInterface $translator
    ) {
    }

    /**
     * Returns the warning, or null if there is no duplicate.
     */
    public function check(Contract $contract): ?string
    {
        $duplicates = $this->repository->findDuplicates($contract);

        if (\count($duplicates) === 0) {
            return null;
        }

        $list = array_map(fn (Contract $c) => \sprintf('#%d %s', $c->getId(), $c->getCustomerLabel() ?? '-'), $duplicates);

        return $this->translator->trans('contracts.duplicate_warning', ['%list%' => implode(', ', $list)]);
    }
}
