<?php

namespace App\Command;

use App\Service\CleanupService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:cleanup', description: 'Clears the staging table and resets batch numbering.')]
final class CleanupCommand extends Command
{
    public function __construct(
        private readonly CleanupService $cleanupService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $deleted = $this->cleanupService->cleanup();

        $io->success(sprintf('Cleanup finished. deleted=%d. The next import will start from batch_id=1.', $deleted));

        return Command::SUCCESS;
    }
}
