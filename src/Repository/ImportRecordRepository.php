<?php

namespace App\Repository;

use App\Entity\ImportRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ImportRecordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportRecord::class);
    }

    public function save(ImportRecord $record, bool $flush = false): void
    {
        $this->getEntityManager()->persist($record);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function getNextBatchId(): int
    {
        $max = $this->createQueryBuilder('record')
            ->select('MAX(record.batchId)')
            ->getQuery()
            ->getSingleScalarResult();

        return ((int) $max) + 1;
    }

    public function getLatestBatchId(): ?int
    {
        $max = $this->createQueryBuilder('record')
            ->select('MAX(record.batchId)')
            ->getQuery()
            ->getSingleScalarResult();

        return $max === null ? null : (int) $max;
    }

    public function findByStatus(string $status, int $limit): array
    {
        return $this->createQueryBuilder('record')
            ->andWhere('record.status = :status')
            ->setParameter('status', $status)
            ->orderBy('record.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByStatusWithOffset(string $status, int $limit, int $offset): array
    {
        return $this->createQueryBuilder('record')
            ->andWhere('record.status = :status')
            ->setParameter('status', $status)
            ->orderBy('record.id', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByStatusAndBatchWithOffset(string $status, int $batchId, int $limit, int $offset): array
    {
        return $this->createQueryBuilder('record')
            ->andWhere('record.status = :status')
            ->andWhere('record.batchId = :batchId')
            ->setParameter('status', $status)
            ->setParameter('batchId', $batchId)
            ->orderBy('record.id', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('record')
            ->select('COUNT(record.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function clearTable(): int
    {
        $connection = $this->getEntityManager()->getConnection();
        $deleted = $this->countAll();
        $connection->executeStatement('TRUNCATE TABLE import_records');

        return $deleted;
    }
}
