<?php

namespace App\Entity;

use App\Repository\DiningTableRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: DiningTableRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_dining_table_number', columns: ['number'])]
#[UniqueEntity(fields: ['number'])]
class DiningTable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $number = null;

    #[ORM\Column]
    private int $seats = 2;

    #[ORM\Column]
    private bool $active = true;

    /** @var Collection<int, CustomerOrder> */
    #[ORM\OneToMany(targetEntity: CustomerOrder::class, mappedBy: 'diningTable')]
    private Collection $customerOrders;

    public function __construct()
    {
        $this->customerOrders = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getNumber(): ?int { return $this->number; }
    public function setNumber(int $number): static { $this->number = $number; return $this; }
    public function getSeats(): int { return $this->seats; }
    public function setSeats(int $seats): static { $this->seats = $seats; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
    /** @return Collection<int, CustomerOrder> */
    public function getCustomerOrders(): Collection { return $this->customerOrders; }
}
