<?php

namespace App\Service;

use App\Entity\CarOrder;
use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function create(
        User $user,
        string $title,
        string $message,
        string $type = Notification::TYPE_SYSTEM,
        ?int $relatedOrderId = null,
        ?int $relatedCarId = null
    ): Notification {
        $notification = new Notification();

        $notification->setUser($user);
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setType($type);
        $notification->setRelatedOrderId($relatedOrderId);
        $notification->setRelatedCarId($relatedCarId);

        // Важливо для лічильника непрочитаних повідомлень
        $notification->setIsRead(false);

        // Важливо для сортування та відображення дати
        $notification->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($notification);

        return $notification;
    }

    public function createForOrder(
        CarOrder $order,
        string $title,
        string $message,
        string $type = Notification::TYPE_ORDER
    ): ?Notification {
        $user = $order->getUser();

        if (!$user instanceof User) {
            return null;
        }

        return $this->create(
            $user,
            $title,
            $message,
            $type,
            $order->getId(),
            $order->getCar()?->getId()
        );
    }
}
