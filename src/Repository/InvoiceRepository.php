<?php

namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function save(Invoice $invoice, bool $flush = false): void
    {
        $this->getEntityManager()->persist($invoice);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function existsByNumber(string $number): bool
    {
        return null !== $this->findOneBy(['number' => $number]);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
