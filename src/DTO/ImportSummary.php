<?php

namespace App\DTO;

final readonly class ImportSummary
{
    public function __construct(
        public int $batchId,
        public int $importedCount,
        public int $skippedCount,
        public bool $dryRun,
    ) {
    }
}
