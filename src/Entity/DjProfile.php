<?php
// src/Entity/DjProfile.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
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

    #[ORM\ManyToMany(targetEntity: Genre::class, inversedBy: 'djProfiles')]
    #[ORM\JoinTable(name: 'dj_profile_genre')]
    private Collection $genres;

    #[ORM\Column(name: 'location', type: 'string', length: 120, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(name: 'photo_data', type: Types::BLOB, nullable: true, columnDefinition: 'LONGBLOB')]
    private $photoData = null;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: Event::class)]
    private Collection $events;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: EventRequest::class)]
    private Collection $eventRequests;

    #[ORM\OneToMany(mappedBy: 'djProfile', targetEntity: Review::class)]
    private Collection $reviews;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $soundcloud = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $youtube = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $instagram = null;

    public function __construct()
    {
        $this->events = new ArrayCollection();
        $this->eventRequests = new ArrayCollection();
        $this->reviews = new ArrayCollection();
        $this->genres = new ArrayCollection();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getStageName(): ?string
    {
        return $this->stageName;
    }

    public function setStageName(?string $stageName): static
    {
        $this->stageName = $stageName;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getBaseRate(): ?int
    {
        return $this->baseRate;
    }

    public function setBaseRate(?int $baseRate): static
    {
        $this->baseRate = $baseRate;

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

    public function getPhotoData(): mixed
    {
        return $this->photoData;
    }

    public function setPhotoData(mixed $photoData): static
    {
        $this->photoData = $photoData;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

        public function getSoundcloud(): ?string
    {
        return $this->soundcloud;
    }

    public function setSoundcloud(?string $soundcloud): static
    {
        $this->soundcloud = $soundcloud;

        return $this;
    }

    public function getYoutube(): ?string
    {
        return $this->youtube;
    }

    public function setYoutube(?string $youtube): static
    {
        $this->youtube = $youtube;

        return $this;
    }

    public function getInstagram(): ?string
    {
        return $this->instagram;
    }

    public function setInstagram(?string $instagram): static
    {
        $this->instagram = $instagram;

        return $this;
    }

    /**
     * @return Collection<int, Event>
     */
    public function getEvents(): Collection
    {
        return $this->events;
    }

    public function addEvent(Event $event): static
    {
        if (!$this->events->contains($event)) {
            $this->events->add($event);
            $event->setDjProfile($this);
        }

        return $this;
    }

    public function removeEvent(Event $event): static
    {
        if ($this->events->removeElement($event)) {
            // set the owning side to null (unless already changed)
            if ($event->getDjProfile() === $this) {
                $event->setDjProfile(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, EventRequest>
     */
    public function getEventRequests(): Collection
    {
        return $this->eventRequests;
    }

    public function addEventRequest(EventRequest $eventRequest): static
    {
        if (!$this->eventRequests->contains($eventRequest)) {
            $this->eventRequests->add($eventRequest);
            $eventRequest->setDjProfile($this);
        }

        return $this;
    }

    public function removeEventRequest(EventRequest $eventRequest): static
    {
        if ($this->eventRequests->removeElement($eventRequest)) {
            // set the owning side to null (unless already changed)
            if ($eventRequest->getDjProfile() === $this) {
                $eventRequest->setDjProfile(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Review $review): static
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setDjProfile($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getDjProfile() === $this) {
                $review->setDjProfile(null);
            }
        }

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
