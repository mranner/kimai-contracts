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
use App\Export\Spreadsheet\AnnotatedObjectExporter;
use App\Export\Spreadsheet\Writer\BinaryFileResponseWriter;
use App\Export\Spreadsheet\Writer\XlsxWriter;
use App\Utils\DataTable;
use App\Utils\PageSetup;
use KimaiPlugin\ContractsBundle\Entity\Contract;
use KimaiPlugin\ContractsBundle\Form\ContractEditForm;
use KimaiPlugin\ContractsBundle\Form\Toolbar\ContractToolbarForm;
use KimaiPlugin\ContractsBundle\Repository\ContractRepository;
use KimaiPlugin\ContractsBundle\Repository\Query\ContractQuery;
use KimaiPlugin\ContractsBundle\Service\DuplicateWarning;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/contracts')]
#[IsGranted('view_contracts')]
final class ContractController extends AbstractController
{
    public function __construct(private readonly ContractRepository $repository)
    {
    }

    #[Route(path: '/', defaults: ['page' => 1], name: 'contracts', methods: ['GET'])]
    #[Route(path: '/page/{!page}', defaults: ['page' => 1], requirements: ['page' => '[1-9]\d*'], name: 'contracts_paginated', methods: ['GET'])]
    public function indexAction(int $page, Request $request): Response
    {
        $query = new ContractQuery();
        $query->setPage($page);

        $form = $this->getToolbarForm($query);
        if ($this->handleSearch($form, $request)) {
            return $this->redirectToRoute('contracts');
        }

        $table = new DataTable('contracts', $query);
        $table->setPagination($this->repository->getPagerfantaForQuery($query));
        $table->setSearchForm($form);
        $table->setPaginationRoute('contracts_paginated');
        $table->setReloadEvents('kimai.contractUpdate kimai.contractDelete');

        $table->addColumn('customer', ['class' => 'alwaysVisible']);
        $table->addColumn('name', ['class' => 'alwaysVisible', 'title' => 'contracts.contract']);
        $table->addColumn('comment', ['title' => 'contracts.comment']);
        $table->addColumn('start', ['class' => 'd-none w-min', 'title' => 'contracts.start']);
        $table->addColumn('end', ['class' => 'd-none w-min', 'title' => 'contracts.end']);
        $table->addColumn('price', ['class' => 'text-end w-min', 'title' => 'contracts.price']);
        $table->addColumn('term_months', ['class' => 'text-center w-min', 'title' => 'contracts.term_months']);
        $table->addColumn('last_invoice_date', ['class' => 'w-min', 'title' => 'contracts.last_invoice_date']);
        $table->addColumn('due_date', ['class' => 'w-min', 'title' => 'contracts.due_date']);
        $table->addColumn('invoice_by_email', ['class' => 'd-none text-center w-min', 'title' => 'contracts.invoice_by_email', 'orderBy' => false]);
        if ($this->isGranted('view_contracts_licenses')) {
            $table->addColumn('license', ['class' => 'd-none', 'title' => 'contracts.license', 'orderBy' => false]);
        }
        $table->addColumn('created_at', ['class' => 'd-none w-min', 'title' => 'created_at']);
        $table->addColumn('visible', ['class' => 'd-none text-center w-min', 'title' => 'contracts.visible', 'orderBy' => false]);
        $table->addColumn('actions', ['class' => 'actions']);

        $pageSetup = new PageSetup('contracts.title');
        $pageSetup->setActionName('contracts');
        $pageSetup->setDataTable($table);

        return $this->render('@Contracts/contract/index.html.twig', [
            'page_setup' => $pageSetup,
            'dataTable' => $table,
            'price_total' => $this->repository->sumPriceForQuery($query),
        ]);
    }

    #[Route(path: '/export', name: 'contracts_export', methods: ['GET'])]
    public function exportAction(Request $request, AnnotatedObjectExporter $exporter): Response
    {
        $query = new ContractQuery();

        $form = $this->getToolbarForm($query);
        $form->setData($query);
        $form->submit($request->query->all(), false);

        if (!$form->isValid()) {
            $query->resetByFormError($form->getErrors());
        }

        $spreadsheet = $exporter->export(Contract::class, $this->repository->getContractsForQuery($query));
        $writer = new BinaryFileResponseWriter(new XlsxWriter(), 'kimai-contracts');

        return $writer->getFileResponse($spreadsheet);
    }

    #[Route(path: '/create', name: 'contracts_create', methods: ['GET', 'POST'])]
    #[IsGranted('edit_contracts')]
    public function createAction(Request $request, DuplicateWarning $duplicateWarning): Response
    {
        return $this->renderContractForm(new Contract(), $request, $duplicateWarning);
    }

    #[Route(path: '/{id}/edit', name: 'contracts_edit', methods: ['GET', 'POST'])]
    #[IsGranted('edit_contracts')]
    public function editAction(Contract $contract, Request $request, DuplicateWarning $duplicateWarning): Response
    {
        return $this->renderContractForm($contract, $request, $duplicateWarning);
    }

    private function renderContractForm(Contract $contract, Request $request, DuplicateWarning $duplicateWarning): Response
    {
        if ($contract->getId() === null) {
            $url = $this->generateUrl('contracts_create');
        } else {
            $url = $this->generateUrl('contracts_edit', ['id' => $contract->getId()]);
        }

        $form = $this->createForm(ContractEditForm::class, $contract, [
            'action' => $url,
            'method' => 'POST',
            'include_license' => $this->isGranted('view_contracts_licenses'),
        ]);

        $form->handleRequest($request);
        $showDuplicate = false;

        if ($form->isSubmitted() && $form->isValid()) {
            $warning = $duplicateWarning->check($contract);
            if ($warning !== null && $form->get('allowDuplicate')->getData() !== true) {
                $form->get('allowDuplicate')->addError(new FormError($warning));
                $showDuplicate = true;
            } else {
                try {
                    $this->repository->saveContract($contract);
                    $this->flashSuccess('action.update.success');

                    return $this->redirectToRoute('contracts');
                } catch (\Exception $ex) {
                    $this->handleFormUpdateException($ex, $form);
                }
            }
        }

        return $this->render('@Contracts/contract/edit.html.twig', [
            'page_setup' => new PageSetup('contracts.title'),
            'contract' => $contract,
            'form' => $form->createView(),
            'show_duplicate' => $showDuplicate,
        ]);
    }

    /**
     * @return FormInterface<ContractQuery>
     */
    private function getToolbarForm(ContractQuery $query): FormInterface
    {
        return $this->createSearchForm(ContractToolbarForm::class, $query, [
            'action' => $this->generateUrl('contracts', [
                'page' => $query->getPage(),
            ]),
            'include_license' => $this->isGranted('view_contracts_licenses'),
        ]);
    }
}
