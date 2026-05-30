<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\CarOrder;
use App\Entity\DeliveryStageHistory;
use App\Entity\DeliveryTracking;
use App\Entity\User;
use App\Repository\DeliveryStageHistoryRepository;
use App\Repository\DeliveryTrackingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Notification;
use App\Service\NotificationService;

class DeliveryTrackingController extends AbstractController
{
    #[Route('/api/orders/{id}/tracking', name: 'api_order_tracking_show', methods: ['GET'])]
    public function show(
        ?CarOrder $order,
        DeliveryTrackingRepository $trackingRepository,
        DeliveryStageHistoryRepository $stageHistoryRepository
    ): JsonResponse {
        if (!$order) {
            return $this->json([
                'message' => 'Заявку не знайдено.'
            ], 404);
        }

        $accessCheck = $this->checkOrderAccess($order);

        if ($accessCheck !== null) {
            return $accessCheck;
        }

        $tracking = $trackingRepository->findOneByOrder($order);

        if (!$tracking) {
            return $this->json([
                'message' => 'Трекінг для цієї заявки ще не створено.',
                'tracking' => null,
                'stages' => $this->getStagesForFrontend(),
            ], 404);
        }

        return $this->json($this->formatTracking($tracking, $stageHistoryRepository));
    }

    #[Route('/api/admin/orders/{id}/tracking', name: 'api_admin_order_tracking_create_or_update', methods: ['POST'])]
    public function createOrUpdate(
        ?CarOrder $order,
        Request $request,
        EntityManagerInterface $entityManager,
        DeliveryTrackingRepository $trackingRepository,
        DeliveryStageHistoryRepository $stageHistoryRepository,
        NotificationService $notificationService
    ): JsonResponse {
        if (!$order) {
            return $this->json([
                'message' => 'Заявку не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $currentStage = (string) ($data['currentStage'] ?? DeliveryTracking::STAGE_AUCTION);

        if (!in_array($currentStage, DeliveryTracking::STAGES, true)) {
            return $this->json([
                'errors' => [
                    'currentStage' => ['Некоректний етап доставки.']
                ]
            ], 422);
        }

        $tracking = $trackingRepository->findOneByOrder($order);

        if (!$tracking) {
            $tracking = new DeliveryTracking();
            $tracking->setCarOrder($order);
            $entityManager->persist($tracking);
        }

        $tracking->setCurrentStage($currentStage);
        $tracking->setNote($this->nullableString($data['note'] ?? null));
        $tracking->setUpdatedAt(new \DateTimeImmutable());

        if (!empty($data['estimatedDeliveryDate'])) {
            $tracking->setEstimatedDeliveryDate(
                new \DateTimeImmutable((string) $data['estimatedDeliveryDate'])
            );
        } else {
            $tracking->setEstimatedDeliveryDate(null);
        }

        if ($order->getCar()) {
            if ($currentStage === DeliveryTracking::STAGE_COMPLETED) {
                $order->getCar()->setStatus(Car::STATUS_AVAILABLE);
            } else {
                $order->getCar()->setStatus(Car::STATUS_IN_TRANSIT);
            }
        }

        $notificationService->createForOrder(
            $order,
            'Оновлено трекінг доставки',
            'Поточний етап доставки оновлено: ' . $this->getStageLabel($tracking->getCurrentStage()) . '.',
            Notification::TYPE_DELIVERY
        );

        $entityManager->flush();

        return $this->json([
            'message' => 'Трекінг доставки оновлено.',
            'tracking' => $this->formatTracking($tracking, $stageHistoryRepository),
        ]);
    }

    #[Route('/api/admin/orders/{id}/tracking/stages', name: 'api_admin_order_tracking_stage_add', methods: ['POST'])]
    public function addStageHistory(
        ?CarOrder $order,
        Request $request,
        EntityManagerInterface $entityManager,
        DeliveryTrackingRepository $trackingRepository,
        DeliveryStageHistoryRepository $stageHistoryRepository,
        NotificationService $notificationService
    ): JsonResponse {
        if (!$order) {
            return $this->json([
                'message' => 'Заявку не знайдено.'
            ], 404);
        }

        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $tracking = $trackingRepository->findOneByOrder($order);

        if (!$tracking) {
            return $this->json([
                'message' => 'Спочатку створіть трекінг для цієї заявки.'
            ], 422);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'message' => 'Невірний JSON формат.'
            ], 400);
        }

        $stage = (string) ($data['stage'] ?? '');
        $status = (string) ($data['status'] ?? DeliveryStageHistory::STATUS_IN_PROGRESS);

        if (!in_array($stage, DeliveryTracking::STAGES, true)) {
            return $this->json([
                'errors' => [
                    'stage' => ['Некоректний етап доставки.']
                ]
            ], 422);
        }

        if (!in_array($status, DeliveryStageHistory::STATUSES, true)) {
            return $this->json([
                'errors' => [
                    'status' => ['Некоректний статус етапу.']
                ]
            ], 422);
        }

        $stageHistory = new DeliveryStageHistory();
        $stageHistory->setTracking($tracking);
        $stageHistory->setStage($stage);
        $stageHistory->setStatus($status);
        $stageHistory->setDescription($this->nullableString($data['description'] ?? null));

        if ($status === DeliveryStageHistory::STATUS_COMPLETED) {
            $stageHistory->setCompletedAt(new \DateTimeImmutable());
        }

        $user = $this->getUser();

        if ($user instanceof User) {
            $stageHistory->setCreatedBy($user);
        }

        $tracking->setCurrentStage($stage);
        $tracking->setUpdatedAt(new \DateTimeImmutable());

        if ($order->getCar()) {
            if ($stage === DeliveryTracking::STAGE_COMPLETED) {
                $order->getCar()->setStatus(Car::STATUS_AVAILABLE);
            } else {
                $order->getCar()->setStatus(Car::STATUS_IN_TRANSIT);
            }
        }

        $notificationService->createForOrder(
            $order,
            'Нове оновлення доставки',
            'Додано оновлення етапу доставки: ' . $this->getStageLabel($stageHistory->getStage()) . '.',
            Notification::TYPE_DELIVERY
        );
        
        $entityManager->persist($stageHistory);
        $entityManager->flush();

        return $this->json([
            'message' => 'Етап доставки додано в історію.',
            'tracking' => $this->formatTracking($tracking, $stageHistoryRepository),
        ], 201);
    }

    private function formatTracking(
        DeliveryTracking $tracking,
        DeliveryStageHistoryRepository $stageHistoryRepository
    ): array {
        $histories = $stageHistoryRepository->findForTracking($tracking);

        return [
            'id' => $tracking->getId(),
            'orderId' => $tracking->getCarOrder()?->getId(),
            'currentStage' => $tracking->getCurrentStage(),
            'currentStageLabel' => $this->getStageLabel($tracking->getCurrentStage()),
            'estimatedDeliveryDate' => $tracking->getEstimatedDeliveryDate()?->format('Y-m-d'),
            'note' => $tracking->getNote(),
            'createdAt' => $tracking->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $tracking->getUpdatedAt()?->format('Y-m-d H:i:s'),
            'stages' => $this->getStagesForFrontend(),
            'history' => array_map(
                fn (DeliveryStageHistory $history) => $this->formatStageHistory($history),
                $histories
            ),
        ];
    }

    private function formatStageHistory(DeliveryStageHistory $history): array
    {
        return [
            'id' => $history->getId(),
            'stage' => $history->getStage(),
            'stageLabel' => $this->getStageLabel($history->getStage()),
            'status' => $history->getStatus(),
            'statusLabel' => $this->getStageStatusLabel($history->getStatus()),
            'description' => $history->getDescription(),
            'completedAt' => $history->getCompletedAt()?->format('Y-m-d H:i:s'),
            'createdAt' => $history->getCreatedAt()?->format('Y-m-d H:i:s'),
            'createdBy' => $history->getCreatedBy() ? [
                'id' => $history->getCreatedBy()->getId(),
                'name' => $history->getCreatedBy()->getName(),
                'email' => $history->getCreatedBy()->getEmail(),
            ] : null,
        ];
    }

    private function getStagesForFrontend(): array
    {
        return [
            ['value' => DeliveryTracking::STAGE_AUCTION, 'label' => 'Аукціон'],
            ['value' => DeliveryTracking::STAGE_PURCHASE, 'label' => 'Викуп'],
            ['value' => DeliveryTracking::STAGE_SHIPPING, 'label' => 'Відправка'],
            ['value' => DeliveryTracking::STAGE_CUSTOMS, 'label' => 'Митниця'],
            ['value' => DeliveryTracking::STAGE_DELIVERY, 'label' => 'Доставка'],
            ['value' => DeliveryTracking::STAGE_COMPLETED, 'label' => 'Завершено'],
        ];
    }

    private function getStageLabel(?string $stage): string
    {
        return match ($stage) {
            DeliveryTracking::STAGE_AUCTION => 'Аукціон',
            DeliveryTracking::STAGE_PURCHASE => 'Викуп',
            DeliveryTracking::STAGE_SHIPPING => 'Відправка',
            DeliveryTracking::STAGE_CUSTOMS => 'Митниця',
            DeliveryTracking::STAGE_DELIVERY => 'Доставка',
            DeliveryTracking::STAGE_COMPLETED => 'Завершено',
            default => 'Невідомо',
        };
    }

    private function getStageStatusLabel(?string $status): string
    {
        return match ($status) {
            DeliveryStageHistory::STATUS_PENDING => 'Очікує',
            DeliveryStageHistory::STATUS_IN_PROGRESS => 'В процесі',
            DeliveryStageHistory::STATUS_COMPLETED => 'Завершено',
            default => 'Невідомо',
        };
    }

    private function checkOrderAccess(CarOrder $order): ?JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return null;
        }

        if ($order->getUser()?->getId() !== $user->getId()) {
            return $this->json([
                'message' => 'У вас немає доступу до цього трекінгу.'
            ], 403);
        }

        return null;
    }

    private function checkAdminAccess(): ?JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return $this->json([
                'message' => 'Доступ дозволений тільки адміністратору.'
            ], 403);
        }

        return null;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
