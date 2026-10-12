<?php
declare(strict_types=1);
namespace App\Document;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'analytics_counters')]
final class AnalyticsCounters
{
    public const ID = 'searches';
    #[ODM\Id(strategy: 'NONE', type: 'string')]
    private string $id = self::ID;
    #[ODM\Field(type: 'hash')]
    private array $searches = [];
    #[ODM\Field(type: 'hash')]
    private array $genres = [];
    #[ODM\Field(type: 'hash')]
    private array $types = [];
}
