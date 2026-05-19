<?php

namespace App\Entity;

use App\Repository\CarRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: CarRepository::class)]
class Car
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_UNDER_ORDER = 'under_order';
    public const STATUS_SOLD = 'sold';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_RESERVED = 'reserved';

    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_UNDER_ORDER,
        self::STATUS_SOLD,
        self::STATUS_IN_TRANSIT,
        self::STATUS_RESERVED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $brand = null;

    #[ORM\Column(length: 100)]
    private ?string $model = null;

    #[ORM\Column]
    private ?int $year = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vin = null;

    #[ORM\Column(nullable: true)]
    private ?int $mileage = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $fuelType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $transmission = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $driveType = null;

    #[ORM\Column(nullable: true)]
    private ?float $engineVolume = null;

    #[ORM\Column(nullable: true)]
    private ?int $powerHp = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $bodyType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $color = null;

    #[ORM\Column]
    private ?float $price = null;

    #[ORM\Column(length: 10)]
    private ?string $currency = 'USD';

    #[ORM\Column]
    private ?\DateTimeImmutable $arrivalDate = null;

    #[ORM\Column(length: 50)]
    private ?string $status = self::STATUS_AVAILABLE;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'car', targetEntity: CarImage::class, orphanRemoval: true)]
    private Collection $images;

    #[ORM\OneToMany(mappedBy: 'car', targetEntity: CarPriceHistory::class, orphanRemoval: true)]
    private Collection $priceHistories;

    #[ORM\OneToMany(mappedBy: 'car', targetEntity: CarStatusHistory::class, orphanRemoval: true)]
    private Collection $statusHistories;

    #[ORM\OneToMany(mappedBy: 'car', targetEntity: CarOwnerHistory::class, orphanRemoval: true)]
    private Collection $ownerHistories;

    #[ORM\ManyToOne(inversedBy: 'cars')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CarLot $carLot = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->arrivalDate = new \DateTimeImmutable();
        $this->status = self::STATUS_AVAILABLE;
        $this->currency = 'USD';

        $this->images = new ArrayCollection();
        $this->priceHistories = new ArrayCollection();
        $this->statusHistories = new ArrayCollection();
        $this->ownerHistories = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(string $brand): static
    {
        $this->brand = trim($brand);

        return $this;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(string $model): static
    {
        $this->model = trim($model);

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;

        return $this;
    }

    public function getVin(): ?string
    {
        return $this->vin;
    }

    public function setVin(?string $vin): static
    {
        $this->vin = $vin !== null ? strtoupper(trim($vin)) : null;

        return $this;
    }

    public function getMileage(): ?int
    {
        return $this->mileage;
    }

    public function setMileage(?int $mileage): static
    {
        $this->mileage = $mileage;

        return $this;
    }

    public function getFuelType(): ?string
    {
        return $this->fuelType;
    }

    public function setFuelType(?string $fuelType): static
    {
        $this->fuelType = $fuelType !== null ? trim($fuelType) : null;

        return $this;
    }

    public function getTransmission(): ?string
    {
        return $this->transmission;
    }

    public function setTransmission(?string $transmission): static
    {
        $this->transmission = $transmission !== null ? trim($transmission) : null;

        return $this;
    }

    public function getDriveType(): ?string
    {
        return $this->driveType;
    }

    public function setDriveType(?string $driveType): static
    {
        $this->driveType = $driveType !== null ? trim($driveType) : null;

        return $this;
    }

    public function getEngineVolume(): ?float
    {
        return $this->engineVolume;
    }

    public function setEngineVolume(?float $engineVolume): static
    {
        $this->engineVolume = $engineVolume;

        return $this;
    }

    public function getPowerHp(): ?int
    {
        return $this->powerHp;
    }

    public function setPowerHp(?int $powerHp): static
    {
        $this->powerHp = $powerHp;

        return $this;
    }

    public function getBodyType(): ?string
    {
        return $this->bodyType;
    }

    public function setBodyType(?string $bodyType): static
    {
        $this->bodyType = $bodyType !== null ? trim($bodyType) : null;

        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): static
    {
        $this->color = $color !== null ? trim($color) : null;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper(trim($currency));

        return $this;
    }

    public function getArrivalDate(): ?\DateTimeImmutable
    {
        return $this->arrivalDate;
    }

    public function setArrivalDate(\DateTimeImmutable $arrivalDate): static
    {
        $this->arrivalDate = $arrivalDate;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location !== null ? trim($location) : null;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description !== null ? trim($description) : null;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
    /**
     * @return Collection<int, CarImage>
     */
    public function getImages(): Collection
    {
        return $this->images;
    }

    public function addImage(CarImage $image): static
    {
        if (!$this->images->contains($image)) {
            $this->images->add($image);
            $image->setCar($this);
        }

        return $this;
    }

    public function removeImage(CarImage $image): static
    {
        if ($this->images->removeElement($image)) {
            if ($image->getCar() === $this) {
                $image->setCar(null);
            }
        }

        return $this;
    }

    public function getMainImage(): ?CarImage
    {
        foreach ($this->images as $image) {
            if ($image->isMain()) {
                return $image;
            }
        }

        return $this->images->first() ?: null;
    }
    /**
     * @return Collection<int, CarPriceHistory>
     */
    public function getPriceHistories(): Collection
    {
        return $this->priceHistories;
    }

    public function addPriceHistory(CarPriceHistory $priceHistory): static
    {
        if (!$this->priceHistories->contains($priceHistory)) {
            $this->priceHistories->add($priceHistory);
            $priceHistory->setCar($this);
        }

        return $this;
    }

    public function removePriceHistory(CarPriceHistory $priceHistory): static
    {
        if ($this->priceHistories->removeElement($priceHistory)) {
            if ($priceHistory->getCar() === $this) {
                $priceHistory->setCar(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CarStatusHistory>
     */
    public function getStatusHistories(): Collection
    {
        return $this->statusHistories;
    }

    public function addStatusHistory(CarStatusHistory $statusHistory): static
    {
        if (!$this->statusHistories->contains($statusHistory)) {
            $this->statusHistories->add($statusHistory);
            $statusHistory->setCar($this);
        }

        return $this;
    }

    public function removeStatusHistory(CarStatusHistory $statusHistory): static
    {
        if ($this->statusHistories->removeElement($statusHistory)) {
            if ($statusHistory->getCar() === $this) {
                $statusHistory->setCar(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CarOwnerHistory>
     */
    public function getOwnerHistories(): Collection
    {
        return $this->ownerHistories;
    }

    public function addOwnerHistory(CarOwnerHistory $ownerHistory): static
    {
        if (!$this->ownerHistories->contains($ownerHistory)) {
            $this->ownerHistories->add($ownerHistory);
            $ownerHistory->setCar($this);
        }

        return $this;
    }

    public function removeOwnerHistory(CarOwnerHistory $ownerHistory): static
    {
        if ($this->ownerHistories->removeElement($ownerHistory)) {
            if ($ownerHistory->getCar() === $this) {
                $ownerHistory->setCar(null);
            }
        }

        return $this;
    }
    public function getCarLot(): ?CarLot
    {
        return $this->carLot;
    }

    public function setCarLot(?CarLot $carLot): static
    {
        $this->carLot = $carLot;

        return $this;
    }
}
