<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260408190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates staging import_records table and target invoices table.';
    }

    public function up(Schema $schema): void
    {
        $importRecords = $schema->createTable('import_records');
        $importRecords->addColumn('id', 'integer', ['autoincrement' => true]);
        $importRecords->addColumn('raw_data', 'json');
        $importRecords->addColumn('status', 'string', ['length' => 20]);
        $importRecords->addColumn('error_message', 'string', ['length' => 1000, 'notnull' => false]);
        $importRecords->addColumn('batch_id', 'integer');
        $importRecords->addColumn('created_at', 'datetime_immutable');
        $importRecords->setPrimaryKey(['id']);
        $importRecords->addIndex(['status'], 'idx_import_records_status');
        $importRecords->addIndex(['batch_id'], 'idx_import_records_batch_id');

        $invoices = $schema->createTable('invoices');
        $invoices->addColumn('id', 'integer', ['autoincrement' => true]);
        $invoices->addColumn('number', 'string', ['length' => 64]);
        $invoices->addColumn('customer_name', 'string', ['length' => 255]);
        $invoices->addColumn('total_amount', 'decimal', ['precision' => 12, 'scale' => 2]);
        $invoices->addColumn('created_at', 'datetime_immutable');
        $invoices->setPrimaryKey(['id']);
        $invoices->addUniqueIndex(['number'], 'uniq_invoices_number');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('invoices');
        $schema->dropTable('import_records');
    }
}
