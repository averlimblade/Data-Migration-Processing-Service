<?php

namespace App\DTO;

final readonly class InvoiceData
{
    public function __construct(
        public string $number,
        public string $customerName,
        public string $totalAmount,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'customer_name' => $this->customerName,
            'total_amount' => $this->totalAmount,
            'created_at' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
