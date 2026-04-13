<?php

namespace App\Processor;

use App\DTO\InvoiceData;
use App\Entity\Invoice;

interface RecordProcessorInterface
{
    public function supports(string $type): bool;

    public function transform(array $source): InvoiceData;

    public function export(array $normalized): Invoice;
}
