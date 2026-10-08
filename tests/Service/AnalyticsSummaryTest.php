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
        $typeCursor = $this->cursor([
            ['_id' => 'Festival', 'count' => 3],
            ['_id' => 'Mariage', 'count' => 1],
        ]);

        $collection = $this->createMock(Collection::class);
        $collection
            ->expects(self::exactly(4))
            ->method('aggregate')
            ->with(self::callback(static function (array $pipeline): bool {
                // Les relevés stats.view doivent être exclus de toutes les agrégations.
                if (isset($pipeline[0]['$match']['data.filters.types.0'])) {
                    self::assertSame('event.search', $pipeline[0]['$match']['name']);
                    self::assertSame(['$unwind' => '$data.filters.types'], $pipeline[1]);
                    self::assertSame(['$group' => ['_id' => '$data.filters.types', 'count' => ['$sum' => 1]]], $pipeline[2]);
                    self::assertSame(['$sort' => ['count' => -1, '_id' => 1]], $pipeline[3]);
                    self::assertSame(['$limit' => 5], $pipeline[4]);
                } else {
                    self::assertSame(['$in' => ['event.search', 'dj.search']], $pipeline[0]['$match']['name']);
                }

                return true;
            }))
            ->willReturnOnConsecutiveCalls($targetCursor, $locationCursor, $genreCursor, $typeCursor);

        $documentManager = $this->createMock(DocumentManager::class);
        $documentManager
            ->expects(self::exactly(4))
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
            'topTypes' => [
                ['value' => 'Festival', 'count' => 3],
                ['value' => 'Mariage', 'count' => 1],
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
