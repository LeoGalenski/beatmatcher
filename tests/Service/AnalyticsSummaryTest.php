<?php
declare(strict_types=1);
namespace App\Tests\Service;
use App\Document\AnalyticsCounters;
use App\Service\AnalyticsSummary;
use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Collection;
use PHPUnit\Framework\TestCase;

final class AnalyticsSummaryTest extends TestCase
{
    public function testReadsOneDocumentWithoutWriting(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::never())->method('updateOne');
        $collection->expects(self::once())->method('findOne')->with(
            ['_id' => 'searches'], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']],
        )->willReturn(['searches' => ['event' => 2], 'genres' => ['g1' => ['event' => 2]]]);
        $dm = $this->createMock(DocumentManager::class);
        $dm->expects(self::once())->method('getDocumentCollection')->with(AnalyticsCounters::class)->willReturn($collection);
        self::assertSame(['searches' => ['dj' => 0, 'event' => 2], 'genres' => ['g1' => ['event' => 2]], 'types' => []], (new AnalyticsSummary($dm))->getSearchSummary());
    }

    public function testAbsentDocumentMeansZeroNotUnavailable(): void
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('findOne')->willReturn(null);
        $dm = $this->createStub(DocumentManager::class);
        $dm->method('getDocumentCollection')->willReturn($collection);
        self::assertSame(['searches' => ['dj' => 0, 'event' => 0], 'genres' => [], 'types' => []], (new AnalyticsSummary($dm))->getSearchSummary());
    }
}
