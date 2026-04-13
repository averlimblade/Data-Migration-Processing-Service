<?php

namespace App\Service;

use App\Entity\ImportRecord;
use App\Repository\ImportRecordRepository;
use Psr\Log\LoggerInterface;

final readonly class ValidationService
{
    public function __construct(
        private ImportRecordRepository $importRecordRepository,
        private LoggerInterface $logger,
        private int $batchSize,
    ) {
    }

    public function validateSource(array $source): array
    {
        $errors = [];
        $requiredFields = ['number', 'customer_name', 'invoice_date', 'items'];

        foreach ($requiredFields as $field) {
            if (!isset($source[$field]) || trim((string) $source[$field]) === '') {
                $errors[] = sprintf('Field "%s" is required.', $field);
            }
        }

        if (($source['invoice_date'] ?? '') !== '') {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $source['invoice_date']);
            $dateErrors = \DateTimeImmutable::getLastErrors();

            if (
                $date === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                $errors[] = 'Invoice date must use the Y-m-d format.';
            }
        }

        if (($source['items'] ?? '') !== '') {
            $items = array_filter(array_map('trim', explode('|', (string) $source['items'])), static fn (string $item): bool => $item !== '');

            if ($items === []) {
                $errors[] = 'At least one amount is required.';
            }

            foreach ($items as $item) {
                if (!is_numeric($item)) {
                    $errors[] = sprintf('Amount "%s" must be numeric.', $item);
                    continue;
                }

                if ((float) $item < 0) {
                    $errors[] = sprintf('Amount "%s" cannot be negative.', $item);
                }
            }
        }

        return array_values(array_unique($errors));
    }

    public function process(?int $limit = null): int
    {
        $processedCount = 0;

        while (true) {
            $remaining = $limit === null ? null : max(0, $limit - $processedCount);

            if ($remaining === 0) {
                break;
            }

            $records = $this->importRecordRepository->findByStatus(
                ImportRecord::STATUS_NEW,
                $remaining === null ? $this->batchSize : min($this->batchSize, $remaining),
            );

            if ($records === []) {
                break;
            }

            foreach ($records as $record) {
                $source = $record->getRawData()['source'] ?? [];
                $errors = $this->validateSource(is_array($source) ? $source : []);

                if ($errors !== []) {
                    $record->markError(implode(' ', $errors));
                    $this->logger->warning('Import record validation failed.', [
                        'record_id' => $record->getId(),
                        'errors' => $errors,
                    ]);
                } else {
                    $record->markValidated();
                }

                ++$processedCount;
            }

            $this->importRecordRepository->flush();
        }

        return $processedCount;
    }
}
