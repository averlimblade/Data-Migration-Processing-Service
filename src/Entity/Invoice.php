<?php

namespace App\Entity;

use App\Repository\InvoiceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InvoiceRepository::class)]
#[ORM\Table(name: 'invoices')]
#[ORM\UniqueConstraint(name: 'uniq_invoices_number', columns: ['number'])]
class Invoice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $number;

    #[ORM\Column(length: 255)]
    private string $customerName;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $totalAmount;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $number, string $customerName, string $totalAmount, \DateTimeImmutable $createdAt)
    {
        $this->number = $number;
        $this->customerName = $customerName;
        $this->totalAmount = $totalAmount;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getTotalAmount(): string
    {
        return $this->totalAmount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
