<?php
// src/Entity/DjProfile.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dj_profiles')]
#[ORM\UniqueConstraint(name: 'uniq_dj_profiles_user', columns: ['user_id'])]
class DjProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?string $id = null;

    #[ORM\OneToOne(inversedBy: 'djProfile', targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'stage_name', type: 'string', length: 120, nullable: true)]
    private ?string $stageName = null;

    #[ORM\Column(name: 'bio', type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(name: 'base_rate', type: 'integer', nullable: true)]
    private ?int $baseRate = null;

    #[ORM\Column(name: 'genres', type: 'string', length: 255, nullable: true)]
    private ?string $genres = null;

    #[ORM\Column(name: 'location', type: 'string', length: 120, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(name: 'links', type: 'json', nullable: true)]
    private ?array $links = null;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: Event::class)]
    private Collection $events;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: EventRequest::class)]
    private Collection $eventRequests;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: Review::class)]
    private Collection $reviews;

    public function __construct()
    {
        $this->events = new ArrayCollection();
        $this->eventRequests = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
