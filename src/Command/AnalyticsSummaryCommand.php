<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\AnalyticsSummary;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(
    name: 'app:analytics:summary',
    description: 'Affiche une synthèse des recherches enregistrées dans MongoDB.',
)]
final class AnalyticsSummaryCommand extends Command
{
    public function __construct(private readonly AnalyticsSummary $analyticsSummary)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'limit',
            null,
            InputOption::VALUE_REQUIRED,
            'Nombre maximal de lieux, genres et types affichés.',
            '10',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100],
        ]);

        if ($limit === false) {
            $io->error('L’option --limit doit être un entier compris entre 1 et 100.');

            return Command::INVALID;
        }

        try {
            $summary = $this->analyticsSummary->getSearchSummary($limit);
        } catch (Throwable $exception) {
            $io->error('MongoDB est indisponible : ' . $exception->getMessage());

            return Command::FAILURE;
        }

        $io->title('Synthèse des recherches BeatMatcher');
        $this->renderTable($io, 'Recherches par cible', $summary['searchesByTarget']);
        $this->renderTable($io, 'Lieux les plus recherchés', $summary['topLocations']);
        $this->renderTable($io, 'Genres les plus recherchés', $summary['topGenres']);
        $this->renderTable($io, 'Types d’événements les plus recherchés', $summary['topTypes']);

        return Command::SUCCESS;
    }

    /** @param list<array{value: string, count: int}> $rows */
    private function renderTable(SymfonyStyle $io, string $title, array $rows): void
    {
        $io->section($title);

        if ($rows === []) {
            $io->writeln('Aucune donnée.');

            return;
        }

        $io->table(
            ['Valeur', 'Nombre'],
            array_map(
                static fn (array $row): array => [$row['value'], $row['count']],
                $rows,
            ),
        );
    }
}
