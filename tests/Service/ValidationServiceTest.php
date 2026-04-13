<?php

namespace App\Tests\Service;

use App\Service\ValidationService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ValidationServiceTest extends TestCase
{
    private function createService(): ValidationService
    {
        $reflection = new ReflectionClass(ValidationService::class);

        return $reflection->newInstanceWithoutConstructor();
    }

    public function testValidDataPassesValidation(): void
    {
        $service = $this->createService();
        $errors = $service->validateSource([
            'number' => 'INV-3001',
            'customer_name' => 'Acme Retail',
            'invoice_date' => '2026-03-10',
            'items' => '120.50|30.00|9.50',
        ]);

        self::assertSame([], $errors);
    }

    public function testInvalidDataReturnsExpectedErrors(): void
    {
        $service = $this->createService();
        $errors = $service->validateSource([
            'number' => '',
            'customer_name' => 'Broken Entry',
            'invoice_date' => '2026-02-30',
            'items' => '100|-5|abc',
        ]);

        self::assertContains('Field "number" is required.', $errors);
        self::assertContains('Invoice date must use the Y-m-d format.', $errors);
        self::assertContains('Amount "-5" cannot be negative.', $errors);
        self::assertContains('Amount "abc" must be numeric.', $errors);
    }
}
