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
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use KimaiPlugin\ContractsBundle\Entity\Contract;
use KimaiPlugin\ContractsBundle\Repository\Query\ContractQuery;

/**
 * @extends EntityRepository<Contract>
 */
class ContractRepository extends EntityRepository
{
    private const DUE_DATE = "DATE_ADD(c.lastInvoiceDate, c.termMonths, 'MONTH')";

    private const ORDER_FIELDS = [
        'customer' => 'customerLabel',
        'name' => 'c.name',
        'comment' => 'c.comment',
        'start' => 'c.start',
        'end' => 'c.end',
        'price' => 'c.price',
        'term_months' => 'c.termMonths',
        'last_invoice_date' => 'c.lastInvoiceDate',
        'due_date' => 'dueDate',
        'created_at' => 'c.createdAt',
    ];

    public function saveContract(Contract $contract): void
    {
        // keeps the name if the Kimai customer is deleted later
        if ($contract->getCustomerName() === null && $contract->getCustomer() !== null) {
            $contract->setCustomerName($contract->getCustomer()->getName());
        }

        $entityManager = $this->getEntityManager();
        $entityManager->persist($contract);
        $entityManager->flush();
    }

    public function deleteContract(Contract $contract): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($contract);
        $entityManager->flush();
    }

    /**
     * Other contracts with the same customer, name and comment (trimmed, case-insensitive), if the contract is new or one of them changed.
     *
     * @return array<Contract>
     */
    public function findDuplicates(Contract $contract): array
    {
        $normalize = fn (?string $value): string => mb_strtolower(trim((string) $value));

        // editing other fields of an existing duplicate needs no confirmation
        if ($contract->getId() !== null) {
            $original = $this->getEntityManager()->getUnitOfWork()->getOriginalEntityData($contract);
            $originalCustomer = $original['customerName'] ?? ($original['customer'] ?? null)?->getName();
            if ($normalize($original['name'] ?? null) === $normalize($contract->getName())
                && $normalize($original['comment'] ?? null) === $normalize($contract->getComment())
                && $normalize($originalCustomer) === $normalize($contract->getCustomerLabel())) {
                return [];
            }
        }

        $qb = $this->createQueryBuilder('c');
        $qb
            ->leftJoin('c.customer', 'cu')
            ->andWhere($qb->expr()->eq("LOWER(TRIM(COALESCE(c.customerName, cu.name, '')))", ':customer'))
            ->andWhere($qb->expr()->eq('LOWER(TRIM(c.name))', ':name'))
            ->andWhere($qb->expr()->eq("LOWER(TRIM(COALESCE(c.comment, '')))", ':comment'))
            ->setParameter('customer', $normalize($contract->getCustomerLabel()))
            ->setParameter('name', $normalize($contract->getName()))
            ->setParameter('comment', $normalize($contract->getComment()))
        ;

        if ($contract->getId() !== null) {
            $qb->andWhere($qb->expr()->neq('c.id', ':id'))->setParameter('id', $contract->getId());
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Pagination<Contract>
     */
    public function getPagerfantaForQuery(ContractQuery $query): Pagination
    {
        $qb = $this->getQueryBuilderForQuery($query);

        return new Pagination(new QueryBuilderPaginator($qb, $this->countContractsForQuery($query)), $query);
    }

    /**
     * @return array<Contract>
     */
    public function getContractsForQuery(ContractQuery $query): array
    {
        return $this->getQueryBuilderForQuery($query)->getQuery()->getResult();
    }

    /**
     * @return int<0, max>
     */
    public function countContractsForQuery(ContractQuery $query): int
    {
        $qb = $this->getQueryBuilderForQuery($query);
        $qb
            ->resetDQLPart('select')
            ->resetDQLPart('orderBy')
            ->select($qb->expr()->countDistinct('c.id'))
        ;

        return max(0, (int) $qb->getQuery()->getSingleScalarResult());
    }

    public function sumPriceForQuery(ContractQuery $query): float
    {
        $qb = $this->getQueryBuilderForQuery($query);
        $qb
            ->resetDQLPart('select')
            ->resetDQLPart('orderBy')
            ->select('SUM(c.price)')
        ;

        return (float) $qb->getQuery()->getSingleScalarResult();
    }

    private function getQueryBuilderForQuery(ContractQuery $query): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c');
        $qb
            ->select('c', 'cu', 'l')
            ->addSelect('COALESCE(c.customerName, cu.name) AS HIDDEN customerLabel')
            ->addSelect(self::DUE_DATE . ' AS HIDDEN dueDate')
            ->leftJoin('c.customer', 'cu')
            ->leftJoin('c.license', 'l')
        ;

        if ($query->isShowVisible()) {
            $qb->andWhere($qb->expr()->eq('c.visible', ':visible'))->setParameter('visible', true, ParameterType::BOOLEAN);
        } elseif ($query->isShowHidden()) {
            $qb->andWhere($qb->expr()->eq('c.visible', ':visible'))->setParameter('visible', false, ParameterType::BOOLEAN);
        }

        if ($query->getCustomer() !== null) {
            $qb->andWhere($qb->expr()->eq('c.customer', ':customer'))->setParameter('customer', $query->getCustomer());
        }

        if ($query->getLicense() !== null) {
            $qb->andWhere($qb->expr()->eq('c.license', ':license'))->setParameter('license', $query->getLicense());
        }

        if ($query->getTermMonths() !== null) {
            $qb->andWhere($qb->expr()->eq('c.termMonths', ':termMonths'))->setParameter('termMonths', $query->getTermMonths());
        }

        if ($query->getExternalId() !== null) {
            $qb->andWhere($qb->expr()->eq('c.externalId', ':externalId'))->setParameter('externalId', $query->getExternalId());
        }

        if ($query->getDueUntil() !== null) {
            $qb->andWhere($qb->expr()->lte(self::DUE_DATE, ':dueUntil'))->setParameter('dueUntil', $query->getDueUntil()->format('Y-m-d'));
        }

        if ($query->getDue() !== null) {
            $dueBefore = match ($query->getDue()) {
                ContractQuery::DUE_THIS_MONTH => new \DateTimeImmutable('first day of next month'),
                ContractQuery::DUE_NEXT_MONTH => new \DateTimeImmutable('first day of +2 months'),
                default => new \DateTimeImmutable('today'),
            };
            // contracts without a last invoice have no due date, but are open if they have a price
            $qb->andWhere($qb->expr()->orX(
                $qb->expr()->lt(self::DUE_DATE, ':dueBefore'),
                $qb->expr()->andX($qb->expr()->isNull('c.lastInvoiceDate'), $qb->expr()->gt('c.price', 0))
            ))->setParameter('dueBefore', $dueBefore->format('Y-m-d'));
            $qb->addOrderBy('dueDate', 'ASC');
        }

        $helper = new SearchHelper(new SearchConfiguration(['c.name', 'c.comment', 'c.customerName', 'cu.name']));
        $helper->addSearchTerm($qb, $query);

        foreach ($query->getOrderGroups() as $orderBy => $order) {
            $qb->addOrderBy(self::ORDER_FIELDS[$orderBy] ?? 'c.name', $order);
        }
        $qb->addOrderBy('c.name', 'ASC');

        return $qb;
    }
}
