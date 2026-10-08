<?php

declare(strict_types=1);

namespace App\Service;

use App\Document\AnalyticsEvent;
use Doctrine\ODM\MongoDB\DocumentManager;
use Psr\Log\LoggerInterface;
use App\Entity\Genre;
use DateTimeInterface;
use Throwable;

final class AnalyticsTracker
{
    public function __construct(
        private readonly DocumentManager $documentManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function trackSearch(string $target, array $filters, int $resultCount, ?string $userId): void
    {
        $event = new AnalyticsEvent(
            name: sprintf('%s.search', $target),
            userId: $userId,
            data: [
                'filters' => $this->normalizeFilters($filters),
                'resultCount' => $resultCount,
            ],
        );

        $this->record($event);
    }

    public function trackStatistics(int $userCount, int $djCount, int $availableEventCount, int $pendingRequestCount): void
    {
        $this->record(new AnalyticsEvent(
            name: 'stats.view',
            userId: null,
            data: [
                'userCount' => $userCount,
                'djCount' => $djCount,
                'availableEventCount' => $availableEventCount,
                'pendingRequestCount' => $pendingRequestCount,
            ],
        ));
    }

    private function record(AnalyticsEvent $event): void
    {
        try {
            $this->documentManager->persist($event);
            $this->documentManager->flush();
        } catch (Throwable $exception) {
            $this->logger->warning('Unable to record analytics event.', [
                'event' => $event->getName(),
                'exception' => $exception,
            ]);
        }
    }

    /**
     * MongoDB gardera une copie des filtres de recherches, pas une entité telle quelle.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        foreach ($filters as $name => $value) {
            if ($value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d');
            } elseif ($value instanceof Genre) {
                $value = $value->getSlug();
            } elseif (is_iterable($value)) {
                $value = array_map(
                    static fn (mixed $item): mixed => $item instanceof Genre ? $item->getSlug() : $item,
                    [...$value],
                );
            } elseif (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $normalized[$name] = $value;
        }

        return $normalized;
    }
}
