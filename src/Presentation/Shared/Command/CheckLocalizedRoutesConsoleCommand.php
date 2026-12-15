<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Command;

use App\Presentation\Shared\Routing\LocalizedRoutesCheck;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:routes:check-locales', description: 'Check that the web routes are built for the languages of LOCALES')]
final class CheckLocalizedRoutesConsoleCommand extends Command
{
    public function __construct(
        private readonly LocalizedRoutesCheck $check,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io       = new SymfonyStyle($input, $output);
        $problems = $this->check->problems();

        if ($problems === []) {
            $io->success('The web routes are built for the languages of LOCALES.');

            return Command::SUCCESS;
        }

        $io->error($problems);

        return Command::FAILURE;
    }
}
