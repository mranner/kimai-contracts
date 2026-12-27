<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\EventSubscriber\Actions;

use App\Event\PageActionsEvent;
use App\EventSubscriber\Actions\AbstractActionsSubscriber;
use KimaiPlugin\ContractsBundle\Entity\Contract;

final class ContractSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'contract';
    }

    public function onActions(PageActionsEvent $event): void
    {
        $payload = $event->getPayload();
        $contract = $payload['contract'] ?? null;

        if (!$contract instanceof Contract || $contract->getId() === null) {
            return;
        }

        if ($this->isGranted('edit_contracts')) {
            $event->addEdit($this->path('contracts_edit', ['id' => $contract->getId()]));
        }

        if ($event->isIndexView() && $this->isGranted('delete_contracts')) {
            $event->addDelete($this->path('delete_contract', ['id' => $contract->getId()]), false, 'kimai.contractDelete');
        }
    }
}
