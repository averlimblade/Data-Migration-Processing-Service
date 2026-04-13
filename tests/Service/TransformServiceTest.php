<?php

namespace App\Tests\Service;

use App\Processor\InvoiceProcessor;
use PHPUnit\Framework\TestCase;

final class TransformServiceTest extends TestCase
{
    public function testInvoiceProcessorTransformsSourceIntoNormalizedData(): void
    {
        $processor = new InvoiceProcessor();
        $invoiceData = $processor->transform([
            'number' => 'INV-4001',
            'customer_name' => 'Northwind Labs',
            'invoice_date' => '2026-01-14',
            'items' => '100.25|25|4.75',
        ]);

        self::assertSame('INV-4001', $invoiceData->number);
        self::assertSame('Northwind Labs', $invoiceData->customerName);
        self::assertSame('130.00', $invoiceData->totalAmount);
        self::assertSame('2026-01-14T00:00:00+00:00', $invoiceData->createdAt->setTimezone(new \DateTimeZone('UTC'))->format(\DateTimeInterface::ATOM));
    }
}
