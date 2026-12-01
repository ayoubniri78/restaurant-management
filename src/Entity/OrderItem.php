<?php

namespace App\Entity;

use App\Enum\OrderItemStatus;
use App\Repository\OrderItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
#[ORM\Index(name: 'idx_order_item_order', columns: ['order_id'])]
#[ORM\Index(name: 'idx_order_item_status', columns: ['status'])]
#[ORM\Index(name: 'idx_order_item_parent', columns: ['parent_item_id'])]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CustomerOrder::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_id', nullable: false, onDelete: 'RESTRICT')]
    private ?CustomerOrder $order = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'childItems')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?self $parentItem = null;

    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parentItem')]
    private Collection $childItems;

    #[ORM\ManyToOne(targetEntity: Dish::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Dish $dish = null;

    #[ORM\ManyToOne(targetEntity: Menu::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Menu $menu = null;

    #[ORM\Column]
    private int $quantity = 1;

    #[ORM\Column(length: 20, enumType: OrderItemStatus::class)]
    private OrderItemStatus $status = OrderItemStatus::PENDING;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $priceSnapshot = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $costSnapshot = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $servedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $consumedAt = null;

    public function __construct() { $this->childItems = new ArrayCollection(); }

    public function getId(): ?int { return $this->id; }
    public function getOrder(): ?CustomerOrder { return $this->order; }
    public function setOrder(?CustomerOrder $order): static { $this->order = $order; return $this; }
    public function getParentItem(): ?self { return $this->parentItem; }
    public function setParentItem(?self $parentItem): static { $this->parentItem = $parentItem; return $this; }
    /** @return Collection<int, self> */
    public function getChildItems(): Collection { return $this->childItems; }
    public function getDish(): ?Dish { return $this->dish; }
    public function setDish(?Dish $dish): static { $this->dish = $dish; return $this; }
    public function getMenu(): ?Menu { return $this->menu; }
    public function setMenu(?Menu $menu): static { $this->menu = $menu; return $this; }
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): static { $this->quantity = $quantity; return $this; }
    public function getStatus(): OrderItemStatus { return $this->status; }
    public function setStatus(OrderItemStatus $status): static { $this->status = $status; return $this; }
    public function getPriceSnapshot(): ?string { return $this->priceSnapshot; }
    public function setPriceSnapshot(?string $priceSnapshot): static { $this->priceSnapshot = $priceSnapshot; return $this; }
    public function getCostSnapshot(): ?string { return $this->costSnapshot; }
    public function setCostSnapshot(?string $costSnapshot): static { $this->costSnapshot = $costSnapshot; return $this; }
    public function getServedAt(): ?\DateTimeImmutable { return $this->servedAt; }
    public function setServedAt(?\DateTimeImmutable $servedAt): static { $this->servedAt = $servedAt; return $this; }
    public function getConsumedAt(): ?\DateTimeImmutable { return $this->consumedAt; }
    public function setConsumedAt(?\DateTimeImmutable $consumedAt): static { $this->consumedAt = $consumedAt; return $this; }
}
