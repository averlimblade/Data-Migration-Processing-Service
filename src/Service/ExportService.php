<?php

namespace App\Service;

use App\Entity\ImportRecord;
use App\Processor\RecordProcessorInterface;
use App\Repository\ImportRecordRepository;
use App\Repository\InvoiceRepository;
use Psr\Log\LoggerInterface;

final readonly class ExportService
{
    public function __construct(
        private ImportRecordRepository $importRecordRepository,
        private InvoiceRepository $invoiceRepository,
        private iterable $processors,
        private LoggerInterface $logger,
        private int $batchSize,
        private int $retryAttempts,
    ) {
    }

    public function export(string $type = 'invoice', ?int $limit = null, bool $dryRun = false): int
    {
        $processor = $this->resolveProcessor($type);
        $latestBatchId = $this->importRecordRepository->getLatestBatchId();

        if ($latestBatchId === null) {
            return 0;
        }

        $exportedCount = 0;
        $offset = 0;

        while (true) {
            $remaining = $limit === null ? null : max(0, $limit - $exportedCount);

            if ($remaining === 0) {
                break;
            }

            $records = $this->importRecordRepository->findByStatusAndBatchWithOffset(
                ImportRecord::STATUS_PROCESSED,
                $latestBatchId,
                $remaining === null ? $this->batchSize : min($this->batchSize, $remaining),
                $offset,
            );

            if ($records === []) {
                break;
            }

            foreach ($records as $record) {
                $normalized = $record->getRawData()['normalized'] ?? null;

                if (!is_array($normalized)) {
                    $this->logger->warning('Skipping processed record without normalized payload.', [
                        'record_id' => $record->getId(),
                    ]);

                    continue;
                }

                $number = (string) ($normalized['number'] ?? '');

                if ($number === '') {
                    $this->logger->warning('Skipping processed record without invoice number.', [
                        'record_id' => $record->getId(),
                    ]);

                    continue;
                }

                if ($this->invoiceRepository->existsByNumber($number)) {
                    $this->logger->info('Invoice already exists and will be skipped.', [
                        'record_id' => $record->getId(),
                        'number' => $number,
                    ]);

                    continue;
                }

                try {
                    $invoice = $this->retry(fn () => $processor->export($normalized));

                    if (!$dryRun) {
                        $this->invoiceRepository->save($invoice);
                    }

                    ++$exportedCount;
                } catch (\Throwable $exception) {
                    $this->logger->error('Export failed for processed record.', [
                        'record_id' => $record->getId(),
                        'error' => $exception->getMessage(),
                    ]);
                }
            }

            if (!$dryRun) {
                $this->invoiceRepository->flush();
            }

            $offset += count($records);
        }

        return $exportedCount;
    }

    private function resolveProcessor(string $type): RecordProcessorInterface
    {
        foreach ($this->processors as $processor) {
            if ($processor->supports($type)) {
                return $processor;
            }
        }

        throw new \InvalidArgumentException(sprintf('Processor for type "%s" is not registered.', $type));
    }

    private function retry(callable $callback): mixed
    {
        $attempt = 0;

        while (true) {
            ++$attempt;

            try {
                return $callback();
            } catch (\Throwable $exception) {
                if ($attempt >= $this->retryAttempts) {
                    throw $exception;
                }

                $this->logger->warning('Retrying export step.', [
                    'attempt' => $attempt,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
