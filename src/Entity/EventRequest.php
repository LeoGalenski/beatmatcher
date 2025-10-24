<?php
// src/Entity/EventRequest.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'event_requests')]
class EventRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: DjProfile::class, inversedBy: 'eventRequests')]
    #[ORM\JoinColumn(name: 'dj_profile_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private DjProfile $djProfile;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\Column(name: 'direction', type: 'string', length: 10, nullable: true)]
    private ?string $direction = null;

    #[ORM\Column(name: 'message', type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(name: 'status', type: 'string', length: 12, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
