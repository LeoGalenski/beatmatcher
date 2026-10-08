<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\DjProfile;
use App\Entity\EventRequest;
use App\Entity\Genre;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Service\AnalyticsTracker;
use App\Service\AnalyticsSummary;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StatisticsController extends AbstractController
{
    #[Route('/stats', name: 'statistics', methods: ['GET'])]
    public function index(
        EntityManagerInterface $entityManager,
        EventRepository $events,
        AnalyticsTracker $analytics,
        AnalyticsSummary $analyticsSummary,
        LoggerInterface $logger,
    ): Response {
        $userCount = $entityManager->getRepository(User::class)->count([]);
        $djCount = $entityManager->getRepository(DjProfile::class)->count([]);
        $availableEventCount = $events->countPubliclyAvailable();
        $pendingRequestCount = $entityManager->getRepository(EventRequest::class)->count([
            'status' => EventRequest::STATUS_PENDING,
        ]);

        $analytics->trackStatistics($userCount, $djCount, $availableEventCount, $pendingRequestCount);

        $searchSummary = null;
        try {
            $searchSummary = $analyticsSummary->getSearchSummary(10);
        } catch (\Throwable $exception) {
            $logger->warning('Unable to read search analytics.', ['exception' => $exception]);
        }

        // MongoDB conserve les slugs ; MariaDB fournit les noms à afficher.
        $genreNames = [];
        if ($searchSummary !== null && $searchSummary['topGenres'] !== []) {
            $genres = $entityManager->getRepository(Genre::class)->findBy([
                'slug' => array_column($searchSummary['topGenres'], 'value'),
            ]);
            foreach ($genres as $genre) {
                $genreNames[$genre->getSlug()] = $genre->getName();
            }
        }

        $response = $this->render('statistics/index.html.twig', [
            'userCount' => $userCount,
            'djCount' => $djCount,
            'availableEventCount' => $availableEventCount,
            'pendingRequestCount' => $pendingRequestCount,
            'searchCount' => $searchSummary === null ? null : array_sum(array_column($searchSummary['searchesByTarget'], 'count')),
            'topGenres' => $searchSummary['topGenres'] ?? [],
            'topTypes' => $searchSummary['topTypes'] ?? [],
            'genreNames' => $genreNames,
        ]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
