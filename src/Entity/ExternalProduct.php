<?php

namespace App\Entity;

use App\Enum\AllergenStatus;
use App\Repository\ExternalProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ExternalProductRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_external_product_barcode', columns: ['barcode'])]
#[UniqueEntity(fields: ['barcode'])]
class ExternalProduct
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private ?string $barcode = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $allergens = null;

    #[ORM\Column(length: 20, enumType: AllergenStatus::class)]
    private AllergenStatus $allergenStatus = AllergenStatus::UNKNOWN;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fetchedAt = null;

    public function getId(): ?int { return $this->id; }
    public function getBarcode(): ?string { return $this->barcode; }
    public function setBarcode(string $barcode): static { $this->barcode = $barcode; return $this; }
    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): static { $this->name = $name; return $this; }
    public function getAllergens(): ?array { return $this->allergens; }
    public function setAllergens(?array $allergens): static { $this->allergens = $allergens; return $this; }
    public function getAllergenStatus(): AllergenStatus { return $this->allergenStatus; }
    public function setAllergenStatus(AllergenStatus $allergenStatus): static { $this->allergenStatus = $allergenStatus; return $this; }
    public function getFetchedAt(): ?\DateTimeImmutable { return $this->fetchedAt; }
    public function setFetchedAt(?\DateTimeImmutable $fetchedAt): static { $this->fetchedAt = $fetchedAt; return $this; }
}
