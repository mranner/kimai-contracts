<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Repository;

use App\Repository\Paginator\QueryBuilderPaginator;
use App\Repository\Search\SearchConfiguration;
use App\Repository\Search\SearchHelper;
use App\Utils\Pagination;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use KimaiPlugin\ContractsBundle\Entity\License;
use KimaiPlugin\ContractsBundle\Repository\Query\LicenseQuery;

/**
 * @extends EntityRepository<License>
 */
class LicenseRepository extends EntityRepository
{
    private const ORDER_FIELDS = [
        'name' => 'l.name',
        'vendor' => 'l.vendor',
        'purchase_price' => 'l.purchasePrice',
        'term_months' => 'l.termMonths',
        'renewal_date' => 'l.renewalDate',
    ];

    public function saveLicense(License $license): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($license);
        $entityManager->flush();
    }

    public function deleteLicense(License $license): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($license);
        $entityManager->flush();
    }

    /**
     * @return Pagination<License>
     */
    public function getPagerfantaForQuery(LicenseQuery $query): Pagination
    {
        $qb = $this->getQueryBuilderForQuery($query);

        return new Pagination(new QueryBuilderPaginator($qb, $this->countLicensesForQuery($query)), $query);
    }

    /**
     * @return array<License>
     */
    public function getLicensesForQuery(LicenseQuery $query): array
    {
        return $this->getQueryBuilderForQuery($query)->getQuery()->getResult();
    }

    /**
     * @return int<0, max>
     */
    public function countLicensesForQuery(LicenseQuery $query): int
    {
        $qb = $this->getQueryBuilderForQuery($query);
        $qb
            ->resetDQLPart('orderBy')
            ->select($qb->expr()->countDistinct('l.id'))
        ;

        return max(0, (int) $qb->getQuery()->getSingleScalarResult());
    }

    private function getQueryBuilderForQuery(LicenseQuery $query): QueryBuilder
    {
        $qb = $this->createQueryBuilder('l');

        $helper = new SearchHelper(new SearchConfiguration(['l.name', 'l.vendor']));
        $helper->addSearchTerm($qb, $query);

        foreach ($query->getOrderGroups() as $orderBy => $order) {
            $qb->addOrderBy(self::ORDER_FIELDS[$orderBy] ?? 'l.name', $order);
        }
        $qb->addOrderBy('l.name', 'ASC');

        return $qb;
    }
}
