<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Document\AnalyticsEvent;
use App\Entity\Genre;
use App\Service\AnalyticsTracker;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ODM\MongoDB\DocumentManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class AnalyticsTrackerTest extends TestCase
{
    public function testTrackSearchNormalizesAndPersistsFilters(): void
    {
        $genre = (new Genre())
            ->setName('Techno')
            ->setSlug('techno')
            ->setColor('#000000');

        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::callback(static function (AnalyticsEvent $event): bool {
                self::assertSame('event.search', $event->getName());
                self::assertSame('42', $event->getUserId());
                self::assertSame([
                    'filters' => [
                        'types' => ['Festival'],
                        'dateFrom' => '2026-09-10',
                        'location' => 'Paris',
                        'genres' => ['techno'],
                    ],
                    'resultCount' => 3,
                ], $event->getData());

                return true;
            }));
        $documentManager->expects(self::once())->method('flush');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('warning');

        $tracker = new AnalyticsTracker($documentManager, $logger);
        $tracker->trackSearch('event', [
            'types' => ['Festival'],
            'dateFrom' => new \DateTimeImmutable('2026-09-10'),
            'dateTo' => null,
            'location' => '  Paris ',
            'genres' => new ArrayCollection([$genre]),
        ], 3, '42');
    }

    public function testMongoFailureDoesNotInterruptTheApplication(): void
    {
        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects(self::once())
            ->method('persist')
            ->willThrowException(new RuntimeException('MongoDB unavailable'));
        $documentManager->expects(self::never())->method('flush');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $tracker = new AnalyticsTracker($documentManager, $logger);
        $tracker->trackSearch('dj', [], 0, null);
    }
}
