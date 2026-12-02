<?php

namespace App\Entity;

use App\Enum\InventoryStatus;
use App\Repository\InventoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InventoryRepository::class)]
class Inventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $createdBy = null;

    #[ORM\Column(length: 20, enumType: InventoryStatus::class)]
    private InventoryStatus $status = InventoryStatus::OPEN;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    /** @var Collection<int, InventoryItem> */
    #[ORM\OneToMany(targetEntity: InventoryItem::class, mappedBy: 'inventory', orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $items;

    public function __construct()
    {
        $this->startedAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $createdBy): static { $this->createdBy = $createdBy; return $this; }
    public function getStatus(): InventoryStatus { return $this->status; }
    public function setStatus(InventoryStatus $status): static { $this->status = $status; return $this; }
    public function getStartedAt(): \DateTimeImmutable { return $this->startedAt; }
    public function getValidatedAt(): ?\DateTimeImmutable { return $this->validatedAt; }
    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static { $this->validatedAt = $validatedAt; return $this; }
    /** @return Collection<int, InventoryItem> */
    public function getItems(): Collection { return $this->items; }
}
