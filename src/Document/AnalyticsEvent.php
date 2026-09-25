<?php

declare(strict_types=1);

namespace App\Document;

use DateTimeImmutable;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Doctrine\ODM\MongoDB\Types\Type;

#[ODM\Document(collection: 'analytics_events')]
#[ODM\Index(keys: ['name' => 'asc', 'occurredAt' => 'desc'])]
final class AnalyticsEvent
{
    #[ODM\Id]
    private ?string $id = null;

    #[ODM\Field(type: Type::STRING)]
    private string $name;

    #[ODM\Field(type: Type::STRING, nullable: true)]
    private ?string $userId;

    /** @var array<string, mixed> */
    #[ODM\Field(type: Type::HASH)]
    private array $data;

    #[ODM\Field(type: Type::DATE_IMMUTABLE)]
    private DateTimeImmutable $occurredAt;

    /** @param array<string, mixed> $data */
    public function __construct(string $name, ?string $userId, array $data)
    {
        $this->name = $name;
        $this->userId = $userId;
        $this->data = $data;
        $this->occurredAt = new DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data;
    }

    public function getOccurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
