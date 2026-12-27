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

final class ContractsSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'contracts';
    }

    public function onActions(PageActionsEvent $event): void
    {
        if ($this->isGranted('edit_contracts')) {
            $event->addCreate($this->path('contracts_create'));
        }

        $event->addQuickExport($this->path('contracts_export'));
    }
}
