<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Entity;

use App\Entity\Customer;
use App\Export\Annotation as Exporter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use JMS\Serializer\Annotation as Serializer;
use KimaiPlugin\ContractsBundle\Repository\ContractRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * A recurring contract with a customer, e.g. hosting, a domain or a plugin license.
 */
#[ORM\Table(name: 'kimai2_contracts')]
#[ORM\Index(name: 'IDX_CONTRACTS_CUSTOMER', columns: ['customer_id'])]
#[ORM\Index(name: 'IDX_CONTRACTS_LICENSE', columns: ['license_id'])]
#[ORM\Index(name: 'IDX_CONTRACTS_VISIBLE', columns: ['visible'])]
#[ORM\Index(name: 'IDX_CONTRACTS_LAST_INVOICE', columns: ['last_invoice_date'])]
#[ORM\UniqueConstraint(name: 'UNIQ_CONTRACTS_EXTERNAL_ID', columns: ['external_id'])]
#[ORM\Entity(repositoryClass: ContractRepository::class)]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
#[UniqueEntity('externalId')]
#[Serializer\ExclusionPolicy('all')]
#[Exporter\Order(['id', 'customer', 'name', 'comment', 'start', 'end', 'visible', 'price', 'termMonths', 'lastInvoiceDate', 'dueDate', 'invoiceByEmail', 'license', 'externalId'])]
#[Exporter\Expose(name: 'id', label: 'id', type: 'integer', exp: 'object.getId()')]
#[Exporter\Expose(name: 'customer', label: 'customer', exp: 'object.getCustomerLabel()')]
#[Exporter\Expose(name: 'name', label: 'contracts.contract', exp: 'object.getName()')]
#[Exporter\Expose(name: 'comment', label: 'contracts.comment', exp: 'object.getComment()')]
#[Exporter\Expose(name: 'start', label: 'contracts.start', type: 'date', exp: 'object.getStart()')]
#[Exporter\Expose(name: 'end', label: 'contracts.end', type: 'date', exp: 'object.getEnd()')]
#[Exporter\Expose(name: 'visible', label: 'contracts.visible', type: 'boolean', exp: 'object.isVisible()')]
#[Exporter\Expose(name: 'price', label: 'contracts.price', type: 'float', exp: 'object.getPrice()')]
#[Exporter\Expose(name: 'termMonths', label: 'contracts.term_months', type: 'integer', exp: 'object.getTermMonths()')]
#[Exporter\Expose(name: 'lastInvoiceDate', label: 'contracts.last_invoice_date', type: 'date', exp: 'object.getLastInvoiceDate()')]
#[Exporter\Expose(name: 'dueDate', label: 'contracts.due_date', type: 'date', exp: 'object.getDueDate()')]
#[Exporter\Expose(name: 'invoiceByEmail', label: 'contracts.invoice_by_email', type: 'boolean', exp: 'object.isInvoiceByEmail()')]
#[Exporter\Expose(name: 'license', label: 'contracts.license', exp: 'object.getLicense() === null ? null : object.getLicense().getName()')]
#[Exporter\Expose(name: 'externalId', label: 'contracts.external_id', exp: 'object.getExternalId()')]
class Contract
{
    #[ORM\Column(name: 'id', type: Types::INTEGER)]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', onDelete: 'SET NULL', nullable: true)]
    private ?Customer $customer = null;

    #[ORM\Column(name: 'customer_name', type: Types::STRING, length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('customer_name')]
    private ?string $customerName = null;

    #[ORM\Column(name: 'name', type: Types::STRING, length: 150, nullable: false)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?string $name = null;

    #[ORM\Column(name: 'comment', type: Types::TEXT, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private ?string $comment = null;

    #[ORM\Column(name: 'start', type: Types::DATE_MUTABLE, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    private ?\DateTime $start = null;

    #[ORM\Column(name: 'end', type: Types::DATE_MUTABLE, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    private ?\DateTime $end = null;

    #[ORM\Column(name: 'visible', type: Types::BOOLEAN, nullable: false, options: ['default' => true])]
    #[Assert\NotNull]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    private bool $visible = true;

    #[ORM\Column(name: 'price', type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\Type('float')]
    private ?string $price = null;

    #[ORM\Column(name: 'term_months', type: Types::INTEGER, nullable: true)]
    #[Assert\Positive]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('term_months')]
    private ?int $termMonths = null;

    #[ORM\Column(name: 'last_invoice_date', type: Types::DATE_MUTABLE, nullable: true)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('last_invoice_date')]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    private ?\DateTime $lastInvoiceDate = null;

    #[ORM\Column(name: 'invoice_by_email', type: Types::BOOLEAN, nullable: false, options: ['default' => false])]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('invoice_by_email')]
    private bool $invoiceByEmail = false;

    #[ORM\ManyToOne(targetEntity: License::class)]
    #[ORM\JoinColumn(name: 'license_id', onDelete: 'SET NULL', nullable: true)]
    private ?License $license = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $createdAt = null;

