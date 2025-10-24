<?php
// src/Entity/Event.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'events')]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: DjProfile::class, inversedBy: 'events')]
    #[ORM\JoinColumn(name: 'dj_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?DjProfile $djProfile = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'organizedEvents')]
    #[ORM\JoinColumn(name: 'organizer_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $organizer;

    #[ORM\Column(name: 'title', type: 'string', length: 150, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(name: 'type', type: 'string', length: 40, nullable: true)]
    private ?string $type = null;

    #[ORM\Column(name: 'starts_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(name: 'location', type: 'string', length: 120, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(name: 'guests', type: 'integer', nullable: true)]
    private ?int $guests = null;

    #[ORM\Column(name: 'genres', type: 'string', length: 255, nullable: true)]
    private ?string $genres = null;

    #[ORM\Column(name: 'notes', type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(name: 'status', type: 'string', length: 20, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->startsAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
