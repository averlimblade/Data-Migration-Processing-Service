<?php

namespace App\Command;

use App\Service\TransformService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:transform', description: 'Transforms validated records into normalized payloads.')]
final class TransformCommand extends Command
{
    public function __construct(
        private readonly TransformService $transformService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('type', null, InputOption::VALUE_REQUIRED, 'Processor type', 'invoice')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Limit processed records');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $processed = $this->transformService->process(
            (string) $input->getOption('type'),
            $input->getOption('limit') !== null ? (int) $input->getOption('limit') : null,
        );

        $io->success(sprintf('Transformation finished. processed=%d.', $processed));

        return Command::SUCCESS;
    }
}
