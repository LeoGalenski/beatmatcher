<?php
declare(strict_types=1);
namespace App\Service;

use App\Document\AnalyticsCounters;
use App\Entity\Genre;
use App\Form\SearchEventType;
use Doctrine\ODM\MongoDB\DocumentManager;
use Psr\Log\LoggerInterface;

final class AnalyticsTracker
{
    public function __construct(private readonly DocumentManager $documentManager, private readonly LoggerInterface $logger) {}

    /** @param array<string, mixed> $filters */
    public function trackSearch(string $target, array $filters): void
    {
        if (!in_array($target, ['event', 'dj'], true)) {
            throw new \InvalidArgumentException('Unknown search target.');
        }
        $increments = ['searches.' . $target => 1];
        foreach ($filters['genres'] ?? [] as $genre) {
            if ($genre instanceof Genre && $genre->getId() !== null) {
                // Identifiant stable, même après renommage ; une seule fois par sélection.
                $increments['genres.g' . $genre->getId() . '.' . $target] = 1;
            }
        }
        if ($target === 'event') {
            foreach ($filters['types'] ?? [] as $type) {
                if (in_array($type, SearchEventType::TYPES, true)) {
                    $increments['types.' . $type] = 1;
                }
            }
        }
        try {
            // Une écriture atomique, sans relire puis écraser les totaux.
            $this->documentManager->getDocumentCollection(AnalyticsCounters::class)->updateOne(
                ['_id' => AnalyticsCounters::ID], ['$inc' => $increments], ['upsert' => true],
            );
        } catch (\Throwable $exception) {
            $this->logger->warning('Unable to update search counters.', ['exception' => $exception]);
        }
    }
}
