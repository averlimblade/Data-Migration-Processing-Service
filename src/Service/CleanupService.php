<?php

namespace App\Service;

use App\Repository\ImportRecordRepository;

final readonly class CleanupService
{
    public function __construct(
        private ImportRecordRepository $importRecordRepository,
    ) {
    }

    public function cleanup(): int
    {
        return $this->importRecordRepository->clearTable();
    }
}
