<?php

namespace App\Service;

use App\DTO\ImportSummary;
use App\Entity\ImportRecord;
use App\Exception\CsvImportException;
use App\Repository\ImportRecordRepository;

final readonly class CsvImportService
{
    public function __construct(
        private ImportRecordRepository $importRecordRepository,
    ) {
    }

    public function import(string $filePath, ?int $limit = null, bool $dryRun = false): ImportSummary
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new CsvImportException(sprintf('CSV file "%s" is not readable.', $filePath));
        }

        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new CsvImportException(sprintf('Unable to open "%s".', $filePath));
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '\\');

            if (!is_array($header)) {
                throw new CsvImportException('CSV header row is missing.');
            }

            $expected = ['number', 'customer_name', 'invoice_date', 'items'];
            $normalizedHeader = array_map(static fn ($column): string => trim((string) $column), $header);

            if ($normalizedHeader !== $expected) {
                throw new CsvImportException(sprintf(
                    'Unexpected CSV header. Expected: %s.',
                    implode(', ', $expected),
                ));
            }

            $batchId = $this->importRecordRepository->getNextBatchId();
            $processedRows = 0;
            $importedCount = 0;
            $skippedCount = 0;

            while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
                if ($row === [null] || $row === []) {
                    continue;
                }

                if ($limit !== null && $processedRows >= $limit) {
                    break;
                }

                if (count($row) !== count($normalizedHeader)) {
                    throw new CsvImportException(sprintf('Malformed CSV row detected at line %d.', $processedRows + 2));
                }

                $source = array_combine($normalizedHeader, array_map(static fn ($value): string => trim((string) $value), $row));

                if ($source === false) {
                    throw new CsvImportException('CSV row cannot be mapped to the header.');
                }

                if ($dryRun) {
                    ++$processedRows;
                    ++$skippedCount;

                    continue;
                }

                $record = new ImportRecord([
                    'source' => $source,
                    'normalized' => null,
                ], $batchId);

                $this->importRecordRepository->save($record);
                ++$processedRows;
                ++$importedCount;
            }

            if (!$dryRun) {
                $this->importRecordRepository->flush();
            }

            return new ImportSummary(
                $batchId,
                $dryRun ? 0 : $importedCount,
                $dryRun ? $skippedCount : 0,
                $dryRun,
            );
        } finally {
            fclose($handle);
        }
    }
}
