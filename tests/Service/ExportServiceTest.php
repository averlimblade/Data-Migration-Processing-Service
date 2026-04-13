<?php

namespace App\Tests\Service;

use App\Entity\ImportRecord;
use App\Entity\Invoice;
use App\Processor\InvoiceProcessor;
use App\Repository\ImportRecordRepository;
use App\Repository\InvoiceRepository;
use App\Service\ExportService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ExportServiceTest extends TestCase
{
    public function testExportCreatesInvoiceRows(): void
    {
        $savedInvoices = [];
        $flushed = false;

        $record = new ImportRecord([
            'source' => [
                'number' => 'INV-5001',
                'customer_name' => 'Blue Ocean',
                'invoice_date' => '2026-01-20',
                'items' => '50.00|70.00',
            ],
            'normalized' => [
                'number' => 'INV-5001',
                'customer_name' => 'Blue Ocean',
                'total_amount' => '120.00',
                'created_at' => '2026-01-20T00:00:00+00:00',
            ],
        ], 1);
        $record->markProcessed($record->getRawData());

        $importRecordRepository = $this->createStub(ImportRecordRepository::class);
        $importRecordRepository
            ->method('getLatestBatchId')
            ->willReturn(1);
        $importRecordRepository
            ->method('findByStatusAndBatchWithOffset')
            ->willReturnCallback(static function (string $status, int $batchId, int $limit, int $offset) use ($record): array {
                if ($offset > 0) {
                    return [];
                }

                return [$record];
            });

        $invoiceRepository = $this->getMockBuilder(InvoiceRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['existsByNumber', 'save', 'flush'])
            ->getMock();
        $invoiceRepository
            ->method('existsByNumber')
            ->willReturn(false);
        $invoiceRepository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (Invoice $invoice) use (&$savedInvoices): void {
                $savedInvoices[] = $invoice;
            });
        $invoiceRepository
            ->expects(self::once())
            ->method('flush')
            ->willReturnCallback(static function () use (&$flushed): void {
                $flushed = true;
            });

        $service = new ExportService(
            $importRecordRepository,
            $invoiceRepository,
            [new InvoiceProcessor()],
            new NullLogger(),
            50,
            3,
        );

        $exported = $service->export();

        self::assertSame(1, $exported);
        self::assertCount(1, $savedInvoices);
        self::assertSame('INV-5001', $savedInvoices[0]->getNumber());
        self::assertSame('Blue Ocean', $savedInvoices[0]->getCustomerName());
        self::assertSame('120.00', $savedInvoices[0]->getTotalAmount());
        self::assertTrue($flushed);
    }
}
