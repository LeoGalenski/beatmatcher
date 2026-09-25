<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Document\AnalyticsEvent;
use App\Service\AnalyticsSummary;
use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Collection;
use MongoDB\Driver\CursorInterface;
use PHPUnit\Framework\TestCase;

final class AnalyticsSummaryTest extends TestCase
{
    public function testSearchSummaryUsesMongoAggregations(): void
    {
        $targetCursor = $this->cursor([
            ['_id' => 'event.search', 'count' => 5],
            ['_id' => 'dj.search', 'count' => 3],
        ]);
        $locationCursor = $this->cursor([
            ['_id' => 'paris', 'count' => 4],
        ]);
        $genreCursor = $this->cursor([
            ['_id' => 'techno', 'count' => 6],
        ]);

        $collection = $this->createMock(Collection::class);
        $collection
            ->expects(self::exactly(3))
            ->method('aggregate')
            ->willReturnOnConsecutiveCalls($targetCursor, $locationCursor, $genreCursor);

        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects(self::exactly(3))
            ->method('getDocumentCollection')
            ->with(AnalyticsEvent::class)
            ->willReturn($collection);

        $summary = (new AnalyticsSummary($documentManager))->getSearchSummary(5);

        self::assertSame([
            'searchesByTarget' => [
                ['value' => 'event.search', 'count' => 5],
                ['value' => 'dj.search', 'count' => 3],
            ],
            'topLocations' => [
                ['value' => 'paris', 'count' => 4],
            ],
            'topGenres' => [
                ['value' => 'techno', 'count' => 6],
            ],
        ], $summary);
    }

    /** @param list<array<string, mixed>> $rows */
    private function cursor(array $rows): CursorInterface
    {
        $cursor = $this->createStub(CursorInterface::class);
        $cursor->method('toArray')->willReturn($rows);

        return $cursor;
    }
}
