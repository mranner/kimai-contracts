<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Repository\Query;

use App\Repository\Query\BaseQuery;

class LicenseQuery extends BaseQuery
{
    /**
     * Label => field, as used by the toolbar and the repository.
     */
    public const ORDER_ALLOWED = [
        'name' => 'name',
        'contracts.vendor' => 'vendor',
        'contracts.purchase_price' => 'purchase_price',
        'contracts.term_months' => 'term_months',
        'contracts.renewal_date' => 'renewal_date',
    ];

    public function __construct()
    {
        $this->setDefaults([
            'orderBy' => 'name',
        ]);
    }
}
