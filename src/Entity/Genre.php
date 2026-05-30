<?php

namespace App\Entity;

use App\Repository\GenreRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;

#[ORM\Entity(repositoryClass: GenreRepository::class)]
class Genre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: 'string', length: 120)]
    private ?string $name = null;

    #[ORM\Column(name: 'slug', type: 'string', length: 120, unique: true)]
    private ?string $slug = null;

    #[ORM\Column(name: 'color', type: 'string', length: 50)]
    private ?string $color = null;

    #[ORM\ManyToOne(targetEntity: GenreFamily::class, inversedBy: 'genres')]
    #[ORM\JoinColumn(nullable: true)]
    private ?GenreFamily $family = null;
    
    #[ORM\ManyToMany(targetEntity: DjProfile::class, mappedBy: 'genres')]
    private Collection $djProfiles;

    #[ORM\ManyToMany(targetEntity: Event::class, mappedBy: 'genres')]
    private Collection $events;

    public function __construct()
    {
        $this->djProfiles = new ArrayCollection();
        $this->events = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = $color;

        return $this;
    }
    
    public function getFamily(): ?GenreFamily
    {
        return $this->family;
    }

    public function setFamily(?GenreFamily $family): static
    {
        $this->family = $family;

        return $this;
    }
    
    /**
     * @return Collection<int, DjProfile>
     */
    public function getDjProfiles(): Collection
    {
        return $this->djProfiles;
    }
    
    /**
     * @return Collection<int, Event>
     */
    public function getEvents(): Collection
    {
        return $this->events;
    }
}
