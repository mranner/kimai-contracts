<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Form\API;

use App\Form\API\ApiFormInterface;
use KimaiPlugin\ContractsBundle\Form\LicenseEditForm;
use Symfony\Component\Form\AbstractType;

final class LicenseApiEditForm extends AbstractType implements ApiFormInterface
{
    public function getParent(): string
    {
        return LicenseEditForm::class;
    }
}
