<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use JMS\Serializer\Annotation as Serializer;
use KimaiPlugin\ContractsBundle\Repository\LicenseRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A purchased license, which can cover many contracts.
 */
#[ORM\Table(name: 'kimai2_contracts_licenses')]
#[ORM\Entity(repositoryClass: LicenseRepository::class)]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
#[Serializer\ExclusionPolicy('all')]
class License
{
    #[ORM\Column(name: 'id', type: Types::INTEGER)]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: Types::STRING, length: 150, nullable: false)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?string $name = null;

    #[ORM\Column(name: 'vendor', type: Types::STRING, length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?string $vendor = null;

    #[ORM\Column(name: 'purchase_price', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('purchase_price')]
    #[Serializer\Type('float')]
    private ?string $purchasePrice = null;

    #[ORM\Column(name: 'currency', type: Types::STRING, length: 3, nullable: false)]
    #[Assert\NotBlank]
    #[Assert\Currency]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?string $currency = 'EUR';

    #[ORM\Column(name: 'term_months', type: Types::INTEGER, nullable: true)]
    #[Assert\Positive]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('term_months')]
    private ?int $termMonths = null;

    #[ORM\Column(name: 'renewal_date', type: Types::DATE_MUTABLE, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('renewal_date')]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    private ?\DateTime $renewalDate = null;

    #[ORM\Column(name: 'cancelled_date', type: Types::DATE_MUTABLE, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('cancelled_date')]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    private ?\DateTime $cancelledDate = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name !== null ? trim($name) : null;
    }

    public function getVendor(): ?string
    {
        return $this->vendor;
    }

    public function setVendor(?string $vendor): void
    {
        $this->vendor = $vendor;
    }

    public function getPurchasePrice(): ?float
    {
        return $this->purchasePrice !== null ? (float) $this->purchasePrice : null;
    }

    public function setPurchasePrice(?float $purchasePrice): void
    {
        $this->purchasePrice = $purchasePrice !== null ? number_format($purchasePrice, 2, '.', '') : null;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): void
    {
        $this->currency = $currency;
    }

    public function getTermMonths(): ?int
    {
        return $this->termMonths;
    }

    public function setTermMonths(?int $termMonths): void
    {
        $this->termMonths = $termMonths;
    }

    public function getRenewalDate(): ?\DateTime
    {
        return $this->renewalDate;
    }

    public function setRenewalDate(?\DateTime $renewalDate): void
    {
        $this->renewalDate = $renewalDate;
    }

    public function getCancelledDate(): ?\DateTime
    {
        return $this->cancelledDate;
    }

    public function setCancelledDate(?\DateTime $cancelledDate): void
    {
        $this->cancelledDate = $cancelledDate;
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
