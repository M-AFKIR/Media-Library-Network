<?php

namespace App\Entity;

use App\Repository\OeuvreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OeuvreRepository::class)]
class Oeuvre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $resume = null;

    /**
     * @var Collection<int, Contribution>
     */
    #[ORM\OneToMany(targetEntity: Contribution::class, mappedBy: 'oeuvre')]
    private Collection $contributeur;

    

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getResume(): ?string
    {
        return $this->resume;
    }

    public function setResume(?string $resume): static
    {
        $this->resume = $resume;

        return $this;
    }

    /**
     * @return Collection<int, Contribution>
     */
    public function getContributeur(): Collection
    {
        return $this->contributeur;
    }

    public function addContributeur(Contribution $contributeur): static
    {
        if (!$this->contributeur->contains($contributeur)) {
            $this->contributeur->add($contributeur);
            $contributeur->setOeuvre($this);
        }

        return $this;
    }

    public function removeContributeur(Contribution $contributeur): static
    {
        if ($this->contributeur->removeElement($contributeur)) {
            // set the owning side to null (unless already changed)
            if ($contributeur->getOeuvre() === $this) {
                $contributeur->setOeuvre(null);
            }
        }

        return $this;
    }

    /**
     * @var Collection<int, Edition>
     */
    #[ORM\OneToMany(targetEntity: Edition::class, mappedBy: 'oeuvre')]
    private Collection $editions;

    public function __construct()
    {
        $this->contributeur = new ArrayCollection();
        $this->editions = new ArrayCollection();
    }

    
    /**
     * @return Collection<int, Edition>
     */
    public function getEditions(): Collection
    {
        return $this->editions;
    }
}
