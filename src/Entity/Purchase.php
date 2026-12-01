<?php

namespace App\Entity;

use App\Enum\PurchaseStatus;
use App\Repository\PurchaseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PurchaseRepository::class)]
class Purchase
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Supplier::class, inversedBy: 'purchases')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Supplier $supplier = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $createdBy = null;

    #[ORM\Column(length: 20, enumType: PurchaseStatus::class)]
    private PurchaseStatus $status = PurchaseStatus::DRAFT;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $orderedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $receivedAt = null;

    /** @var Collection<int, PurchaseItem> */
    #[ORM\OneToMany(targetEntity: PurchaseItem::class, mappedBy: 'purchase', orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $items;

    public function __construct() { $this->items = new ArrayCollection(); }

    public function getId(): ?int { return $this->id; }
    public function getSupplier(): ?Supplier { return $this->supplier; }
    public function setSupplier(?Supplier $supplier): static { $this->supplier = $supplier; return $this; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $createdBy): static { $this->createdBy = $createdBy; return $this; }
    public function getStatus(): PurchaseStatus { return $this->status; }
    public function setStatus(PurchaseStatus $status): static { $this->status = $status; return $this; }
    public function getOrderedAt(): ?\DateTimeImmutable { return $this->orderedAt; }
    public function setOrderedAt(?\DateTimeImmutable $orderedAt): static { $this->orderedAt = $orderedAt; return $this; }
    public function getReceivedAt(): ?\DateTimeImmutable { return $this->receivedAt; }
    public function setReceivedAt(?\DateTimeImmutable $receivedAt): static { $this->receivedAt = $receivedAt; return $this; }
    /** @return Collection<int, PurchaseItem> */
    public function getItems(): Collection { return $this->items; }
}
