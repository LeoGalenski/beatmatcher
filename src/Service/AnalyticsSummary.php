<?php

declare(strict_types=1);

namespace App\Service;

use App\Document\AnalyticsEvent;
use Doctrine\ODM\MongoDB\DocumentManager;

final class AnalyticsSummary
{
    public function __construct(private readonly DocumentManager $documentManager)
    {
    }

    /**
     * @return array{
     *     searchesByTarget: list<array{value: string, count: int}>,
     *     topLocations: list<array{value: string, count: int}>,
     *     topGenres: list<array{value: string, count: int}>,
     *     topTypes: list<array{value: string, count: int}>
     * }
     */
    public function getSearchSummary(int $limit = 10): array
    {
        $limit = max(1, min($limit, 100));

        return [
            'searchesByTarget' => $this->aggregate([
                ['$match' => ['name' => ['$in' => ['event.search', 'dj.search']]]],
                ['$group' => ['_id' => '$name', 'count' => ['$sum' => 1]]],
                ['$sort' => ['count' => -1, '_id' => 1]],
            ]),
            'topLocations' => $this->aggregate([
                ['$match' => [
                    'name' => ['$in' => ['event.search', 'dj.search']],
                    'data.filters.location' => ['$exists' => true, '$nin' => ['', null]],
                ]],
                ['$group' => ['_id' => ['$toLower' => '$data.filters.location'], 'count' => ['$sum' => 1]]],
                ['$sort' => ['count' => -1, '_id' => 1]],
                ['$limit' => $limit],
            ]),
            'topGenres' => $this->aggregate([
                ['$match' => [
                    'name' => ['$in' => ['event.search', 'dj.search']],
                    'data.filters.genres.0' => ['$exists' => true],
                ]],
                ['$unwind' => '$data.filters.genres'],
                ['$group' => ['_id' => '$data.filters.genres', 'count' => ['$sum' => 1]]],
                ['$sort' => ['count' => -1, '_id' => 1]],
                ['$limit' => $limit],
            ]),
            'topTypes' => $this->aggregate([
                ['$match' => [
                    'name' => 'event.search',
                    'data.filters.types.0' => ['$exists' => true],
                ]],
                ['$unwind' => '$data.filters.types'],
                ['$group' => ['_id' => '$data.filters.types', 'count' => ['$sum' => 1]]],
                ['$sort' => ['count' => -1, '_id' => 1]],
                ['$limit' => $limit],
            ]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $pipeline
     * @return list<array{value: string, count: int}>
     */
    private function aggregate(array $pipeline): array
    {
        $cursor = $this->documentManager
            ->getDocumentCollection(AnalyticsEvent::class)
            ->aggregate($pipeline);

        $rows = [];
        foreach ($cursor->toArray() as $result) {
            $result = (array) $result;
            $value = $result['_id'] ?? null;

            if (!is_string($value) || $value === '') {
                continue;
            }

            $rows[] = [
                'value' => $value,
                'count' => (int) ($result['count'] ?? 0),
            ];
        }

        return $rows;
    }
}
