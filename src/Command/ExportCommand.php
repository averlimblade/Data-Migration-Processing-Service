<?php

namespace App\Command;

use App\Service\ExportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:export', description: 'Exports processed records into the target table.')]
final class ExportCommand extends Command
{
    public function __construct(
        private readonly ExportService $exportService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('type', null, InputOption::VALUE_REQUIRED, 'Processor type', 'invoice')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Limit exported records')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview export without writing to the target table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $exported = $this->exportService->export(
            (string) $input->getOption('type'),
            $input->getOption('limit') !== null ? (int) $input->getOption('limit') : null,
            (bool) $input->getOption('dry-run'),
        );

        $io->success(sprintf('Export finished. exported=%d.', $exported));

        return Command::SUCCESS;
    }
}
