<?php

namespace App\Entity;

use App\Repository\MenuSectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenuSectionRepository::class)]
class MenuSection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Menu::class, inversedBy: 'sections')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Menu $menu = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private int $position = 0;

    /** @var Collection<int, MenuSectionOption> */
    #[ORM\OneToMany(targetEntity: MenuSectionOption::class, mappedBy: 'menuSection', orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $options;

    public function __construct() { $this->options = new ArrayCollection(); }

    public function getId(): ?int { return $this->id; }
    public function getMenu(): ?Menu { return $this->menu; }
    public function setMenu(?Menu $menu): static { $this->menu = $menu; return $this; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getPosition(): int { return $this->position; }
    public function setPosition(int $position): static { $this->position = $position; return $this; }
    /** @return Collection<int, MenuSectionOption> */
    public function getOptions(): Collection { return $this->options; }
    public function __toString(): string { return $this->name ?? ''; }
}
