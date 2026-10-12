<?php
declare(strict_types=1);
namespace App\Tests\Service;
use App\Document\AnalyticsCounters;
use App\Entity\Genre;
use App\Service\AnalyticsTracker;
use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Collection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AnalyticsTrackerTest extends TestCase
{
    public function testAtomicCountersDeduplicateSelectionsAndIgnorePersonalData(): void
    {
        $genre = (new Genre())->setSlug('techno');
        (new \ReflectionProperty(Genre::class, 'id'))->setValue($genre, 12);
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('updateOne')->with(
            ['_id' => 'searches'],
            ['$inc' => ['searches.event' => 1, 'genres.g12.event' => 1, 'types.Festival' => 1]],
            ['upsert' => true],
        );
        $dm = $this->createMock(DocumentManager::class);
        $dm->expects(self::once())->method('getDocumentCollection')->with(AnalyticsCounters::class)->willReturn($collection);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('warning');
        (new AnalyticsTracker($dm, $logger))->trackSearch('event', [
            'genres' => [$genre, $genre], 'types' => ['Festival', 'Festival', 'invalid.key'],
            'location' => 'Paris', 'dateFrom' => new \DateTimeImmutable(),
        ]);
    }

    public function testDjSearchWithoutGenreOnlyIncrementsTotal(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('updateOne')->with(
            ['_id' => 'searches'], ['$inc' => ['searches.dj' => 1]], ['upsert' => true],
        );
        $dm = $this->createStub(DocumentManager::class);
        $dm->method('getDocumentCollection')->willReturn($collection);
        (new AnalyticsTracker($dm, new \Psr\Log\NullLogger()))->trackSearch('dj', ['types' => ['Festival']]);
    }

    public function testMongoFailureDoesNotInterruptSearch(): void
    {
        $dm = $this->createStub(DocumentManager::class);
        $dm->method('getDocumentCollection')->willThrowException(new \RuntimeException('offline'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');
        (new AnalyticsTracker($dm, $logger))->trackSearch('dj', []);
    }
}
