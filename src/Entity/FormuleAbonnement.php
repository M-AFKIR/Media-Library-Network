<?php

namespace App\Entity;

use App\Repository\FormuleAbonnementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormuleAbonnementRepository::class)]
class FormuleAbonnement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column]
    private ?int $maxEmpruntsSimultanes = null;

    #[ORM\Column]
    private ?int $dureeEmpruntJours = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $tarifAnnuel = null;

    /**
     * @var Collection<int, Adherent>
     */
    #[ORM\OneToMany(targetEntity: Adherent::class, mappedBy: 'formule')]
    private Collection $adherents;

    public function __construct()
    {
        $this->adherents = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMaxEmpruntsSimultanes(): ?int
    {
        return $this->maxEmpruntsSimultanes;
    }

    public function setMaxEmpruntsSimultanes(int $maxEmpruntsSimultanes): static
    {
        $this->maxEmpruntsSimultanes = $maxEmpruntsSimultanes;

        return $this;
    }

    public function getDureeEmpruntJours(): ?int
    {
        return $this->dureeEmpruntJours;
    }

    public function setDureeEmpruntJours(int $dureeEmpruntJours): static
    {
        $this->dureeEmpruntJours = $dureeEmpruntJours;

        return $this;
    }

    public function getTarifAnnuel(): ?string
    {
        return $this->tarifAnnuel;
    }

    public function setTarifAnnuel(string $tarifAnnuel): static
    {
        $this->tarifAnnuel = $tarifAnnuel;

        return $this;
    }

    /**
     * @return Collection<int, Adherent>
     */
    public function getAdherents(): Collection
    {
        return $this->adherents;
    }

    public function addAdherent(Adherent $adherent): static
    {
        if (!$this->adherents->contains($adherent)) {
            $this->adherents->add($adherent);
            $adherent->setFormule($this);
        }

        return $this;
    }

    public function removeAdherent(Adherent $adherent): static
    {
        if ($this->adherents->removeElement($adherent)) {
            // set the owning side to null (unless already changed)
            if ($adherent->getFormule() === $this) {
                $adherent->setFormule(null);
            }
        }

        return $this;
    }
}
