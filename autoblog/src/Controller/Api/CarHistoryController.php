<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\CarOwnerHistory;
use App\Entity\User;
use App\Repository\CarOwnerHistoryRepository;
use App\Repository\CarPriceHistoryRepository;
use App\Repository\CarStatusHistoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class CarHistoryController extends AbstractController
{
    #[Route('/api/cars/{id}/history', name: 'api_car_history', methods: ['GET'])]
    public function history(
        Car $car,
        CarPriceHistoryRepository $priceHistoryRepository,
        CarStatusHistoryRepository $statusHistoryRepository,
        CarOwnerHistoryRepository $ownerHistoryRepository
    ): JsonResponse {
        $priceHistories = $priceHistoryRepository->findBy(
            ['car' => $car],
            ['changedAt' => 'DESC']
        );

        $statusHistories = $statusHistoryRepository->findBy(
            ['car' => $car],
            ['changedAt' => 'DESC']
        );

        $ownerHistories = $ownerHistoryRepository->findBy(
            ['car' => $car],
            ['createdAt' => 'DESC']
        );

        return $this->json([
            'priceHistory' => array_map(fn ($item) => $this->formatPriceHistory($item), $priceHistories),
            'statusHistory' => array_map(fn ($item) => $this->formatStatusHistory($item), $statusHistories),
            'ownerHistory' => array_map(fn ($item) => $this->formatOwnerHistory($item), $ownerHistories),
        ]);
    }

    #[Route('/api/cars/{id}/owner-history', name: 'api_car_owner_history_create', methods: ['POST'])]
    public function addOwnerHistory(
        Car $car,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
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

        $ownerName = trim((string) ($data['ownerName'] ?? ''));

        if ($ownerName === '') {
            return $this->json([
                'errors' => [
                    'ownerName' => ['Ім’я власника є обов’язковим.']
                ]
            ], 422);
        }

        $history = new CarOwnerHistory();
        $history->setCar($car);
        $history->setOwnerName($ownerName);
        $history->setOwnerPhone($this->nullableString($data['ownerPhone'] ?? null));
        $history->setComment($this->nullableString($data['comment'] ?? null));

        if (!empty($data['startDate'])) {
            $history->setStartDate(new \DateTimeImmutable((string) $data['startDate']));
        }

        if (!empty($data['endDate'])) {
            $history->setEndDate(new \DateTimeImmutable((string) $data['endDate']));
        }

        $user = $this->getUser();

        if ($user instanceof User) {
            $history->setCreatedBy($user);
        }

        $entityManager->persist($history);
        $entityManager->flush();

        return $this->json([
            'message' => 'Запис про власника додано.',
            'ownerHistory' => $this->formatOwnerHistory($history),
        ], 201);
    }

    private function formatPriceHistory($item): array
    {
        return [
            'id' => $item->getId(),
            'oldPrice' => $item->getOldPrice(),
            'newPrice' => $item->getNewPrice(),
            'currency' => $item->getCurrency(),
            'changedBy' => $item->getChangedBy() ? [
                'id' => $item->getChangedBy()->getId(),
                'name' => $item->getChangedBy()->getName(),
                'email' => $item->getChangedBy()->getEmail(),
            ] : null,
            'changedAt' => $item->getChangedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function formatStatusHistory($item): array
    {
        return [
            'id' => $item->getId(),
            'oldStatus' => $item->getOldStatus(),
            'newStatus' => $item->getNewStatus(),
            'comment' => $item->getComment(),
            'changedBy' => $item->getChangedBy() ? [
                'id' => $item->getChangedBy()->getId(),
                'name' => $item->getChangedBy()->getName(),
                'email' => $item->getChangedBy()->getEmail(),
            ] : null,
            'changedAt' => $item->getChangedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function formatOwnerHistory(CarOwnerHistory $item): array
    {
        return [
            'id' => $item->getId(),
            'ownerName' => $item->getOwnerName(),
            'ownerPhone' => $item->getOwnerPhone(),
            'startDate' => $item->getStartDate()?->format('Y-m-d'),
            'endDate' => $item->getEndDate()?->format('Y-m-d'),
            'comment' => $item->getComment(),
            'createdBy' => $item->getCreatedBy() ? [
                'id' => $item->getCreatedBy()->getId(),
                'name' => $item->getCreatedBy()->getName(),
                'email' => $item->getCreatedBy()->getEmail(),
            ] : null,
            'createdAt' => $item->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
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