    #[ORM\Column(name: 'external_id', type: Types::STRING, length: 64, nullable: true)]
    #[Assert\Length(max: 64)]
    #[Serializer\Expose]
    #[Serializer\Groups(['Default'])]
    #[Serializer\SerializedName('external_id')]
    private ?string $externalId = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    #[Assert\Callback]
    public function validateCustomer(ExecutionContextInterface $context): void
    {
        if ($this->customer === null && ($this->customerName === null || trim($this->customerName) === '')) {
            $context->buildViolation('contracts.customer_required')
                ->atPath('customerName')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): void
    {
        $this->customer = $customer;
    }

    #[Serializer\VirtualProperty]
    #[Serializer\SerializedName('customer')]
    #[Serializer\Groups(['Default'])]
    public function getCustomerId(): ?int
    {
        return $this->customer?->getId();
    }

    public function getCustomerName(): ?string
    {
        return $this->customerName;
    }

    public function setCustomerName(?string $customerName): void
    {
        $customerName = $customerName !== null ? trim($customerName) : null;
        $this->customerName = $customerName === '' ? null : $customerName;
    }

    /**
     * The customer as shown in lists: the text, otherwise the name of the Kimai customer.
     */
    #[Serializer\VirtualProperty]
    #[Serializer\SerializedName('customer_label')]
    #[Serializer\Groups(['Default'])]
    public function getCustomerLabel(): ?string
    {
        return $this->customerName ?? $this->customer?->getName();
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name !== null ? trim($name) : null;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getStart(): ?\DateTime
    {
        return $this->start;
    }

    public function setStart(?\DateTime $start): void
    {
        $this->start = $start;
    }

    public function getEnd(): ?\DateTime
    {
        return $this->end;
    }

    public function setEnd(?\DateTime $end): void
    {
        $this->end = $end;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): void
    {
        $this->visible = $visible;
    }

    public function getPrice(): ?float
    {
        return $this->price !== null ? (float) $this->price : null;
    }

    public function setPrice(?float $price): void
    {
        $this->price = $price !== null ? number_format($price, 2, '.', '') : null;
    }

    public function getTermMonths(): ?int
    {
        return $this->termMonths;
    }

    public function setTermMonths(?int $termMonths): void
    {
        $this->termMonths = $termMonths;
    }

    public function getLastInvoiceDate(): ?\DateTime
    {
        return $this->lastInvoiceDate;
    }

    public function setLastInvoiceDate(?\DateTime $lastInvoiceDate): void
    {
        $this->lastInvoiceDate = $lastInvoiceDate;
    }

    /**
     * Last invoice plus term, calculated like MySQL DATE_ADD(): the day is capped at the end of the month.
     */
    #[Serializer\VirtualProperty]
    #[Serializer\SerializedName('due_date')]
    #[Serializer\Groups(['Default'])]
    #[Serializer\Type("DateTime<'Y-m-d'>")]
    public function getDueDate(): ?\DateTime
    {
        if ($this->lastInvoiceDate === null || $this->termMonths === null) {
            return null;
        }

        $months = (int) $this->lastInvoiceDate->format('Y') * 12 + (int) $this->lastInvoiceDate->format('n') - 1 + $this->termMonths;
        $year = intdiv($months, 12);
        $month = $months % 12 + 1;
        $due = new \DateTime(\sprintf('%04d-%02d-01', $year, $month), $this->lastInvoiceDate->getTimezone());
        $day = min((int) $this->lastInvoiceDate->format('j'), (int) $due->format('t'));
        $due->setDate($year, $month, $day);

        return $due;
    }

    public function isInvoiceByEmail(): bool
    {
        return $this->invoiceByEmail;
    }

    public function setInvoiceByEmail(bool $invoiceByEmail): void
    {
        $this->invoiceByEmail = $invoiceByEmail;
    }

    public function getLicense(): ?License
    {
        return $this->license;
    }

    public function setLicense(?License $license): void
    {
        $this->license = $license;
    }

    #[Serializer\VirtualProperty]
    #[Serializer\SerializedName('license')]
    #[Serializer\Groups(['Default'])]
    public function getLicenseId(): ?int
    {
        return $this->license?->getId();
    }

    /**
     * Kimai stores date-times in UTC, this returns it in the timezone of the current user.
     */
    #[Serializer\VirtualProperty]
    #[Serializer\SerializedName('created_at')]
    #[Serializer\Groups(['Default'])]
    #[Serializer\Type("DateTime<'Y-m-d\\TH:i:s'>")]
    public function getCreatedAt(): ?\DateTime
    {
        $this->createdAt?->setTimezone(new \DateTimeZone(date_default_timezone_get()));

        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTime $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function setExternalId(?string $externalId): void
    {
        $externalId = $externalId !== null ? trim($externalId) : null;
        $this->externalId = $externalId === '' ? null : $externalId;
    }
}
