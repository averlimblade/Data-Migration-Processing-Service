<?php

namespace App\Command;

use App\Exception\CsvImportException;
use App\Service\CsvImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import', description: 'Imports invoice data into the staging table.')]
final class ImportCommand extends Command
{
    public function __construct(
        private readonly CsvImportService $csvImportService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Path to CSV file')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Limit imported rows')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Validate CSV without persisting data');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $summary = $this->csvImportService->import(
                (string) $input->getArgument('file'),
                $input->getOption('limit') !== null ? (int) $input->getOption('limit') : null,
                (bool) $input->getOption('dry-run'),
            );
        } catch (CsvImportException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Import finished. batch_id=%d, imported=%d, preview=%d.',
            $summary->batchId,
            $summary->importedCount,
            $summary->skippedCount,
        ));

        return Command::SUCCESS;
    }
}
