<?php

namespace App\Entity;

use App\Repository\MenuSectionOptionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenuSectionOptionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_menu_section_dish', columns: ['menu_section_id', 'dish_id'])]
class MenuSectionOption
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: MenuSection::class, inversedBy: 'options')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?MenuSection $menuSection = null;

    #[ORM\ManyToOne(targetEntity: Dish::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Dish $dish = null;

    public function getId(): ?int { return $this->id; }
    public function getMenuSection(): ?MenuSection { return $this->menuSection; }
    public function setMenuSection(?MenuSection $menuSection): static { $this->menuSection = $menuSection; return $this; }
    public function getDish(): ?Dish { return $this->dish; }
    public function setDish(?Dish $dish): static { $this->dish = $dish; return $this; }
}
