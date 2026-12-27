<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\API;

use App\API\BaseApiController;
use App\Repository\CustomerRepository;
use App\Utils\SearchTerm;
use FOS\RestBundle\Controller\Annotations as Rest;
use FOS\RestBundle\Request\ParamFetcherInterface;
use FOS\RestBundle\View\View;
use FOS\RestBundle\View\ViewHandlerInterface;
use KimaiPlugin\ContractsBundle\Entity\Contract;
use KimaiPlugin\ContractsBundle\Form\API\ContractApiEditForm;
use KimaiPlugin\ContractsBundle\Repository\ContractRepository;
use KimaiPlugin\ContractsBundle\Repository\LicenseRepository;
use KimaiPlugin\ContractsBundle\Repository\Query\ContractQuery;
use KimaiPlugin\ContractsBundle\Service\DuplicateWarning;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/contracts')]
#[IsGranted('API')]
#[IsGranted('view_contracts')]
#[OA\Tag(name: 'Contracts')]
final class ContractController extends BaseApiController
{
    public const GROUPS = ['Default'];

    public function __construct(
        private readonly ViewHandlerInterface $viewHandler,
        private readonly ContractRepository $repository,
        private readonly DuplicateWarning $duplicateWarning
    ) {
    }

    /**
     * Fetch contracts
     */
    #[OA\Response(response: 200, description: 'Returns a collection of contracts')]
    #[Route(methods: ['GET'], path: '', name: 'get_contracts')]
    #[Rest\QueryParam(name: 'visible', requirements: '1|2|3', default: 1, strict: true, nullable: true, description: 'Visibility: 1=active, 2=inactive, 3=both (default: 1)')]
    #[Rest\QueryParam(name: 'customer', requirements: '\d+', strict: true, nullable: true, description: 'Kimai customer ID')]
    #[Rest\QueryParam(name: 'license', requirements: '\d+', strict: true, nullable: true, description: 'License ID')]
    #[Rest\QueryParam(name: 'term_months', requirements: '\d+', strict: true, nullable: true, description: 'Term in months')]
    #[Rest\QueryParam(name: 'due_until', requirements: '\d{4}-\d{2}-\d{2}', strict: true, nullable: true, description: 'Only contracts due on or before this date (YYYY-MM-DD)')]
    #[Rest\QueryParam(name: 'external_id', strict: true, nullable: true, description: 'ID in the source system')]
    #[Rest\QueryParam(name: 'term', description: 'Free search term (customer, contract, comment)', nullable: true)]
    #[Rest\QueryParam(name: 'order', requirements: 'ASC|DESC', strict: true, nullable: true, description: 'The result order. Allowed values: ASC, DESC (default: ASC)')]
    #[Rest\QueryParam(name: 'orderBy', requirements: 'customer|name|comment|start|end|price|term_months|last_invoice_date|due_date|created_at', strict: true, nullable: true, description: 'The field by which results will be ordered (default: customer)')]
    #[Rest\QueryParam(name: 'page', requirements: '\d+', strict: true, nullable: true, description: 'The page to display (default: 1). Without "page" or "size", all items are returned.')]
    #[Rest\QueryParam(name: 'size', requirements: '\d+', strict: true, nullable: true, description: 'The amount of items for each page (default: 50, max: 500)')]
    public function cgetAction(ParamFetcherInterface $paramFetcher, CustomerRepository $customerRepository, LicenseRepository $licenseRepository): Response
    {
        $query = new ContractQuery();
        $this->prepareQuery($query, $paramFetcher);

        $visible = $paramFetcher->get('visible');
        if (is_numeric($visible)) {
            $query->setVisibility((int) $visible);
        }

        $customer = $paramFetcher->get('customer');
        if (is_numeric($customer)) {
            $query->setCustomer($customerRepository->find((int) $customer));
            if ($query->getCustomer() === null) {
                return $this->viewHandler->handle(new View([], Response::HTTP_OK));
            }
        }

        $license = $paramFetcher->get('license');
        if (is_numeric($license)) {
            $query->setLicense($licenseRepository->find((int) $license));
            if ($query->getLicense() === null) {
                return $this->viewHandler->handle(new View([], Response::HTTP_OK));
            }
        }

        $termMonths = $paramFetcher->get('term_months');
        if (is_numeric($termMonths)) {
            $query->setTermMonths((int) $termMonths);
        }

        $dueUntil = $paramFetcher->get('due_until');
        if (\is_string($dueUntil) && $dueUntil !== '') {
            $date = \DateTime::createFromFormat('!Y-m-d', $dueUntil);
            if ($date !== false) {
                $query->setDueUntil($date);
            }
        }

        $externalId = $paramFetcher->get('external_id');
        if (\is_string($externalId) && $externalId !== '') {
            $query->setExternalId($externalId);
        }

        $term = $paramFetcher->get('term');
        if (\is_string($term) && $term !== '') {
            $query->setSearchTerm(new SearchTerm($term));
        }

        if ($this->isPaginatedRequest($paramFetcher)) {
            $data = $this->repository->getPagerfantaForQuery($query);
        } else {
            $data = $this->repository->getContractsForQuery($query);
        }

        return $this->renderData($data);
    }

