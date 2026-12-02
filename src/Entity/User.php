<?php

namespace App\Entity;

use App\Enum\Role;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[UniqueEntity(fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 20, enumType: Role::class)]
    private Role $role = Role::SERVEUR;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private bool $active = true;

    /** @var Collection<int, CustomerOrder> */
    #[ORM\OneToMany(targetEntity: CustomerOrder::class, mappedBy: 'waiter')]
    private Collection $customerOrders;

    public function __construct()
    {
        $this->customerOrders = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): static { $this->email = strtolower($email); return $this; }
    public function getUserIdentifier(): string { return (string) $this->email; }
    public function getRoles(): array { return [$this->role->value]; }
    public function getRole(): Role { return $this->role; }
    public function setRole(Role $role): static { $this->role = $role; return $this; }
    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
    public function eraseCredentials(): void {}
    /** @return Collection<int, CustomerOrder> */
    public function getCustomerOrders(): Collection { return $this->customerOrders; }
    public function __toString(): string { return $this->email ?? ''; }
}
