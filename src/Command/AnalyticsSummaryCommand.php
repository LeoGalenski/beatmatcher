<?php
declare(strict_types=1);
namespace App\Command;
use App\Entity\Genre;
use App\Form\SearchEventType;
use App\Service\AnalyticsSummary;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:analytics:summary', description: 'Affiche les compteurs cumulés de recherches, sans historique individuel.')]
final class AnalyticsSummaryCommand extends Command
{
    public function __construct(private readonly AnalyticsSummary $summary, private readonly EntityManagerInterface $em) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $data = $this->summary->getSearchSummary();
            $genres = $this->em->getRepository(Genre::class)->findBy([], ['name' => 'ASC']);
        } catch (\Throwable $exception) {
            $io->error('Statistiques indisponibles : ' . $exception->getMessage());
            return Command::FAILURE;
        }
        $io->table(['Cible', 'Recherches'], [['DJ', $data['searches']['dj']], ['Événements', $data['searches']['event']]]);
        $rows = [];
        foreach ($genres as $genre) {
            $counts = $data['genres']['g' . $genre->getId()] ?? [];
            $rows[] = [$genre->getName(), $counts['dj'] ?? 0, $counts['event'] ?? 0];
        }
        $io->table(['Genre', 'DJ', 'Événements'], $rows);
        $rows = [];
        foreach (SearchEventType::TYPES as $label => $value) { $rows[] = [$label, $data['types'][$value] ?? 0]; }
        $io->table(['Type d’événement', 'Sélections'], $rows);
        return Command::SUCCESS;
    }
}
