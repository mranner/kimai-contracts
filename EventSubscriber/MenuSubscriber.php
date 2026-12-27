<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\EventSubscriber;

use App\Event\ConfigureMainMenuEvent;
use App\Utils\MenuItemModel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class MenuSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly AuthorizationCheckerInterface $auth)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigureMainMenuEvent::class => ['onMenuConfigure', 100],
        ];
    }

    public function onMenuConfigure(ConfigureMainMenuEvent $event): void
    {
        if (!$this->auth->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return;
        }

        $menu = new MenuItemModel('contracts', 'contracts.title', null, [], 'fas fa-file-signature');

        if ($this->auth->isGranted('view_contracts')) {
            $item = new MenuItemModel('contracts_list', 'contracts.title', 'contracts', [], 'fas fa-file-signature');
            $item->setChildRoutes(['contracts_create', 'contracts_edit']);
            $menu->addChild($item);
        }

        if ($this->auth->isGranted('view_contracts_licenses')) {
            $item = new MenuItemModel('contracts_licenses', 'contracts.licenses', 'contracts_licenses', [], 'fas fa-key');
            $item->setChildRoutes(['contracts_licenses_create', 'contracts_licenses_edit']);
            $menu->addChild($item);
        }

        if ($menu->hasChildren()) {
            $event->getMenu()->addChild($menu);
        }
    }
}
