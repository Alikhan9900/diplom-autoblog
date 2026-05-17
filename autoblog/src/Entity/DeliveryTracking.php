<?php

namespace App\Entity;

use App\Repository\DeliveryTrackingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeliveryTrackingRepository::class)]
class DeliveryTracking
{
    public const STAGE_AUCTION = 'auction';
    public const STAGE_PURCHASE = 'purchase';
    public const STAGE_SHIPPING = 'shipping';
    public const STAGE_CUSTOMS = 'customs';
    public const STAGE_DELIVERY = 'delivery';
    public const STAGE_COMPLETED = 'completed';

    public const STAGES = [
        self::STAGE_AUCTION,
        self::STAGE_PURCHASE,
        self::STAGE_SHIPPING,
        self::STAGE_CUSTOMS,
        self::STAGE_DELIVERY,
        self::STAGE_COMPLETED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CarOrder $carOrder = null;

    #[ORM\Column(length: 50)]
    private ?string $currentStage = self::STAGE_AUCTION;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $estimatedDeliveryDate = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'tracking', targetEntity: DeliveryStageHistory::class, orphanRemoval: true)]
    private Collection $stageHistories;

    public function __construct()
    {
        $this->currentStage = self::STAGE_AUCTION;
        $this->createdAt = new \DateTimeImmutable();
        $this->stageHistories = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarOrder(): ?CarOrder
    {
        return $this->carOrder;
    }

    public function setCarOrder(?CarOrder $carOrder): static
    {
        $this->carOrder = $carOrder;

        return $this;
    }

    public function getCurrentStage(): ?string
    {
        return $this->currentStage;
    }

    public function setCurrentStage(string $currentStage): static
    {
        $this->currentStage = $currentStage;

        return $this;
    }

    public function getEstimatedDeliveryDate(): ?\DateTimeImmutable
    {
        return $this->estimatedDeliveryDate;
    }

    public function setEstimatedDeliveryDate(?\DateTimeImmutable $estimatedDeliveryDate): static
    {
        $this->estimatedDeliveryDate = $estimatedDeliveryDate;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note !== null ? trim($note) : null;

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
     * @return Collection<int, DeliveryStageHistory>
     */
    public function getStageHistories(): Collection
    {
        return $this->stageHistories;
    }

    public function addStageHistory(DeliveryStageHistory $stageHistory): static
    {
        if (!$this->stageHistories->contains($stageHistory)) {
            $this->stageHistories->add($stageHistory);
            $stageHistory->setTracking($this);
        }

        return $this;
    }

    public function removeStageHistory(DeliveryStageHistory $stageHistory): static
    {
        if ($this->stageHistories->removeElement($stageHistory)) {
            if ($stageHistory->getTracking() === $this) {
                $stageHistory->setTracking(null);
            }
        }

        return $this;
    }
}
