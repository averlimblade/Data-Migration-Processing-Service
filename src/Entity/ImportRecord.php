<?php

namespace App\Entity;

use App\Repository\ImportRecordRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImportRecordRepository::class)]
#[ORM\Table(name: 'import_records')]
#[ORM\Index(columns: ['status'], name: 'idx_import_records_status')]
#[ORM\Index(columns: ['batch_id'], name: 'idx_import_records_batch_id')]
class ImportRecord
{
    public const STATUS_NEW = 'new';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_PROCESSED = 'processed';
    public const STATUS_ERROR = 'error';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'json')]
    private array $rawData;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_NEW;

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column]
    private int $batchId;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(array $rawData, int $batchId)
    {
        $this->rawData = $rawData;
        $this->batchId = $batchId;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    public function replaceRawData(array $rawData): void
    {
        $this->rawData = $rawData;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getBatchId(): int
    {
        return $this->batchId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function markValidated(): void
    {
        $this->status = self::STATUS_VALIDATED;
        $this->errorMessage = null;
    }

    public function markProcessed(array $rawData): void
    {
        $this->rawData = $rawData;
        $this->status = self::STATUS_PROCESSED;
        $this->errorMessage = null;
    }

    public function markError(string $errorMessage): void
    {
        $this->status = self::STATUS_ERROR;
        $this->errorMessage = $errorMessage;
    }
}
