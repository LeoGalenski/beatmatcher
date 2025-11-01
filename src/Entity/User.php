<?php
// src/Entity/User.php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]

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
}
