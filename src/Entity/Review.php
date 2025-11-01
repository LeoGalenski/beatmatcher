<?php
// src/Entity/Review.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reviews')]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?string $id = null;

    #[ORM\ManyToOne(targetEntity: DjProfile::class, inversedBy: 'reviews')]
    #[ORM\JoinColumn(name: 'dj_profile_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private DjProfile $djProfile;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'reviewsAuthored')]
    #[ORM\JoinColumn(name: 'author_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $authorUser;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\Column(name: 'rating', type: 'integer', nullable: false)]
    private int $rating;

    #[ORM\Column(name: 'review', type: 'text', nullable: true)]
    private ?string $review = null;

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

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getReview(): ?string
    {
        return $this->review;
    }

    public function setReview(?string $review): static
    {
        $this->review = $review;

        return $this;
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

    public function getAuthorUser(): ?User
    {
        return $this->authorUser;
    }

    public function setAuthorUser(?User $authorUser): static
    {
        $this->authorUser = $authorUser;

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }
}
