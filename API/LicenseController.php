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
use App\Utils\SearchTerm;
use FOS\RestBundle\Controller\Annotations as Rest;
use FOS\RestBundle\Request\ParamFetcherInterface;
use FOS\RestBundle\View\View;
use FOS\RestBundle\View\ViewHandlerInterface;
use KimaiPlugin\ContractsBundle\Entity\License;
use KimaiPlugin\ContractsBundle\Form\API\LicenseApiEditForm;
use KimaiPlugin\ContractsBundle\Repository\LicenseRepository;
use KimaiPlugin\ContractsBundle\Repository\Query\LicenseQuery;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/contracts/licenses')]
#[IsGranted('API')]
#[IsGranted('view_contracts_licenses')]
#[OA\Tag(name: 'Contracts')]
final class LicenseController extends BaseApiController
{
    public const GROUPS = ['Default'];

    public function __construct(
        private readonly ViewHandlerInterface $viewHandler,
        private readonly LicenseRepository $repository
    ) {
    }

    /**
     * Fetch licenses
     */
    #[OA\Response(response: 200, description: 'Returns a collection of licenses')]
    #[Route(methods: ['GET'], path: '', name: 'get_contracts_licenses')]
    #[Rest\QueryParam(name: 'term', description: 'Free search term (name, vendor)', nullable: true)]
    #[Rest\QueryParam(name: 'order', requirements: 'ASC|DESC', strict: true, nullable: true, description: 'The result order. Allowed values: ASC, DESC (default: ASC)')]
    #[Rest\QueryParam(name: 'orderBy', requirements: 'name|vendor|purchase_price|term_months|renewal_date', strict: true, nullable: true, description: 'The field by which results will be ordered (default: name)')]
    #[Rest\QueryParam(name: 'page', requirements: '\d+', strict: true, nullable: true, description: 'The page to display (default: 1). Without "page" or "size", all items are returned.')]
    #[Rest\QueryParam(name: 'size', requirements: '\d+', strict: true, nullable: true, description: 'The amount of items for each page (default: 50, max: 500)')]
    public function cgetAction(ParamFetcherInterface $paramFetcher): Response
    {
        $query = new LicenseQuery();
        $this->prepareQuery($query, $paramFetcher);

        $term = $paramFetcher->get('term');
        if (\is_string($term) && $term !== '') {
            $query->setSearchTerm(new SearchTerm($term));
        }

        if ($this->isPaginatedRequest($paramFetcher)) {
            $data = $this->repository->getPagerfantaForQuery($query);
        } else {
            $data = $this->repository->getLicensesForQuery($query);
        }

        return $this->renderData($data);
    }

    /**
     * Fetch a license
     */
    #[OA\Response(response: 200, description: 'Returns one license')]
    #[Route(methods: ['GET'], path: '/{id}', name: 'get_contracts_license', requirements: ['id' => '\d+'])]
    public function getAction(License $license): Response
    {
        return $this->renderData($license);
    }

    /**
     * Create a license
     */
    #[OA\Post(description: 'Creates a new license and returns it afterwards', responses: [new OA\Response(response: 200, description: 'Returns the new license')])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: new Model(type: LicenseApiEditForm::class)))]
    #[Route(methods: ['POST'], path: '', name: 'post_contracts_license')]
    #[IsGranted('edit_contracts_licenses')]
    public function postAction(Request $request): Response
    {
        return $this->saveFromRequest(new License(), $request);
    }

    /**
     * Update a license, you can pass all or just a subset of the attributes
     */
    #[OA\Patch(description: 'Updates an existing license and returns it afterwards', responses: [new OA\Response(response: 200, description: 'Returns the updated license')])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: new Model(type: LicenseApiEditForm::class)))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'License ID to update', required: true)]
    #[Route(methods: ['PATCH'], path: '/{id}', name: 'patch_contracts_license', requirements: ['id' => '\d+'])]
    #[IsGranted('edit_contracts_licenses')]
    public function patchAction(License $license, Request $request): Response
    {
        return $this->saveFromRequest($license, $request);
    }

    /**
     * Delete a license, its contracts stay and lose the reference
     */
    #[OA\Delete(responses: [new OA\Response(response: 204, description: 'HTTP code 204 for a successful delete')])]
    #[OA\Parameter(name: 'id', in: 'path', description: 'License ID to delete', required: true)]
    #[Route(methods: ['DELETE'], path: '/{id}', name: 'delete_contracts_license', requirements: ['id' => '\d+'])]
    #[IsGranted('delete_contracts_licenses')]
    public function deleteAction(License $license): Response
    {
        $this->repository->deleteLicense($license);

        return $this->viewHandler->handle(new View(null, Response::HTTP_NO_CONTENT));
    }

    private function saveFromRequest(License $license, Request $request): Response
    {
        $form = $this->createForm(LicenseApiEditForm::class, $license, [
            'date_format' => self::DATE_ONLY_FORMAT,
        ]);

        $form->setData($license);
        $form->submit($request->request->all(), false);

        if (!$form->isValid()) {
            return $this->viewHandler->handle(new View($form, Response::HTTP_BAD_REQUEST));
        }

        $this->repository->saveLicense($license);

        return $this->renderData($license);
    }

    private function renderData(mixed $data): Response
    {
        $view = new View($data, Response::HTTP_OK);
        $view->getContext()->setGroups(self::GROUPS);

        return $this->viewHandler->handle($view);
    }
}