    /**
     * Fetch a contract
     */
    #[OA\Response(response: 200, description: 'Returns one contract')]
    #[Route(methods: ['GET'], path: '/{id}', name: 'get_contract', requirements: ['id' => '\d+'])]
    public function getAction(Contract $contract): Response
    {
        return $this->renderData($contract);
    }

    /**
     * Create a contract
     */
    #[OA\Post(description: 'Creates a new contract and returns it afterwards', responses: [new OA\Response(response: 200, description: 'Returns the new contract')])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: new Model(type: ContractApiEditForm::class)))]
    #[Route(methods: ['POST'], path: '', name: 'post_contract')]
    #[IsGranted('edit_contracts')]
    public function postAction(Request $request): Response
    {
        return $this->saveFromRequest(new Contract(), $request);
    }

    /**
     * Update a contract, you can pass all or just a subset of the attributes
     */
    #[OA\Patch(description: 'Updates an existing contract and returns it afterwards', responses: [new OA\Response(response: 200, description: 'Returns the updated contract')])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: new Model(type: ContractApiEditForm::class)))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'Contract ID to update', required: true)]
    #[Route(methods: ['PATCH'], path: '/{id}', name: 'patch_contract', requirements: ['id' => '\d+'])]
    #[IsGranted('edit_contracts')]
    public function patchAction(Contract $contract, Request $request): Response
    {
        return $this->saveFromRequest($contract, $request);
    }

    /**
     * Delete a contract
     */
    #[OA\Delete(responses: [new OA\Response(response: 204, description: 'HTTP code 204 for a successful delete')])]
    #[OA\Parameter(name: 'id', in: 'path', description: 'Contract ID to delete', required: true)]
    #[Route(methods: ['DELETE'], path: '/{id}', name: 'delete_contract', requirements: ['id' => '\d+'])]
    #[IsGranted('delete_contracts')]
    public function deleteAction(Contract $contract): Response
    {
        $this->repository->deleteContract($contract);

        return $this->viewHandler->handle(new View(null, Response::HTTP_NO_CONTENT));
    }

    private function saveFromRequest(Contract $contract, Request $request): Response
    {
        $form = $this->createForm(ContractApiEditForm::class, $contract, [
            'date_format' => self::DATE_ONLY_FORMAT,
            'include_license' => $this->isGranted('view_contracts_licenses'),
        ]);

        $form->setData($contract);
        $form->submit($request->request->all(), false);

        if ($form->isValid()) {
            $warning = $this->duplicateWarning->check($contract);
            if ($warning !== null && $form->get('allowDuplicate')->getData() !== true) {
                $form->get('allowDuplicate')->addError(new FormError($warning));
            }
        }

        if (!$form->isValid()) {
            return $this->viewHandler->handle(new View($form, Response::HTTP_BAD_REQUEST));
        }

        $this->repository->saveContract($contract);

        return $this->renderData($contract);
    }

    private function renderData(mixed $data): Response
    {
        $view = new View($data, Response::HTTP_OK);
        $view->getContext()->setGroups(self::GROUPS);

        return $this->viewHandler->handle($view);
    }
}
