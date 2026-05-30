<?php

namespace App\Controller\Api;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/notifications')]
class NotificationController extends AbstractController
{
    #[Route('', name: 'api_notifications_index', methods: ['GET'])]
    public function index(NotificationRepository $notificationRepository): JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $notifications = $notificationRepository->findForUser($user);

        return $this->json([
            'items' => array_map(
                fn (Notification $notification) => $this->formatNotification($notification),
                $notifications
            ),
            'unreadCount' => $notificationRepository->countUnreadForUser($user),
        ]);
    }

    #[Route('/{id}/read', name: 'api_notification_read', methods: ['PATCH'])]
    public function markAsRead(
        ?Notification $notification,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$notification) {
            return $this->json([
                'message' => 'Повідомлення не знайдено.'
            ], 404);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if ($notification->getUser()?->getId() !== $user->getId()) {
            return $this->json([
                'message' => 'Немає доступу до цього повідомлення.'
            ], 403);
        }

        $notification->markAsRead();
        $entityManager->flush();

        return $this->json([
            'message' => 'Повідомлення позначено як прочитане.',
            'notification' => $this->formatNotification($notification),
        ]);
    }

    #[Route('/read-all', name: 'api_notifications_read_all', methods: ['PATCH'])]
    public function markAllAsRead(
        NotificationRepository $notificationRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        $notifications = $notificationRepository->findUnreadForUser($user);

        foreach ($notifications as $notification) {
            $notification->markAsRead();
        }

        $entityManager->flush();

        return $this->json([
            'message' => 'Усі повідомлення позначено як прочитані.',
            'unreadCount' => 0,
        ]);
    }

    private function formatNotification(Notification $notification): array
    {
        return [
            'id' => $notification->getId(),
            'type' => $notification->getType(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'isRead' => $notification->isRead(),
            'relatedOrderId' => $notification->getRelatedOrderId(),
            'relatedCarId' => $notification->getRelatedCarId(),
            'createdAt' => $notification->getCreatedAt()?->format('Y-m-d H:i:s'),
            'readAt' => $notification->getReadAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
