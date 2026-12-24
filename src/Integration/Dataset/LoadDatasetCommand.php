<?php

declare(strict_types=1);

namespace App\Integration\Dataset;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:dataset:load', description: 'Charge le jeu fictif (data/*.csv) en base, en remplaçant son contenu.')]
final class LoadDatasetCommand extends Command
{
    public function __construct(private readonly DatasetLoader $loader)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $counts = $this->loader->load();

        $io->table(['Table', 'Lignes'], array_map(null, array_keys($counts), array_values($counts)));
        $io->success(sprintf('Jeu fictif chargé : %d lignes dans %d tables.', array_sum($counts), count($counts)));

        return Command::SUCCESS;
    }
}
