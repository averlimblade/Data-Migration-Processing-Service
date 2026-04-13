<?php

namespace App\Service;

use App\Entity\ImportRecord;
use App\Processor\RecordProcessorInterface;
use App\Repository\ImportRecordRepository;
use Psr\Log\LoggerInterface;

final readonly class TransformService
{
    public function __construct(
        private ImportRecordRepository $importRecordRepository,
        private iterable $processors,
        private LoggerInterface $logger,
        private int $batchSize,
        private int $retryAttempts,
    ) {
    }

    public function process(string $type = 'invoice', ?int $limit = null): int
    {
        $processor = $this->resolveProcessor($type);
        $processedCount = 0;

        while (true) {
            $remaining = $limit === null ? null : max(0, $limit - $processedCount);

            if ($remaining === 0) {
                break;
            }

            $records = $this->importRecordRepository->findByStatus(
                ImportRecord::STATUS_VALIDATED,
                $remaining === null ? $this->batchSize : min($this->batchSize, $remaining),
            );

            if ($records === []) {
                break;
            }

            foreach ($records as $record) {
                $source = $record->getRawData()['source'] ?? [];

                try {
                    $invoiceData = $this->retry(fn () => $processor->transform(is_array($source) ? $source : []));
                    $payload = $record->getRawData();
                    $payload['normalized'] = $invoiceData->toArray();
                    $record->markProcessed($payload);
                } catch (\Throwable $exception) {
                    $record->markError($exception->getMessage());
                    $this->logger->error('Import record transformation failed.', [
                        'record_id' => $record->getId(),
                        'error' => $exception->getMessage(),
                    ]);
                }

                ++$processedCount;
            }

            $this->importRecordRepository->flush();
        }

        return $processedCount;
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

        beginning:
        ++$attempt;

        try {
            return $callback();
        } catch (\Throwable $exception) {
            if ($attempt >= $this->retryAttempts) {
                throw $exception;
            }

            $this->logger->warning('Retrying transformation step.', [
                'attempt' => $attempt,
                'error' => $exception->getMessage(),
            ]);

            goto beginning;
        }
    }
}
