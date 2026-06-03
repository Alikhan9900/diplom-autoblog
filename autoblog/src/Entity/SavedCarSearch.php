<?php

namespace App\Entity;

use App\Repository\SavedCarSearchRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SavedCarSearchRepository::class)]
class SavedCarSearch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 150)]
    private ?string $name = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $brand = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $model = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $status = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $fuelType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $transmission = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $driveType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $bodyType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $color = null;

    #[ORM\Column(nullable: true)]
    private ?int $yearFrom = null;

    #[ORM\Column(nullable: true)]
    private ?int $yearTo = null;

    #[ORM\Column(nullable: true)]
    private ?float $priceFrom = null;

    #[ORM\Column(nullable: true)]
    private ?float $priceTo = null;

    #[ORM\Column(nullable: true)]
    private ?int $mileageFrom = null;

    #[ORM\Column(nullable: true)]
    private ?int $mileageTo = null;

    #[ORM\Column(nullable: true)]
    private ?float $engineVolumeFrom = null;

    #[ORM\Column(nullable: true)]
    private ?float $engineVolumeTo = null;

    #[ORM\Column(nullable: true)]
    private ?int $powerHpFrom = null;

    #[ORM\Column(nullable: true)]
    private ?int $powerHpTo = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CarLot $carLot = null;

    #[ORM\Column]
    private bool $emailNotificationsEnabled = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastNotifiedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->emailNotificationsEnabled = false;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getName(): ?string { return $this->name; }

    public function setName(string $name): static
    {
        $this->name = trim($name);
        return $this;
    }

    public function getBrand(): ?string { return $this->brand; }

    public function setBrand(?string $brand): static
    {
        $this->brand = $this->nullableString($brand);
        return $this;
    }

    public function getModel(): ?string { return $this->model; }

    public function setModel(?string $model): static
    {
        $this->model = $this->nullableString($model);
        return $this;
    }

    public function getStatus(): ?string { return $this->status; }

    public function setStatus(?string $status): static
    {
        $this->status = $this->nullableString($status);
        return $this;
    }

    public function getFuelType(): ?string { return $this->fuelType; }

    public function setFuelType(?string $fuelType): static
    {
        $this->fuelType = $this->nullableString($fuelType);
        return $this;
    }

    public function getTransmission(): ?string { return $this->transmission; }

    public function setTransmission(?string $transmission): static
    {
        $this->transmission = $this->nullableString($transmission);
        return $this;
    }

    public function getDriveType(): ?string { return $this->driveType; }

    public function setDriveType(?string $driveType): static
    {
        $this->driveType = $this->nullableString($driveType);
        return $this;
    }

    public function getBodyType(): ?string { return $this->bodyType; }

    public function setBodyType(?string $bodyType): static
    {
        $this->bodyType = $this->nullableString($bodyType);
        return $this;
    }

    public function getColor(): ?string { return $this->color; }

    public function setColor(?string $color): static
    {
        $this->color = $this->nullableString($color);
        return $this;
    }

    public function getYearFrom(): ?int { return $this->yearFrom; }

    public function setYearFrom(?int $yearFrom): static
    {
        $this->yearFrom = $yearFrom;
        return $this;
    }

    public function getYearTo(): ?int { return $this->yearTo; }

    public function setYearTo(?int $yearTo): static
    {
        $this->yearTo = $yearTo;
        return $this;
    }

    public function getPriceFrom(): ?float { return $this->priceFrom; }

    public function setPriceFrom(?float $priceFrom): static
    {
        $this->priceFrom = $priceFrom;
        return $this;
    }

    public function getPriceTo(): ?float { return $this->priceTo; }

    public function setPriceTo(?float $priceTo): static
    {
        $this->priceTo = $priceTo;
        return $this;
    }

    public function getMileageFrom(): ?int { return $this->mileageFrom; }

    public function setMileageFrom(?int $mileageFrom): static
    {
        $this->mileageFrom = $mileageFrom;
        return $this;
    }

    public function getMileageTo(): ?int { return $this->mileageTo; }

    public function setMileageTo(?int $mileageTo): static
    {
        $this->mileageTo = $mileageTo;
        return $this;
    }

    public function getEngineVolumeFrom(): ?float { return $this->engineVolumeFrom; }

    public function setEngineVolumeFrom(?float $engineVolumeFrom): static
    {
        $this->engineVolumeFrom = $engineVolumeFrom;
        return $this;
    }

    public function getEngineVolumeTo(): ?float { return $this->engineVolumeTo; }

    public function setEngineVolumeTo(?float $engineVolumeTo): static
    {
        $this->engineVolumeTo = $engineVolumeTo;
        return $this;
    }

    public function getPowerHpFrom(): ?int { return $this->powerHpFrom; }

    public function setPowerHpFrom(?int $powerHpFrom): static
    {
        $this->powerHpFrom = $powerHpFrom;
        return $this;
    }

    public function getPowerHpTo(): ?int { return $this->powerHpTo; }

    public function setPowerHpTo(?int $powerHpTo): static
    {
        $this->powerHpTo = $powerHpTo;
        return $this;
    }

    public function getCarLot(): ?CarLot { return $this->carLot; }

    public function setCarLot(?CarLot $carLot): static
    {
        $this->carLot = $carLot;
        return $this;
    }

    public function isEmailNotificationsEnabled(): bool
    {
        return $this->emailNotificationsEnabled;
    }

    public function setEmailNotificationsEnabled(bool $emailNotificationsEnabled): static
    {
        $this->emailNotificationsEnabled = $emailNotificationsEnabled;
        return $this;
    }

    public function getLastNotifiedAt(): ?\DateTimeImmutable
    {
        return $this->lastNotifiedAt;
    }

    public function setLastNotifiedAt(?\DateTimeImmutable $lastNotifiedAt): static
    {
        $this->lastNotifiedAt = $lastNotifiedAt;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    private function nullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
