<?php
declare(strict_types=1);
namespace App\Service;
use App\Document\AnalyticsCounters;
use Doctrine\ODM\MongoDB\DocumentManager;

final class AnalyticsSummary
{
    public function __construct(private readonly DocumentManager $documentManager) {}

    /** @return array{searches: array, genres: array, types: array} */
    public function getSearchSummary(): array
    {
        $document = $this->documentManager->getDocumentCollection(AnalyticsCounters::class)->findOne(
            ['_id' => AnalyticsCounters::ID],
            ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']],
        );
        return [
            'searches' => array_replace(['dj' => 0, 'event' => 0], $document['searches'] ?? []),
            'genres' => $document['genres'] ?? [],
            'types' => $document['types'] ?? [],
        ];
    }
}
