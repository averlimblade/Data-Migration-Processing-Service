<?php

namespace App\Command;

use App\Service\ValidationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:validate', description: 'Validates staged import records.')]
final class ValidateCommand extends Command
{
    public function __construct(
        private readonly ValidationService $validationService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Limit processed records');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $processed = $this->validationService->process(
            $input->getOption('limit') !== null ? (int) $input->getOption('limit') : null,
        );

        $io->success(sprintf('Validation finished. checked=%d.', $processed));

        return Command::SUCCESS;
    }
}
