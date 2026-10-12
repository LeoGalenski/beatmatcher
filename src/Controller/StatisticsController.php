<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\DjProfile;
use App\Entity\EventRequest;
use App\Entity\Genre;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Form\SearchEventType;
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
        AnalyticsSummary $analyticsSummary,
        LoggerInterface $logger,
    ): Response {
        $userCount = $entityManager->getRepository(User::class)->count([]);
        $djCount = $entityManager->getRepository(DjProfile::class)->count([]);
        $availableEventCount = $events->countPubliclyAvailable();
        $pendingRequestCount = $entityManager->getRepository(EventRequest::class)->count([
            'status' => EventRequest::STATUS_PENDING,
        ]);

        $searchSummary = null;
        try {
            $searchSummary = $analyticsSummary->getSearchSummary();
        } catch (\Throwable $exception) {
            $logger->warning('Unable to read search analytics.', ['exception' => $exception]);
        }

        $genres = $entityManager->getRepository(Genre::class)->findBy([], ['name' => 'ASC']);

        $response = $this->render('statistics/index.html.twig', [
            'userCount' => $userCount,
            'djCount' => $djCount,
            'availableEventCount' => $availableEventCount,
            'pendingRequestCount' => $pendingRequestCount,
            'searchCount' => $searchSummary === null ? null : array_sum($searchSummary['searches']),
            'summary' => $searchSummary,
            'genres' => $genres,
            'eventTypes' => SearchEventType::TYPES,
        ]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
