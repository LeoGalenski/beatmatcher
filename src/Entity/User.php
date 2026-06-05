<?php
// src/Entity/User.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;


#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[UniqueEntity(
    fields: ['email'],
    message: 'Impossible de créer un compte avec cette adresse email.'
)]

class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'bigint')]
    private ?string $id = null;

    #[ORM\Column(name: 'email', type: 'string', length: 190, unique: true)]
    private string $email;

    #[ORM\Column(name: 'password_hash', type: 'string', length: 255)]
    private string $passwordHash;

    #[ORM\Column(name: 'firstname', type: 'string', length: 100, nullable: true)]
    private ?string $firstname = null;

    #[ORM\Column(name: 'lastname', type: 'string', length: 100, nullable: true)]
    private ?string $lastname = null;

    #[ORM\Column(name: 'city', type: 'string', length: 120, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(name: 'country', type: 'string', length: 100, nullable: true)]
    private ?string $country = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: DjProfile::class, cascade: ['persist', 'remove'])]
    private ?DjProfile $djProfile = null;

    #[ORM\OneToMany(mappedBy: 'organizer', targetEntity: Event::class)]
    private Collection $organizedEvents;

    #[ORM\OneToMany(mappedBy: 'authorUser', targetEntity: Review::class)]
    private Collection $reviewsAuthored;

    public function __construct()
    {
        $this->organizedEvents = new ArrayCollection();
        $this->reviewsAuthored = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }
    
    public function eraseCredentials(): void {}

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = strtolower(trim($email));

        return $this;
    }

    public function getPasswordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $passwordHash): static
    {
        $this->passwordHash = $passwordHash;

        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): static
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): static
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country): static
    {
        $this->country = $country;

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
        // Keep the association in sync when setting a profile
        if ($djProfile !== null && $djProfile->getUser() !== $this) {
            $djProfile->setUser($this);
        }

        $this->djProfile = $djProfile;

        return $this;
    }

    /**
     * @return Collection<int, Event>
     */
    public function getOrganizedEvents(): Collection
    {
        return $this->organizedEvents;
    }

    public function addOrganizedEvent(Event $organizedEvent): static
    {
        if (!$this->organizedEvents->contains($organizedEvent)) {
            $this->organizedEvents->add($organizedEvent);
            $organizedEvent->setOrganizer($this);
        }

        return $this;
    }

    public function removeOrganizedEvent(Event $organizedEvent): static
    {
        if ($this->organizedEvents->removeElement($organizedEvent)) {
            // set the owning side to null (unless already changed)
            if ($organizedEvent->getOrganizer() === $this) {
                $organizedEvent->setOrganizer(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviewsAuthored(): Collection
    {
        return $this->reviewsAuthored;
    }

    public function addReviewsAuthored(Review $reviewsAuthored): static
    {
        if (!$this->reviewsAuthored->contains($reviewsAuthored)) {
            $this->reviewsAuthored->add($reviewsAuthored);
            $reviewsAuthored->setAuthorUser($this);
        }

        return $this;
    }

    public function removeReviewsAuthored(Review $reviewsAuthored): static
    {
        if ($this->reviewsAuthored->removeElement($reviewsAuthored)) {
            // set the owning side to null (unless already changed)
            if ($reviewsAuthored->getAuthorUser() === $this) {
                $reviewsAuthored->setAuthorUser(null);
            }
        }

        return $this;
    }
}
