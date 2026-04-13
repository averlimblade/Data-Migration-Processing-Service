<?php

namespace App\Processor;

use App\DTO\InvoiceData;
use App\Entity\Invoice;
use App\Exception\ProcessingException;

final class InvoiceProcessor implements RecordProcessorInterface
{
    public function supports(string $type): bool
    {
        return $type === 'invoice';
    }

    public function transform(array $source): InvoiceData
    {
        $items = array_map('trim', explode('|', (string) ($source['items'] ?? '')));
        $amounts = [];

        foreach ($items as $item) {
            if ($item === '') {
                continue;
            }

            if (!is_numeric($item)) {
                throw new ProcessingException(sprintf('Invalid amount value "%s".', $item));
            }

            $amounts[] = (float) $item;
        }

        if ($amounts === []) {
            throw new ProcessingException('At least one amount is required.');
        }

        try {
            $createdAt = new \DateTimeImmutable((string) $source['invoice_date']);
        } catch (\Throwable $exception) {
            throw new ProcessingException('Invoice date cannot be normalized.', 0, $exception);
        }

        return new InvoiceData(
            trim((string) $source['number']),
            trim((string) $source['customer_name']),
            number_format(array_sum($amounts), 2, '.', ''),
            $createdAt->setTime(0, 0),
        );
    }

    public function export(array $normalized): Invoice
    {
        if (!isset($normalized['number'], $normalized['customer_name'], $normalized['total_amount'], $normalized['created_at'])) {
            throw new ProcessingException('Normalized payload is incomplete.');
        }

        return new Invoice(
            (string) $normalized['number'],
            (string) $normalized['customer_name'],
            number_format((float) $normalized['total_amount'], 2, '.', ''),
            new \DateTimeImmutable((string) $normalized['created_at']),
        );
    }
}
