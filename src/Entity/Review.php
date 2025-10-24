<?php
// src/Entity/Review.php
declare(strict_types=1);

namespace App\Entity;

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
}
