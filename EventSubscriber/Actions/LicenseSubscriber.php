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
use KimaiPlugin\ContractsBundle\Entity\License;

final class LicenseSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'contracts_license';
    }

    public function onActions(PageActionsEvent $event): void
    {
        $payload = $event->getPayload();
        $license = $payload['license'] ?? null;

        if (!$license instanceof License || $license->getId() === null) {
            return;
        }

        if ($this->isGranted('edit_contracts_licenses')) {
            $event->addEdit($this->path('contracts_licenses_edit', ['id' => $license->getId()]));
        }

        if ($event->isIndexView() && $this->isGranted('delete_contracts_licenses')) {
            $event->addDelete($this->path('delete_contracts_license', ['id' => $license->getId()]), false, 'kimai.contractLicenseDelete');
        }
    }
}
