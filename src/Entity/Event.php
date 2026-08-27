<?php
// src/Entity/Event.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;

#[ORM\Entity]
#[ORM\Table(name: 'events')]
class Event
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_HIDDEN = 'hidden';
    public const STATUS_BOOKED = 'booked';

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

    #[ORM\ManyToMany(targetEntity: Genre::class, inversedBy: 'events')]
    #[ORM\JoinTable(name: 'event_genre')]
    private Collection $genres;

    #[ORM\Column(name: 'notes', type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(name: 'status', type: 'string', length: 20, options: ['default' => self::STATUS_AVAILABLE])]
    private string $status = self::STATUS_AVAILABLE;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->startsAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->genres = new ArrayCollection();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getStartsAt(): ?\DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(\DateTimeImmutable $startsAt): static
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getGuests(): ?int
    {
        return $this->guests;
    }

    public function setGuests(?int $guests): static
    {
        $this->guests = $guests;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function publish(): static
    {
        $this->status = self::STATUS_AVAILABLE;

        return $this;
    }

    public function hide(): static
    {
        $this->status = self::STATUS_HIDDEN;

        return $this;
    }

    public function book(DjProfile $djProfile): static
    {
        $this->djProfile = $djProfile;
        $this->status = self::STATUS_BOOKED;

        return $this;
    }

    public function isHidden(): bool
    {
        return $this->status === self::STATUS_HIDDEN;
    }

    public function isBooked(): bool
    {
        return $this->status === self::STATUS_BOOKED || $this->djProfile !== null;
    }

    public function isOver(?\DateTimeImmutable $now = null): bool
    {
        return $this->startsAt < ($now ?? new \DateTimeImmutable());
    }

    public function isPubliclyAvailable(?\DateTimeImmutable $now = null): bool
    {
        return $this->status === self::STATUS_AVAILABLE
            && $this->djProfile === null
            && !$this->isOver($now);
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getDjProfile(): ?DjProfile
    {
        return $this->djProfile;
    }

    public function setDjProfile(?DjProfile $djProfile): static
    {
        $this->djProfile = $djProfile;

        return $this;
    }

    public function getOrganizer(): ?User
    {
        return $this->organizer;
    }

    public function setOrganizer(?User $organizer): static
    {
        $this->organizer = $organizer;

        return $this;
    }


    /**
     * @return Collection<int, Genre>
    */
    public function getGenres(): Collection
    {
        return $this->genres;
    }

    public function addGenre(Genre $genre): static
    {
        if (!$this->genres->contains($genre)) {
            $this->genres->add($genre);
        }

        return $this;
    }

    public function removeGenre(Genre $genre): static
    {
        $this->genres->removeElement($genre);

        return $this;
    }
}
