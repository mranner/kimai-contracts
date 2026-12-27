<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Controller;

use App\Controller\AbstractController;
use App\Utils\DataTable;
use App\Utils\PageSetup;
use KimaiPlugin\ContractsBundle\Entity\License;
use KimaiPlugin\ContractsBundle\Form\LicenseEditForm;
use KimaiPlugin\ContractsBundle\Form\Toolbar\LicenseToolbarForm;
use KimaiPlugin\ContractsBundle\Repository\LicenseRepository;
use KimaiPlugin\ContractsBundle\Repository\Query\LicenseQuery;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/contracts/licenses')]
#[IsGranted('view_contracts_licenses')]
final class LicenseController extends AbstractController
{
    public function __construct(private readonly LicenseRepository $repository)
    {
    }

    #[Route(path: '/', defaults: ['page' => 1], name: 'contracts_licenses', methods: ['GET'])]
    #[Route(path: '/page/{!page}', defaults: ['page' => 1], requirements: ['page' => '[1-9]\d*'], name: 'contracts_licenses_paginated', methods: ['GET'])]
    public function indexAction(int $page, Request $request): Response
    {
        $query = new LicenseQuery();
        $query->setPage($page);

        $form = $this->getToolbarForm($query);
        if ($this->handleSearch($form, $request)) {
            return $this->redirectToRoute('contracts_licenses');
        }

        $table = new DataTable('contracts_licenses', $query);
        $table->setPagination($this->repository->getPagerfantaForQuery($query));
        $table->setSearchForm($form);
        $table->setPaginationRoute('contracts_licenses_paginated');
        $table->setReloadEvents('kimai.contractLicenseUpdate kimai.contractLicenseDelete');

        $table->addColumn('name', ['class' => 'alwaysVisible']);
        $table->addColumn('vendor', ['title' => 'contracts.vendor']);
        $table->addColumn('purchase_price', ['class' => 'text-end w-min', 'title' => 'contracts.purchase_price']);
        $table->addColumn('term_months', ['class' => 'text-center w-min', 'title' => 'contracts.term_months']);
        $table->addColumn('renewal_date', ['class' => 'w-min', 'title' => 'contracts.renewal_date']);
        $table->addColumn('cancelled_date', ['class' => 'w-min', 'title' => 'contracts.cancelled_date', 'orderBy' => false]);
        $table->addColumn('actions', ['class' => 'actions']);

        $pageSetup = new PageSetup('contracts.licenses');
        $pageSetup->setActionName('contracts_licenses');
        $pageSetup->setDataTable($table);

        return $this->render('@Contracts/license/index.html.twig', [
            'page_setup' => $pageSetup,
            'dataTable' => $table,
        ]);
    }

    #[Route(path: '/create', name: 'contracts_licenses_create', methods: ['GET', 'POST'])]
    #[IsGranted('edit_contracts_licenses')]
    public function createAction(Request $request): Response
    {
        return $this->renderLicenseForm(new License(), $request);
    }

    #[Route(path: '/{id}/edit', name: 'contracts_licenses_edit', methods: ['GET', 'POST'])]
    #[IsGranted('edit_contracts_licenses')]
    public function editAction(License $license, Request $request): Response
    {
        return $this->renderLicenseForm($license, $request);
    }

    private function renderLicenseForm(License $license, Request $request): Response
    {
        if ($license->getId() === null) {
            $url = $this->generateUrl('contracts_licenses_create');
        } else {
            $url = $this->generateUrl('contracts_licenses_edit', ['id' => $license->getId()]);
        }

        $form = $this->createForm(LicenseEditForm::class, $license, [
            'action' => $url,
            'method' => 'POST',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->repository->saveLicense($license);
                $this->flashSuccess('action.update.success');

                return $this->redirectToRoute('contracts_licenses');
            } catch (\Exception $ex) {
                $this->handleFormUpdateException($ex, $form);
            }
        }

        return $this->render('@Contracts/license/edit.html.twig', [
            'page_setup' => new PageSetup('contracts.licenses'),
            'license' => $license,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @return FormInterface<LicenseQuery>
     */
    private function getToolbarForm(LicenseQuery $query): FormInterface
    {
        return $this->createSearchForm(LicenseToolbarForm::class, $query, [
            'action' => $this->generateUrl('contracts_licenses', [
                'page' => $query->getPage(),
            ]),
        ]);
    }
}
